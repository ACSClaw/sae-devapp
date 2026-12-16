<?php
require_once __DIR__ . '/auth_admin.php';

$adminTitle = 'Catégories & Sous-catégories';
$adminActive = 'categories';

$success = '';
$error = '';

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        switch ($action) {
            // 1. Ajouter une catégorie parente
            case 'add_cat':
                $nom = trim($_POST['nomCategorie'] ?? '');
                if ($nom === '') {
                    $error = 'Le nom de la catégorie est obligatoire.';
                } else {
                    $stmt = $conn->prepare('INSERT INTO Categories (nomCategorie) VALUES (?)');
                    $stmt->execute([$nom]);
                    $success = 'Catégorie « ' . $nom . ' » ajoutée.';
                }
                break;

            // 2. Modifier une catégorie parente
            case 'edit_cat':
                $id = (int) ($_POST['idCategorie'] ?? 0);
                $nom = trim($_POST['nomCategorie'] ?? '');
                if ($id <= 0 || $nom === '') {
                    $error = 'Données invalides pour la modification.';
                } else {
                    $stmt = $conn->prepare('UPDATE Categories SET nomCategorie = ? WHERE idCategorie = ?');
                    $stmt->execute([$nom, $id]);
                    $success = 'Catégorie renommée.';
                }
                break;

            // 3. Supprimer une catégorie parente (interdit si produits ou sous-catégories)
            case 'delete_cat':
                $id = (int) ($_POST['idCategorie'] ?? 0);

                $stmtProd = $conn->prepare('
                    SELECT COUNT(*)
                    FROM Produits p, SousCategories sc
                    WHERE p.idSousCategorie = sc.idSousCategorie
                    AND sc.idCategorie = ?
                ');
                $stmtProd->execute([$id]);
                $nbProduits = (int) $stmtProd->fetchColumn();

                $stmtSub = $conn->prepare('SELECT COUNT(*) FROM SousCategories WHERE idCategorie = ?');
                $stmtSub->execute([$id]);
                $nbSousCats = (int) $stmtSub->fetchColumn();

                if ($nbProduits > 0) {
                    $error = "Suppression impossible : cette catégorie contient encore $nbProduits produit(s).";
                } elseif ($nbSousCats > 0) {
                    $error = "Suppression impossible : supprimez ou déplacez d'abord ses $nbSousCats sous-catégorie(s).";
                } else {
                    $stmt = $conn->prepare('DELETE FROM Categories WHERE idCategorie = ?');
                    $stmt->execute([$id]);
                    $success = 'Catégorie supprimée.';
                }
                break;

            // 4. Ajouter une sous-catégorie
            case 'add_subcat':
                $nom = trim($_POST['nomSousCategorie'] ?? '');
                $idParent = (int) ($_POST['idCategorie'] ?? 0);
                if ($nom === '' || $idParent <= 0) {
                    $error = 'Veuillez renseigner un nom et choisir une catégorie parente.';
                } else {
                    $stmt = $conn->prepare('INSERT INTO SousCategories (nomSousCategorie, idCategorie) VALUES (?, ?)');
                    $stmt->execute([$nom, $idParent]);
                    $success = 'Sous-catégorie « ' . $nom . ' » ajoutée.';
                }
                break;

            // 5. Modifier une sous-catégorie (nom et/ou catégorie parente)
            case 'edit_subcat':
                $id = (int) ($_POST['idSousCategorie'] ?? 0);
                $nom = trim($_POST['nomSousCategorie'] ?? '');
                $idParent = (int) ($_POST['idCategorie'] ?? 0);
                if ($id <= 0 || $nom === '' || $idParent <= 0) {
                    $error = 'Données invalides pour la modification.';
                } else {
                    $stmt = $conn->prepare('UPDATE SousCategories SET nomSousCategorie = ?, idCategorie = ? WHERE idSousCategorie = ?');
                    $stmt->execute([$nom, $idParent, $id]);
                    $success = 'Sous-catégorie mise à jour.';
                }
                break;

            // 6. Supprimer une sous-catégorie (interdit si au moins 1 produit)
            case 'delete_subcat':
                $id = (int) ($_POST['idSousCategorie'] ?? 0);

                $stmtProd = $conn->prepare('SELECT COUNT(*) FROM Produits WHERE idSousCategorie = ?');
                $stmtProd->execute([$id]);
                $nbProduits = (int) $stmtProd->fetchColumn();

                if ($nbProduits > 0) {
                    $error = "Suppression impossible : cette sous-catégorie contient encore $nbProduits produit(s).";
                } else {
                    $stmt = $conn->prepare('DELETE FROM SousCategories WHERE idSousCategorie = ?');
                    $stmt->execute([$id]);
                    $success = 'Sous-catégorie supprimée.';
                }
                break;
        }
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {
            $error = 'Opération impossible : ce nom existe déjà ou l\'élément est encore utilisé par des produits.';
        } else {
            $error = 'Erreur SQL : ' . $ex->getMessage();
        }
    }
}

