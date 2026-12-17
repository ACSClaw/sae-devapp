<?php
require_once __DIR__ . '/auth_admin.php';

$adminTitle = 'Gestion des utilisateurs';
$adminActive = 'utilisateurs';

$success = '';
$error = '';

$rolesAutorises = ['CLIENT', 'ADMIN'];
$currentAdminId = (int) ($_SESSION['idUtilisateur'] ?? 0);

/**
 * Retourne la classe CSS de badge correspondant à un rôle utilisateur.
 */
function badgeRole(string $role): string
{
    return $role === 'ADMIN' ? 'badge-purple' : 'badge-green';
}

/**
 * Retourne la classe CSS de badge correspondant à un statut de commande.
 */
function badgeStatutCommande(string $statut): string
{
    switch ($statut) {
        case 'Payée':
            return 'badge-purple';
        case 'Livrée':
            return 'badge-green';
        case 'Annulée':
            return 'badge-red';
        default:
            return 'badge-orange';
    }
}

/**
 * Retourne la classe CSS de badge correspondant à un statut de modération d'avis.
 */
function badgeStatutAvis(string $statut): string
{
    switch ($statut) {
        case 'Validé':
            return 'badge-green';
        case 'Refusé':
            return 'badge-red';
        default:
            return 'badge-orange';
    }
}

