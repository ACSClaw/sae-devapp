<?php
require_once __DIR__ . '/includes/verif.php';

/**
 * Vérifie qu'une chaîne correspond à une date YYYY-MM-DD valide et non future.
 */
function estDateNaissanceValide(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date && $date <= date('Y-m-d');
}

$success = '';
$error = '';

// Traitement des formulaires POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        switch ($action) {
            // 1. Modifier les informations personnelles
            case 'update_profile':
                $prenom = trim($_POST['prenom'] ?? '');
                $nom = trim($_POST['nom'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $telephoneRaw = trim($_POST['telephone'] ?? '');
                $telephone = $telephoneRaw === '' ? null : $telephoneRaw;
                $adresseRaw = trim($_POST['adresse'] ?? '');
                $adresse = $adresseRaw === '' ? null : $adresseRaw;
                $dateNaissanceRaw = trim($_POST['dateNaissance'] ?? '');
                $dateNaissance = $dateNaissanceRaw === '' ? null : $dateNaissanceRaw;

                if ($prenom === '' || $nom === '' || strlen($prenom) > 100 || strlen($nom) > 100) {
                    $error = 'Le prénom et le nom sont obligatoires (100 caractères max).';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
                    $error = 'Veuillez saisir une adresse e-mail valide.';
                } elseif ($telephone !== null && strlen($telephone) > 20) {
                    $error = 'Le numéro de téléphone ne doit pas dépasser 20 caractères.';
                } elseif ($dateNaissance !== null && !estDateNaissanceValide($dateNaissance)) {
                    $error = 'La date de naissance est invalide.';
                } else {
                    // Vérifie que l'e-mail n'est pas déjà pris par un autre compte
                    $stmtMail = $conn->prepare('SELECT COUNT(*) FROM Utilisateurs
                                                WHERE email = ?
                                                AND idUtilisateur <> ?');
                    $stmtMail->execute([$email, $idUtilisateur]);

                    if ((int) $stmtMail->fetchColumn() > 0) {
                        $error = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
                    } else {
                        $stmtUpd = $conn->prepare('UPDATE Utilisateurs
                                                   SET nom = ?, prenom = ?, email = ?, telephone = ?, adresse = ?, dateNaissance = ?
                                                   WHERE idUtilisateur = ?');
                        $stmtUpd->execute([$nom, $prenom, $email, $telephone, $adresse, $dateNaissance, $idUtilisateur]);

                        // Synchronise la session et met à jour les valeurs affichées
                        $_SESSION['prenom'] = $prenom;
                        $user['nom'] = $nom;
                        $user['prenom'] = $prenom;
                        $user['email'] = $email;
                        $user['telephone'] = $telephone;
                        $user['adresse'] = $adresse;
                        $user['dateNaissance'] = $dateNaissance;

                        $success = 'Vos informations personnelles ont bien été mises à jour.';
                    }
                }
                break;

            // 2. Changer le mot de passe
            case 'update_password':
                $currentPassword = $_POST['current_password'] ?? '';
                $newPassword = $_POST['new_password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';

                if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
                    $error = 'Veuillez remplir tous les champs de mot de passe.';
                } else {
                    $stmtHash = $conn->prepare('SELECT mdp FROM Utilisateurs
                                                WHERE idUtilisateur = ?');
                    $stmtHash->execute([$idUtilisateur]);
                    $hashActuel = (string) $stmtHash->fetchColumn();

                    if (!password_verify($currentPassword, $hashActuel)) {
                        $error = 'Le mot de passe actuel est incorrect.';
                    } elseif (strlen($newPassword) < 8) {
                        $error = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
                    } elseif ($newPassword !== $confirmPassword) {
                        $error = 'La confirmation ne correspond pas au nouveau mot de passe.';
                    } elseif ($newPassword === $currentPassword) {
                        $error = 'Le nouveau mot de passe doit être différent de l\'ancien.';
                    } else {
                        $nouveauHash = password_hash($newPassword, PASSWORD_DEFAULT);
                        $stmtPwd = $conn->prepare('UPDATE Utilisateurs
                                                   SET mdp = ?
                                                   WHERE idUtilisateur = ?');
                        $stmtPwd->execute([$nouveauHash, $idUtilisateur]);

                        $success = 'Votre mot de passe a bien été modifié.';
                    }
                }
                break;

            // 3. Supprimer son compte
            case 'delete_account':
                $confirmPwd = $_POST['delete_password'] ?? '';

                if (strtoupper($user['role']) === 'ADMIN') {
                    $error = 'Un compte administrateur ne peut pas être supprimé depuis cet espace.';
                } elseif ($confirmPwd === '') {
                    $error = 'Veuillez saisir votre mot de passe pour confirmer la suppression.';
                } else {
                    $stmtHash = $conn->prepare('SELECT mdp FROM Utilisateurs
                                                WHERE idUtilisateur = ?');
                    $stmtHash->execute([$idUtilisateur]);
                    $hashActuel = (string) $stmtHash->fetchColumn();

                    if (!password_verify($confirmPwd, $hashActuel)) {
                        $error = 'Mot de passe incorrect : la suppression a été annulée.';
                    } else {
                        $stmtDel = $conn->prepare('DELETE FROM Utilisateurs
                                                   WHERE idUtilisateur = ?');
                        $stmtDel->execute([$idUtilisateur]);

                        $_SESSION = [];
                        session_destroy();
                        header('Location: index.php');
                        exit;
                    }
                }
                break;
        }
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {
            $error = 'Suppression impossible : vous disposez déjà d\'une ou plusieurs commandes enregistrées sur votre compte.';
        } else {
            $error = 'Une erreur technique est survenue. Veuillez réessayer.';
        }
    }
}

// Statistiques personnelles pour l'en-tête
$stmtNbCmd = $conn->prepare('SELECT COUNT(*) FROM Commandes WHERE idUtilisateur = ?');
$stmtNbCmd->execute([$idUtilisateur]);
$nbCommandes = (int) $stmtNbCmd->fetchColumn();

$stmtNbAvis = $conn->prepare('SELECT COUNT(*) FROM Avis WHERE idUtilisateur = ?');
$stmtNbAvis->execute([$idUtilisateur]);
$nbAvis = (int) $stmtNbAvis->fetchColumn();

$pageTitle = 'Paramètres du compte';
$activePage = 'compte';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section-wrap account-page">
    <nav class="breadcrumbs" aria-label="Fil d'Ariane">
        <a href="index.php">Accueil</a>
        <span>/</span>
        <span>Paramètres du compte</span>
    </nav>

    <div class="account-header">
        <div>
            <span class="eyebrow">Espace explorateur</span>
            <h1>Bonjour, <?= htmlspecialchars($user['prenom'], ENT_QUOTES, 'UTF-8') ?></h1>
        </div>
        <span class="muted">
            Membre depuis le <?= date('d/m/Y', strtotime($user['dateInscription'])) ?>
        </span>
    </div>

    <nav class="account-tabs" aria-label="Navigation du compte">
        <a href="compte.php" class="is-active">Paramètres du compte</a>
        <a href="commandes.php">Mes commandes (<?= $nbCommandes ?>)</a>
        <a href="mes-parcelles.php">Mes parcelles</a>
    </nav>

    <?php if ($success): ?>
        <div class="account-alert account-alert-success">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="account-alert account-alert-error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="account-stats">
        <div class="account-stat-card">
            <span>Points de fidélité</span>
            <strong><?= number_format((int) $user['pointFidelite'], 0, ',', ' ') ?> pts</strong>
        </div>
        <div class="account-stat-card">
            <span>Commandes passées</span>
            <strong><?= $nbCommandes ?></strong>
        </div>
        <div class="account-stat-card">
            <span>Avis publiés</span>
            <strong><?= $nbAvis ?></strong>
        </div>
    </div>

    <div class="account-grid">
        <div class="account-card">
            <h2>Informations personnelles</h2>
            <p class="account-card-subtitle">
                Ces coordonnées pré-remplissent vos commandes et vos certificats de propriété.
            </p>

            <form method="post">
                <input type="hidden" name="action" value="update_profile">

                <div class="account-form-grid">
                    <div class="account-field">
                        <label for="prenom">Prénom *</label>
                        <input
                            type="text"
                            id="prenom"
                            name="prenom"
                            maxlength="100"
                            required
                            value="<?= htmlspecialchars($user['prenom'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="account-field">
                        <label for="nom">Nom *</label>
                        <input
                            type="text"
                            id="nom"
                            name="nom"
                            maxlength="100"
                            required
                            value="<?= htmlspecialchars($user['nom'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="account-field is-full">
                        <label for="email">Adresse e-mail *</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            maxlength="255"
                            required
                            value="<?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="account-field">
                        <label for="telephone">Téléphone</label>
                        <input
                            type="text"
                            id="telephone"
                            name="telephone"
                            maxlength="20"
                            placeholder="Ex : 06 12 34 56 78"
                            value="<?= htmlspecialchars($user['telephone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="account-field">
                        <label for="dateNaissance">Date de naissance</label>
                        <input
                            type="date"
                            id="dateNaissance"
                            name="dateNaissance"
                            max="<?= date('Y-m-d') ?>"
                            value="<?= htmlspecialchars($user['dateNaissance'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="account-field is-full">
                        <label for="adresse">Adresse postale de livraison</label>
                        <textarea
                            id="adresse"
                            name="adresse"
                            rows="3"
                            placeholder="Numéro, rue, code postal, ville..."
                        ><?= htmlspecialchars($user['adresse'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                </div>

                <button type="submit" class="button" style="cursor: pointer;">
                    Enregistrer mes modifications
                </button>
            </form>
        </div>

        <div>
            <div class="account-card">
                <h2>Sécurité &amp; mot de passe</h2>
                <p class="account-card-subtitle">
                    Choisissez un mot de passe d'au moins 8 caractères.
                </p>

                <form method="post">
                    <input type="hidden" name="action" value="update_password">

                    <div class="account-field">
                        <label for="current_password">Mot de passe actuel *</label>
                        <input
                            type="password"
                            id="current_password"
                            name="current_password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <div class="account-field">
                        <label for="new_password">Nouveau mot de passe *</label>
                        <input
                            type="password"
                            id="new_password"
                            name="new_password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <div class="account-field">
                        <label for="confirm_password">Confirmer le nouveau mot de passe *</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <button type="submit" class="button button-ghost" style="cursor: pointer;">
                        Mettre à jour le mot de passe
                    </button>
                </form>
            </div>

            <?php if (strtoupper($user['role']) !== 'ADMIN'): ?>
                <div class="account-card account-danger-card">
                    <h2>Supprimer mon compte</h2>
                    <p class="account-card-subtitle">
                        Cette action est définitive. Un compte ayant déjà des commandes ne peut pas être supprimé pour conserver vos factures et certificats.
                    </p>

                    <form method="post" onsubmit="return confirm('Voulez-vous vraiment supprimer définitivement votre compte ?');">
                        <input type="hidden" name="action" value="delete_account">

                        <div class="account-field">
                            <label for="delete_password">Confirmez avec votre mot de passe *</label>
                            <input
                                type="password"
                                id="delete_password"
                                name="delete_password"
                                required
                            >
                        </div>

                        <button type="submit" class="button button-danger">
                            Supprimer mon compte
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>