// Récupération des catégories avec le nombre de produits rattachés (LEFT JOIN pour garder les catégories vides)
$categories = $conn->query('SELECT c.idCategorie, c.nomCategorie, COUNT(p.idProduit) AS nbProduits FROM Categories c
                            LEFT JOIN SousCategories sc ON sc.idCategorie = c.idCategorie
                            LEFT JOIN Produits p ON p.idSousCategorie = sc.idSousCategorie
                            GROUP BY c.idCategorie, c.nomCategorie
                            ORDER BY c.nomCategorie ASC')->fetchAll();

// Récupération des sous-catégories avec leur nombre de produits
$sousCategories = $conn->query('SELECT sc.idSousCategorie, sc.nomSousCategorie, sc.idCategorie, COUNT(p.idProduit) AS nbProduits FROM SousCategories sc
                                LEFT JOIN Produits p ON p.idSousCategorie = sc.idSousCategorie
                                GROUP BY sc.idSousCategorie, sc.nomSousCategorie, sc.idCategorie
                                ORDER BY sc.nomSousCategorie ASC')->fetchAll();

// Regroupement des sous-catégories par idCategorie parente
$subByParent = [];
foreach ($sousCategories as $sc) {
    $subByParent[$sc['idCategorie']][] = $sc;
}

require_once __DIR__ . '/includes/admin_header.php';
?>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="cat-forms-grid">
    <section class="admin-card">
        <h2>Nouvelle catégorie parente</h2>
        <form method="post" class="inline-form">
            <input type="hidden" name="action" value="add_cat">
            <input type="text" name="nomCategorie" placeholder="Ex : Parcelles, Équipement..." required>
            <button type="submit" class="btn">Ajouter</button>
        </form>
    </section>

    <section class="admin-card">
        <h2>Nouvelle sous-catégorie</h2>
        <form method="post" class="inline-form">
            <input type="hidden" name="action" value="add_subcat">
            <select name="idCategorie" required>
                <option value="">-- Catégorie parente --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['idCategorie'] ?>">
                        <?= htmlspecialchars($cat['nomCategorie'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="nomSousCategorie" placeholder="Ex : Lune, Mars, Combinaisons..." required>
            <button type="submit" class="btn">Ajouter</button>
        </form>
    </section>
</div>

<section class="admin-card" style="margin-top: 20px;">
    <h2>Arborescence du catalogue</h2>

    <?php if (empty($categories)): ?>
        <p style="color: #a1a1aa;">Aucune catégorie enregistrée pour le moment.</p>
    <?php else: ?>
        <?php foreach ($categories as $cat): ?>
            <?php $enfants = $subByParent[$cat['idCategorie']] ?? []; ?>
            <div class="cat-tree-block">
                <div class="cat-parent-row">
                    <form method="post" class="inline-form" style="flex: 1;">
                        <input type="hidden" name="action" value="edit_cat">
                        <input type="hidden" name="idCategorie" value="<?= (int) $cat['idCategorie'] ?>">
                        <input type="text" name="nomCategorie" value="<?= htmlspecialchars($cat['nomCategorie'], ENT_QUOTES, 'UTF-8') ?>" required>
                        <button type="submit" class="btn btn-secondary">Renommer</button>
                    </form>

                    <span class="count-pill"><?= (int) $cat['nbProduits'] ?> produit(s)</span>

                    <form method="post" onsubmit="return confirm('Supprimer définitivement cette catégorie ?');">
                        <input type="hidden" name="action" value="delete_cat">
                        <input type="hidden" name="idCategorie" value="<?= (int) $cat['idCategorie'] ?>">
                        <button type="submit" class="btn btn-danger" <?= ($cat['nbProduits'] > 0 || count($enfants) > 0) ? 'disabled title="Videz d\'abord les sous-catégories et produits"' : '' ?>>
                            Supprimer
                        </button>
                    </form>
                </div>

                <?php if (!empty($enfants)): ?>
                    <div class="cat-children-list">
                        <?php foreach ($enfants as $sc): ?>
                            <div class="cat-child-row">
                                <form method="post" class="inline-form" style="flex: 1;">
                                    <input type="hidden" name="action" value="edit_subcat">
                                    <input type="hidden" name="idSousCategorie" value="<?= (int) $sc['idSousCategorie'] ?>">
                                    <input type="text" name="nomSousCategorie" value="<?= htmlspecialchars($sc['nomSousCategorie'], ENT_QUOTES, 'UTF-8') ?>" required>
                                    <select name="idCategorie" aria-label="Catégorie parente">
                                        <?php foreach ($categories as $opt): ?>
                                            <option value="<?= (int) $opt['idCategorie'] ?>" <?= $opt['idCategorie'] == $sc['idCategorie'] ? 'selected' : '' ?>>
                                                Parent : <?= htmlspecialchars($opt['nomCategorie'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-secondary">Enregistrer</button>
                                </form>

                                <span class="count-pill"><?= (int) $sc['nbProduits'] ?> produit(s)</span>

                                <form method="post" onsubmit="return confirm('Supprimer définitivement cette sous-catégorie ?');">
                                    <input type="hidden" name="action" value="delete_subcat">
                                    <input type="hidden" name="idSousCategorie" value="<?= (int) $sc['idSousCategorie'] ?>">
                                    <button type="submit" class="btn btn-danger" <?= $sc['nbProduits'] > 0 ? 'disabled title="Contient encore des produits"' : '' ?>>
                                        Supprimer
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="cat-empty-child">Aucune sous-catégorie.</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>