// Traitement des formulaires POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        switch ($action) {
            // 1. Modifier le rôle d'un utilisateur (CLIENT <-> ADMIN)
            case 'update_role':
                $idUser = (int) ($_POST['idUtilisateur'] ?? 0);
                $nouveauRole = trim($_POST['role'] ?? '');

                if ($idUser <= 0 || !in_array($nouveauRole, $rolesAutorises, true)) {
                    $error = 'Rôle ou utilisateur invalide.';
                } elseif ($idUser === $currentAdminId) {
                    $error = 'Vous ne pouvez pas modifier votre propre rôle.';
                } else {
                    $stmtCur = $conn->prepare('SELECT role FROM Utilisateurs
                                               WHERE idUtilisateur = ?');
                    $stmtCur->execute([$idUser]);
                    $ancienRole = $stmtCur->fetchColumn();

                    if ($ancienRole === false) {
                        $error = 'Utilisateur introuvable.';
                    } else {
                        $bloquerDernierAdmin = false;

                        if ($ancienRole === 'ADMIN' && $nouveauRole !== 'ADMIN') {
                            $nbAdmins = (int) $conn->query("SELECT COUNT(*) FROM Utilisateurs
                                                            WHERE role = 'ADMIN'")->fetchColumn();
                            if ($nbAdmins <= 1) {
                                $bloquerDernierAdmin = true;
                            }
                        }

                        if ($bloquerDernierAdmin) {
                            $error = 'Impossible de rétrograder le dernier administrateur du site.';
                        } else {
                            $stmtUpd = $conn->prepare('UPDATE Utilisateurs
                                                       SET role = ?
                                                       WHERE idUtilisateur = ?');
                            $stmtUpd->execute([$nouveauRole, $idUser]);
                            $success = 'Rôle de l\'utilisateur #' . $idUser . ' passé en « ' . $nouveauRole . ' ».';
                        }
                    }
                }
                break;

            // 2. Ajuster les points de fidélité
            case 'update_points':
                $idUser = (int) ($_POST['idUtilisateur'] ?? 0);
                $points = (int) ($_POST['pointFidelite'] ?? -1);

                if ($idUser <= 0 || $points < 0) {
                    $error = 'Nombre de points de fidélité invalide.';
                } else {
                    $stmtPts = $conn->prepare('UPDATE Utilisateurs
                                               SET pointFidelite = ?
                                               WHERE idUtilisateur = ?');
                    $stmtPts->execute([$points, $idUser]);
                    $success = 'Points de fidélité de l\'utilisateur #' . $idUser . ' mis à jour (' . $points . ' pts).';
                }
                break;

            // 3. Supprimer un utilisateur
            case 'delete_user':
                            $idUser = (int) ($_POST['idUtilisateur'] ?? 0);

                            if ($idUser <= 0) {
                                $error = 'Utilisateur invalide.';
                            } elseif ($idUser === $currentAdminId) {
                                $error = 'Vous ne pouvez pas supprimer votre propre compte administrateur.';
                            } else {
                                $stmtDel = $conn->prepare('DELETE FROM Utilisateurs
                                                           WHERE idUtilisateur = ?');
                                $stmtDel->execute([$idUser]);

                                if ($stmtDel->rowCount() === 0) {
                                    $error = 'Utilisateur introuvable.';
                                } else {
                                    $success = 'Compte utilisateur #' . $idUser . ' supprimé.';
                                }
                            }
                            break;
        }
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {
            $error = 'Suppression impossible : cet utilisateur possède déjà au moins une commande enregistrée.';
        } else {
            $error = 'Erreur SQL : ' . $ex->getMessage();
        }
    }
}

// Mode détail si ?view=<idUtilisateur> est présent dans l'URL
$viewId = (int) ($_GET['view'] ?? 0);
$detailUser = null;
$detailCommandes = [];
$detailAvis = [];

if ($viewId > 0) {
    $stmtDetail = $conn->prepare('SELECT idUtilisateur, email, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite
                                  FROM Utilisateurs
                                  WHERE idUtilisateur = ?');
    $stmtDetail->execute([$viewId]);
    $detailUser = $stmtDetail->fetch() ?: null;

    if ($detailUser) {
        $stmtCmds = $conn->prepare('SELECT idCommande, dateCommande, statutCommande, totalCommande, fraisLivraison
                                    FROM Commandes
                                    WHERE idUtilisateur = ?
                                    ORDER BY dateCommande DESC, idCommande DESC');
        $stmtCmds->execute([$viewId]);
        $detailCommandes = $stmtCmds->fetchAll();

        $stmtAvis = $conn->prepare('SELECT a.idAvis, a.note, a.commentaire, a.dateAvis, a.statutModeration, p.nomProduit
                                    FROM Avis a, Produits p
                                    WHERE a.idProduit = p.idProduit
                                    AND a.idUtilisateur = ?
                                    ORDER BY a.dateAvis DESC');
        $stmtAvis->execute([$viewId]);
        $detailAvis = $stmtAvis->fetchAll();
    }
}

// Filtres de recherche pour la liste des utilisateurs
$search = trim($_GET['q'] ?? '');
$filterRole = trim($_GET['role'] ?? '');

$sqlUsers = "SELECT u.idUtilisateur, u.email, u.nom, u.prenom, u.role, u.dateInscription, u.telephone, u.pointFidelite,
                    COUNT(c.idCommande) AS nbCommandes,
                    SUM(IF(c.statutCommande IN ('Payée', 'Livrée'), c.totalCommande, 0)) AS totalDepense
             FROM Utilisateurs u
             LEFT JOIN Commandes c ON c.idUtilisateur = u.idUtilisateur";

$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = '(u.idUtilisateur LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($filterRole !== '' && in_array($filterRole, $rolesAutorises, true)) {
    $conditions[] = 'u.role = ?';
    $params[] = $filterRole;
}

if (!empty($conditions)) {
    $sqlUsers .= ' WHERE ' . implode(' AND ', $conditions);
}

$sqlUsers .= ' GROUP BY u.idUtilisateur
               ORDER BY u.dateInscription DESC, u.idUtilisateur DESC';

$stmtUsers = $conn->prepare($sqlUsers);
$stmtUsers->execute($params);
$utilisateurs = $stmtUsers->fetchAll();

require_once __DIR__ . '/includes/admin_header.php';
?>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<?php if ($detailUser): ?>
    <?php $idDet = (int) $detailUser['idUtilisateur']; ?>
    <section class="admin-card" style="margin-bottom: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <h2 style="margin: 0;">
                    <?= htmlspecialchars($detailUser['prenom'] . ' ' . $detailUser['nom'], ENT_QUOTES, 'UTF-8') ?> (#<?= $idDet ?>)
                </h2>
                <span class="badge <?= badgeRole($detailUser['role']) ?>">
                    <?= htmlspecialchars($detailUser['role'], ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
            <a href="utilisateurs.php" class="btn btn-secondary">Fermer le détail</a>
        </div>

        <div class="form-grid" style="margin-bottom: 18px;">
            <div style="background: #18181b; border: 1px solid #27272a; border-radius: 8px; padding: 14px;">
                <h3 style="margin: 0 0 8px; font-size: 0.95rem;">Coordonnées</h3>
                <div style="font-size: 0.9rem;">
                    <strong>Email :</strong> <?= htmlspecialchars($detailUser['email'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div style="font-size: 0.88rem; color: #a1a1aa; margin-top: 6px;">
                    <strong>Téléphone :</strong>
                    <?= !empty($detailUser['telephone']) ? htmlspecialchars($detailUser['telephone'], ENT_QUOTES, 'UTF-8') : 'Non renseigné' ?>
                </div>
                <div style="font-size: 0.88rem; color: #a1a1aa; margin-top: 6px;">
                    <strong>Adresse :</strong>
                    <?= !empty($detailUser['adresse']) ? htmlspecialchars($detailUser['adresse'], ENT_QUOTES, 'UTF-8') : 'Non renseignée' ?>
                </div>
            </div>

            <div style="background: #18181b; border: 1px solid #27272a; border-radius: 8px; padding: 14px;">
                <h3 style="margin: 0 0 8px; font-size: 0.95rem;">Informations du compte</h3>
                <div style="font-size: 0.88rem; color: #a1a1aa;">
                    <strong>Inscrit le :</strong> <?= date('d/m/Y à H:i', strtotime($detailUser['dateInscription'])) ?>
                </div>
                <div style="font-size: 0.88rem; color: #a1a1aa; margin-top: 6px;">
                    <strong>Date de naissance :</strong>
                    <?= !empty($detailUser['dateNaissance']) ? date('d/m/Y', strtotime($detailUser['dateNaissance'])) : 'Non renseignée' ?>
                </div>
                <div style="font-size: 0.9rem; margin-top: 6px;">
                    <strong>Points fidélité :</strong> <?= (int) $detailUser['pointFidelite'] ?> pts
                </div>
            </div>
        </div>

        <h3 style="margin: 0 0 10px; font-size: 1rem;">Commandes passées (<?= count($detailCommandes) ?>)</h3>
        <?php if (empty($detailCommandes)): ?>
            <p style="color: #a1a1aa; margin-bottom: 18px;">Aucune commande enregistrée pour cet utilisateur.</p>
        <?php else: ?>
            <div style="overflow-x: auto; margin-bottom: 18px;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Commande</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detailCommandes as $cmd): ?>
                            <tr>
                                <td><strong>#<?= (int) $cmd['idCommande'] ?></strong></td>
                                <td><?= date('d/m/Y à H:i', strtotime($cmd['dateCommande'])) ?></td>
                                <td><strong><?= number_format((float) $cmd['totalCommande'], 2, ',', ' ') ?> €</strong></td>
                                <td>
                                    <span class="badge <?= badgeStatutCommande($cmd['statutCommande']) ?>">
                                        <?= htmlspecialchars($cmd['statutCommande'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="commandes.php?view=<?= (int) $cmd['idCommande'] ?>" class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.82rem;">
                                        Voir la commande
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <h3 style="margin: 0 0 10px; font-size: 1rem;">Avis publiés (<?= count($detailAvis) ?>)</h3>
        <?php if (empty($detailAvis)): ?>
            <p style="color: #a1a1aa; margin: 0;">Aucun avis laissé par cet utilisateur.</p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Note</th>
                            <th>Commentaire</th>
                            <th>Date</th>
                            <th>Modération</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detailAvis as $avis): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($avis['nomProduit'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td><?= (int) $avis['note'] ?> / 5</td>
                                <td style="max-width: 340px;">
                                    <?= htmlspecialchars($avis['commentaire'], ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td><?= date('d/m/Y', strtotime($avis['dateAvis'])) ?></td>
                                <td>
                                    <span class="badge <?= badgeStatutAvis($avis['statutModeration']) ?>">
                                        <?= htmlspecialchars($avis['statutModeration'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="admin-card">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 12px;">
        <h2 style="margin: 0;">Comptes utilisateurs (<?= count($utilisateurs) ?>)</h2>

        <form method="get" class="inline-form">
            <input
                type="text"
                name="q"
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="ID, nom, prénom ou email..."
            >
            <select name="role">
                <option value="">Tous les rôles</option>
                <?php foreach ($rolesAutorises as $r): ?>
                    <option value="<?= $r ?>" <?= $filterRole === $r ? 'selected' : '' ?>>
                        <?= $r ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary">Filtrer</button>
            <?php if ($search !== '' || $filterRole !== ''): ?>
                <a href="utilisateurs.php" class="btn btn-secondary">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($utilisateurs)): ?>
        <p style="color: #a1a1aa; margin: 0;">Aucun utilisateur trouvé.</p>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Rôle</th>
                        <th>Points fidélité</th>
                        <th>Activité</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $user): ?>
                        <?php
                            $idUser = (int) $user['idUtilisateur'];
                            $isSelf = $idUser === $currentAdminId;
                            $nbCmd = (int) $user['nbCommandes'];
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if ($isSelf): ?>
                                    <span class="badge badge-orange" style="margin-left: 6px;">Vous</span>
                                <?php endif; ?>
                                <div style="font-size: 0.82rem; color: #a1a1aa; margin-top: 3px;">
                                    #<?= $idUser ?> • <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div style="font-size: 0.78rem; color: #a1a1aa; margin-top: 2px;">
                                    Inscrit le <?= date('d/m/Y', strtotime($user['dateInscription'])) ?>
                                </div>
                            </td>

                            <td>
                                <?php if ($isSelf): ?>
                                    <span class="badge <?= badgeRole($user['role']) ?>">
                                        <?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php else: ?>
                                    <form method="post" class="inline-form" style="gap: 6px;">
                                        <input type="hidden" name="action" value="update_role">
                                        <input type="hidden" name="idUtilisateur" value="<?= $idUser ?>">
                                        <select name="role" style="min-width: 105px;">
                                            <?php foreach ($rolesAutorises as $r): ?>
                                                <option value="<?= $r ?>" <?= $user['role'] === $r ? 'selected' : '' ?>>
                                                    <?= $r ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-secondary" style="padding: 6px 10px;">OK</button>
                                    </form>

                                    <div style="margin-top: 6px;">
                                        <span class="badge <?= badgeRole($user['role']) ?>">
                                            <?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <form method="post" class="inline-form" style="gap: 6px;">
                                    <input type="hidden" name="action" value="update_points">
                                    <input type="hidden" name="idUtilisateur" value="<?= $idUser ?>">
                                    <input
                                        type="number"
                                        name="pointFidelite"
                                        min="0"
                                        value="<?= (int) $user['pointFidelite'] ?>"
                                        style="width: 82px; min-width: 82px;"
                                        aria-label="Points de fidélité"
                                    >
                                    <button type="submit" class="btn btn-secondary" style="padding: 6px 10px;">OK</button>
                                </form>
                            </td>

                            <td>
                                <div><?= $nbCmd ?> commande<?= $nbCmd > 1 ? 's' : '' ?></div>
                                <div style="font-size: 0.82rem; color: #a1a1aa; margin-top: 3px;">
                                    <?= number_format((float) $user['totalDepense'], 2, ',', ' ') ?> € dépensés
                                </div>
                            </td>

                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <a href="utilisateurs.php?view=<?= $idUser ?>" class="btn btn-secondary">Détails</a>

                                    <?php if (!$isSelf): ?>
                                        <form method="post" onsubmit="return confirm('Supprimer définitivement ce compte utilisateur ?');">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="idUtilisateur" value="<?= $idUser ?>">
                                            <button type="submit" class="btn btn-danger">Supprimer</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>