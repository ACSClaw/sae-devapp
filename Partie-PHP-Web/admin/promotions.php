<?php
require_once __DIR__ . '/auth_admin.php';

$adminTitle = 'Gestion des promotions';
$adminActive = 'promotions';

$success = '';
$error = '';

/**
 * Vérifie qu'une chaîne correspond bien à une date YYYY-MM-DD valide.
 */
function estDateValide(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/**
 * Retourne le statut temporel d'une promotion par rapport à la date du jour.
 */
function statutPromo(string $dateDebut, string $dateFin): string
{
    $aujourdhui = date('Y-m-d');
    if ($aujourdhui < $dateDebut) {
        return 'À venir';
    }
    if ($aujourdhui > $dateFin) {
        return 'Expirée';
    }
    return 'Active';
}

/**
 * Retourne la classe CSS de badge correspondant au statut d'une promotion.
 */
function badgeStatutPromo(string $statut): string
{
    switch ($statut) {
        case 'Active':
            return 'badge-green';
        case 'À venir':
            return 'badge-purple';
        default:
            return 'badge-red';
    }
}

// Traitement des formulaires POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        switch ($action) {
            // 1. Ajouter une nouvelle promotion
            case 'add_promo':
                $nomPromo = trim($_POST['nomPromo'] ?? '');
                $pourcentageStr = str_replace(',', '.', trim($_POST['pourcentage'] ?? ''));
                $pourcentage = is_numeric($pourcentageStr) ? (float) $pourcentageStr : -1.0;
                $dateDebut = trim($_POST['dateDebut'] ?? '');
                $dateFin = trim($_POST['dateFin'] ?? '');

                if ($nomPromo === '' || strlen($nomPromo) > 100) {
                    $error = 'Le nom de la promotion est obligatoire (100 caractères max).';
                } elseif ($pourcentage <= 0 || $pourcentage > 100) {
                    $error = 'Le pourcentage doit être compris entre 0,01 % et 100 %.';
                } elseif (!estDateValide($dateDebut) || !estDateValide($dateFin)) {
                    $error = 'Les dates de début et de fin sont invalides.';
                } elseif ($dateFin < $dateDebut) {
                    $error = 'La date de fin doit être supérieure ou égale à la date de début.';
                } else {
                    $stmtAdd = $conn->prepare('INSERT INTO Promotions (nomPromo, pourcentage, dateDebut, dateFin)
                                               VALUES (?, ?, ?, ?)');
                    $stmtAdd->execute([$nomPromo, $pourcentage, $dateDebut, $dateFin]);
                    $success = 'Promotion « ' . $nomPromo . ' » créée avec succès.';
                }
                break;

            // 2. Modifier une promotion existante
            case 'update_promo':
                $idPromo = (int) ($_POST['idPromo'] ?? 0);
                $nomPromo = trim($_POST['nomPromo'] ?? '');
                $pourcentageStr = str_replace(',', '.', trim($_POST['pourcentage'] ?? ''));
                $pourcentage = is_numeric($pourcentageStr) ? (float) $pourcentageStr : -1.0;
                $dateDebut = trim($_POST['dateDebut'] ?? '');
                $dateFin = trim($_POST['dateFin'] ?? '');

                if ($idPromo <= 0) {
                    $error = 'Identifiant de promotion invalide.';
                } elseif ($nomPromo === '' || strlen($nomPromo) > 100) {
                    $error = 'Le nom de la promotion est obligatoire (100 caractères max).';
                } elseif ($pourcentage <= 0 || $pourcentage > 100) {
                    $error = 'Le pourcentage doit être compris entre 0,01 % et 100 %.';
                } elseif (!estDateValide($dateDebut) || !estDateValide($dateFin)) {
                    $error = 'Les dates de début et de fin sont invalides.';
                } elseif ($dateFin < $dateDebut) {
                    $error = 'La date de fin doit être supérieure ou égale à la date de début.';
                } else {
                    $stmtUpd = $conn->prepare('UPDATE Promotions
                                               SET nomPromo = ?, pourcentage = ?, dateDebut = ?, dateFin = ?
                                               WHERE idPromo = ?');
                    $stmtUpd->execute([$nomPromo, $pourcentage, $dateDebut, $dateFin, $idPromo]);
                    $success = 'Promotion #' . $idPromo . ' mise à jour.';
                }
                break;

            // 3. Supprimer une promotion (les produits passent automatiquement à idPromo = NULL)
            case 'delete_promo':
                $idPromo = (int) ($_POST['idPromo'] ?? 0);

                if ($idPromo <= 0) {
                    $error = 'Identifiant de promotion invalide.';
                } else {
                    $stmtDel = $conn->prepare('DELETE FROM Promotions
                                               WHERE idPromo = ?');
                    $stmtDel->execute([$idPromo]);

                    if ($stmtDel->rowCount() === 0) {
                        $error = 'Promotion introuvable.';
                    } else {
                        $success = 'Promotion #' . $idPromo . ' supprimée (les produits associés ont été détachés).';
                    }
                }
                break;

            // 4. Associer un produit à cette promotion
            case 'assign_produit':
                $idPromo = (int) ($_POST['idPromo'] ?? 0);
                $idProduit = (int) ($_POST['idProduit'] ?? 0);

                if ($idPromo <= 0 || $idProduit <= 0) {
                    $error = 'Produit ou promotion invalide.';
                } else {
                    $stmtCheck = $conn->prepare('SELECT idPromo FROM Promotions
                                                 WHERE idPromo = ?');
                    $stmtCheck->execute([$idPromo]);

                    if ($stmtCheck->fetchColumn() === false) {
                        $error = 'Promotion introuvable.';
                    } else {
                        $stmtAssign = $conn->prepare('UPDATE Produits
                                                      SET idPromo = ?
                                                      WHERE idProduit = ?');
                        $stmtAssign->execute([$idPromo, $idProduit]);
                        $success = 'Produit #' . $idProduit . ' associé à la promotion #' . $idPromo . '.';
                    }
                }
                break;

            // 5. Retirer un produit d'une promotion
            case 'detach_produit':
                $idPromo = (int) ($_POST['idPromo'] ?? 0);
                $idProduit = (int) ($_POST['idProduit'] ?? 0);

                if ($idPromo <= 0 || $idProduit <= 0) {
                    $error = 'Produit ou promotion invalide.';
                } else {
                    $stmtDetach = $conn->prepare('UPDATE Produits
                                                  SET idPromo = NULL
                                                  WHERE idProduit = ? AND idPromo = ?');
                    $stmtDetach->execute([$idProduit, $idPromo]);
                    $success = 'Produit #' . $idProduit . ' retiré de la promotion.';
                }
                break;
        }
    } catch (PDOException $ex) {
        $error = 'Erreur SQL : ' . $ex->getMessage();
    }
}

// Mode édition si ?edit=<idPromo> est présent dans l'URL
$editId = (int) ($_GET['edit'] ?? 0);
$editPromo = null;
$produitsLies = [];
$produitsDisponibles = [];

if ($editId > 0) {
    $stmtEdit = $conn->prepare('SELECT idPromo, nomPromo, pourcentage, dateDebut, dateFin
                                FROM Promotions
                                WHERE idPromo = ?');
    $stmtEdit->execute([$editId]);
    $editPromo = $stmtEdit->fetch() ?: null;

    if ($editPromo) {
        $stmtLies = $conn->prepare('SELECT idProduit, nomProduit, prixProduit, stock, estDispo
                                    FROM Produits
                                    WHERE idPromo = ?
                                    ORDER BY nomProduit ASC');
        $stmtLies->execute([$editId]);
        $produitsLies = $stmtLies->fetchAll();

        $stmtDispos = $conn->prepare('SELECT idProduit, nomProduit, idPromo
                                      FROM Produits
                                      WHERE idPromo IS NULL OR idPromo <> ?
                                      ORDER BY nomProduit ASC');
        $stmtDispos->execute([$editId]);
        $produitsDisponibles = $stmtDispos->fetchAll();
    }
}

// Filtres GET pour la liste des promotions
$search = trim($_GET['q'] ?? '');
$filterStatut = trim($_GET['statut'] ?? '');

$sqlPromos = 'SELECT pr.idPromo, pr.nomPromo, pr.pourcentage, pr.dateDebut, pr.dateFin, COUNT(p.idProduit) AS nbProduits FROM Promotions pr
              LEFT JOIN Produits p ON p.idPromo = pr.idPromo';

$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = 'pr.nomPromo LIKE ?';
    $params[] = '%' . $search . '%';
}

if ($filterStatut === 'active') {
    $conditions[] = 'pr.dateDebut <= CURDATE() AND pr.dateFin >= CURDATE()';
} elseif ($filterStatut === 'avenir') {
    $conditions[] = 'pr.dateDebut > CURDATE()';
} elseif ($filterStatut === 'expiree') {
    $conditions[] = 'pr.dateFin < CURDATE()';
}

if (!empty($conditions)) {
    $sqlPromos .= ' WHERE ' . implode(' AND ', $conditions);
}

$sqlPromos .= ' GROUP BY pr.idPromo
                ORDER BY pr.dateDebut DESC, pr.idPromo DESC';

$stmtPromos = $conn->prepare($sqlPromos);
$stmtPromos->execute($params);
$promotions = $stmtPromos->fetchAll();

require_once __DIR__ . '/includes/admin_header.php';
?>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<section class="admin-card" style="margin-bottom: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
        <h2 style="margin: 0;">
            <?= $editPromo ? 'Modifier la promotion #' . (int) $editPromo['idPromo'] : 'Créer une promotion' ?>
        </h2>
        <?php if ($editPromo): ?>
            <a href="promotions.php" class="btn btn-secondary">Annuler la modification</a>
        <?php endif; ?>
    </div>

    <form method="post" action="<?= $editPromo ? 'promotions.php?edit=' . (int) $editPromo['idPromo'] : 'promotions.php' ?>">
        <input type="hidden" name="action" value="<?= $editPromo ? 'update_promo' : 'add_promo' ?>">
        <?php if ($editPromo): ?>
            <input type="hidden" name="idPromo" value="<?= (int) $editPromo['idPromo'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-group">
                <label for="nomPromo">Nom de la promotion *</label>
                <input
                    type="text"
                    id="nomPromo"
                    name="nomPromo"
                    maxlength="100"
                    required
                    value="<?= htmlspecialchars($editPromo['nomPromo'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Ex : Soldes Interstellaires"
                >
            </div>

            <div class="form-group">
                <label for="pourcentage">Réduction (%) *</label>
                <input
                    type="number"
                    id="pourcentage"
                    name="pourcentage"
                    step="0.01"
                    min="0.01"
                    max="100"
                    required
                    value="<?= htmlspecialchars($editPromo['pourcentage'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Ex : 15.00"
                >
            </div>

            <div class="form-group">
                <label for="dateDebut">Date de début *</label>
                <input
                    type="date"
                    id="dateDebut"
                    name="dateDebut"
                    required
                    value="<?= htmlspecialchars($editPromo['dateDebut'] ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div class="form-group">
                <label for="dateFin">Date de fin *</label>
                <input
                    type="date"
                    id="dateFin"
                    name="dateFin"
                    required
                    value="<?= htmlspecialchars($editPromo['dateFin'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>
        </div>

        <div style="margin-top: 16px; display: flex; gap: 10px;">
            <button type="submit" class="btn">
                <?= $editPromo ? 'Enregistrer les modifications' : 'Ajouter la promotion' ?>
            </button>
            <?php if ($editPromo): ?>
                <a href="promotions.php" class="btn btn-secondary">Retour</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($editPromo): ?>
        <?php
            $idEdit = (int) $editPromo['idPromo'];
            $taux = (float) $editPromo['pourcentage'];
        ?>
        <hr style="border: none; border-top: 1px solid #27272a; margin: 22px 0;">

        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 12px;">
            <h3 style="margin: 0; font-size: 1rem;">
                Produits bénéficiant de cette promotion (<?= count($produitsLies) ?>)
            </h3>

            <?php if (!empty($produitsDisponibles)): ?>
                <form method="post" action="promotions.php?edit=<?= $idEdit ?>" class="inline-form">
                    <input type="hidden" name="action" value="assign_produit">
                    <input type="hidden" name="idPromo" value="<?= $idEdit ?>">
                    <select name="idProduit" required style="max-width: 300px;">
                        <option value="">-- Associer un produit --</option>
                        <?php foreach ($produitsDisponibles as $prodDispo): ?>
                            <option value="<?= (int) $prodDispo['idProduit'] ?>">
                                <?= htmlspecialchars($prodDispo['nomProduit'], ENT_QUOTES, 'UTF-8') ?>
                                <?= $prodDispo['idPromo'] !== null ? ' (autre promo active)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-secondary">Associer</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (empty($produitsLies)): ?>
            <p style="color: #a1a1aa; margin: 0;">Aucun produit n'est actuellement lié à cette promotion.</p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Prix normal</th>
                            <th>Prix remisé (-<?= number_format($taux, 2, ',', ' ') ?> %)</th>
                            <th>Stock</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produitsLies as $prod): ?>
                            <?php
                                $prixNormal = (float) $prod['prixProduit'];
                                $prixRemise = $prixNormal * (1 - $taux / 100);
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($prod['nomProduit'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td style="color: #a1a1aa; text-decoration: line-through;">
                                    <?= number_format($prixNormal, 2, ',', ' ') ?> €
                                </td>
                                <td>
                                    <strong><?= number_format($prixRemise, 2, ',', ' ') ?> €</strong>
                                </td>
                                <td><?= (int) $prod['stock'] ?></td>
                                <td>
                                    <form method="post" action="promotions.php?edit=<?= $idEdit ?>">
                                        <input type="hidden" name="action" value="detach_produit">
                                        <input type="hidden" name="idPromo" value="<?= $idEdit ?>">
                                        <input type="hidden" name="idProduit" value="<?= (int) $prod['idProduit'] ?>">
                                        <button type="submit" class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.82rem;">
                                            Retirer
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="admin-card">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 12px;">
        <h2 style="margin: 0;">Liste des promotions (<?= count($promotions) ?>)</h2>

        <form method="get" class="inline-form">
            <input
                type="text"
                name="q"
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Nom de la promotion..."
            >
            <select name="statut">
                <option value="">Tous les statuts</option>
                <option value="active" <?= $filterStatut === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="avenir" <?= $filterStatut === 'avenir' ? 'selected' : '' ?>>À venir</option>
                <option value="expiree" <?= $filterStatut === 'expiree' ? 'selected' : '' ?>>Expirée</option>
            </select>
            <button type="submit" class="btn btn-secondary">Filtrer</button>
            <?php if ($search !== '' || $filterStatut !== ''): ?>
                <a href="promotions.php" class="btn btn-secondary">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($promotions)): ?>
        <p style="color: #a1a1aa; margin: 0;">Aucune promotion trouvée.</p>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Promotion</th>
                        <th>Réduction</th>
                        <th>Période</th>
                        <th>Produits</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($promotions as $promo): ?>
                        <?php
                            $idPromo = (int) $promo['idPromo'];
                            $statut = statutPromo($promo['dateDebut'], $promo['dateFin']);
                            $nbProd = (int) $promo['nbProduits'];
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($promo['nomPromo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <div style="font-size: 0.8rem; color: #a1a1aa; margin-top: 2px;">
                                    #<?= $idPromo ?>
                                </div>
                            </td>

                            <td>
                                <strong>-<?= number_format((float) $promo['pourcentage'], 2, ',', ' ') ?> %</strong>
                            </td>

                            <td>
                                Du <?= date('d/m/Y', strtotime($promo['dateDebut'])) ?>
                                <div style="font-size: 0.82rem; color: #a1a1aa; margin-top: 2px;">
                                    au <?= date('d/m/Y', strtotime($promo['dateFin'])) ?>
                                </div>
                            </td>

                            <td>
                                <?= $nbProd ?> produit<?= $nbProd > 1 ? 's' : '' ?>
                            </td>

                            <td>
                                <span class="badge <?= badgeStatutPromo($statut) ?>">
                                    <?= htmlspecialchars($statut, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>

                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <a href="promotions.php?edit=<?= $idPromo ?>" class="btn btn-secondary">Modifier / Produits</a>
                                    <form method="post" onsubmit="return confirm('Supprimer cette promotion ? Les produits associés ne seront pas supprimés.');">
                                        <input type="hidden" name="action" value="delete_promo">
                                        <input type="hidden" name="idPromo" value="<?= $idPromo ?>">
                                        <button type="submit" class="btn btn-danger">Supprimer</button>
                                    </form>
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