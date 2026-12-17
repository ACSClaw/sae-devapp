<?php
require_once __DIR__ . '/auth_admin.php';

$adminTitle = 'Gestion des commandes';
$adminActive = 'commandes';

$success = '';
$error = '';

$statutsCommande = ['En attente', 'Payée', 'Livrée', 'Annulée'];
$statutsPaiement = ['En attente', 'Réussi', 'Échoué'];

$transitionsAutorisees = [
    'En attente' => ['Payée', 'Annulée'],
    'Payée'      => ['Livrée', 'Annulée'],
    'Livrée'     => [],
    'Annulée'    => [],
];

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
 * Retourne la classe CSS de badge correspondant à un statut de paiement.
 */
function badgeStatutPaiement(string $statut): string
{
    switch ($statut) {
        case 'Réussi':
            return 'badge-green';
        case 'Échoué':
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
            // 1. Modifier le statut d'une commande
            case 'update_statut':
                $idCommande = (int) ($_POST['idCommande'] ?? 0);
                $nouveauStatut = trim($_POST['statutCommande'] ?? '');

                if ($idCommande <= 0 || !in_array($nouveauStatut, $statutsCommande, true)) {
                    $error = 'Statut ou identifiant de commande invalide.';
                } else {
                    $conn->beginTransaction();

                    $stmtOld = $conn->prepare('SELECT statutCommande FROM Commandes
                                               WHERE idCommande = ?');
                    $stmtOld->execute([$idCommande]);
                    $ancienStatut = $stmtOld->fetchColumn();

                    if ($ancienStatut === false) {
                        $conn->rollBack();
                        $error = 'Commande introuvable.';
                    } elseif ($ancienStatut === $nouveauStatut) {
                        $conn->rollBack();
                        $error = 'La commande #' . $idCommande . ' a déjà le statut « ' . $nouveauStatut . ' ».';
                    } elseif (!in_array($nouveauStatut, $transitionsAutorisees[$ancienStatut] ?? [], true)) {
                        $conn->rollBack();
                        $error = 'Transition interdite : impossible de passer de « ' . $ancienStatut . ' » à « ' . $nouveauStatut . ' ».';
                    } else {
                        $stmtUpd = $conn->prepare('UPDATE Commandes
                                                   SET statutCommande = ?
                                                   WHERE idCommande = ?');
                        $stmtUpd->execute([$nouveauStatut, $idCommande]);

                        // Si la commande passe en Annulée, on réintègre le stock des produits
                        if ($nouveauStatut === 'Annulée') {
                            $stmtLignes = $conn->prepare('SELECT idProduit, nbProduit FROM LigneCommande
                                                          WHERE idCommande = ?');
                            $stmtLignes->execute([$idCommande]);
                            $lignes = $stmtLignes->fetchAll();

                            $stmtRestock = $conn->prepare('UPDATE Produits
                                                           SET stock = stock + ?, estDispo = 1
                                                           WHERE idProduit = ?');
                            foreach ($lignes as $ligne) {
                                $stmtRestock->execute([(int) $ligne['nbProduit'], (int) $ligne['idProduit']]);
                            }
                        }

                        $conn->commit();

                        if ($nouveauStatut === 'Payée') {
                            $success = 'Commande #' . $idCommande . ' passée en « Payée » (points de fidélité crédités automatiquement).';
                        } elseif ($nouveauStatut === 'Annulée') {
                            $success = 'Commande #' . $idCommande . ' annulée et stock réintégré.';
                        } else {
                            $success = 'Statut de la commande #' . $idCommande . ' mis à jour (« ' . $nouveauStatut . ' »).';
                        }
                    }
                }
                break;

            // 2. Modifier le statut d'un paiement (depuis la vue détaillée)
            case 'update_paiement':
                $idPaiement = (int) ($_POST['idPaiement'] ?? 0);
                $nouveauStatutPay = trim($_POST['statutPaiement'] ?? '');

                if ($idPaiement <= 0 || !in_array($nouveauStatutPay, $statutsPaiement, true)) {
                    $error = 'Données de paiement invalides.';
                } else {
                    $stmtPay = $conn->prepare('UPDATE Paiements
                                               SET statutPaiement = ?
                                               WHERE idPaiement = ?');
                    $stmtPay->execute([$nouveauStatutPay, $idPaiement]);
                    $success = 'Statut du paiement #' . $idPaiement . ' mis à jour.';
                }
                break;
        }
    } catch (PDOException $ex) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $error = 'Erreur SQL : ' . $ex->getMessage();
    }
}

// Mode détail si ?view=<idCommande> est présent dans l'URL
$viewId = (int) ($_GET['view'] ?? 0);
$detailCommande = null;
$detailLignes = [];
$detailPaiements = [];

if ($viewId > 0) {
    $stmtDetail = $conn->prepare('SELECT c.*, u.nom, u.prenom, u.email, u.telephone, u.pointFidelite FROM Commandes c,Utilisateurs u
                                  WHERE c.idUtilisateur = u.idUtilisateur
                                  AND c.idCommande = ?');
    $stmtDetail->execute([$viewId]);
    $detailCommande = $stmtDetail->fetch() ?: null;

    if ($detailCommande) {
        $stmtLignes = $conn->prepare('SELECT lc.*, p.nomProduit, ip.urlImage, cert.numeroUnique, cert.urlPdf FROM LigneCommande lc
                                      JOIN Produits p ON lc.idProduit = p.idProduit
                                      LEFT JOIN ImagesProduits ip ON ip.idProduit = p.idProduit AND ip.estPrincipale = 1
                                      LEFT JOIN Certificats cert ON cert.idCommande = lc.idCommande AND cert.idProduit = lc.idProduit
                                      WHERE lc.idCommande = ?
                                      ORDER BY p.nomProduit ASC');
        $stmtLignes->execute([$viewId]);
        $detailLignes = $stmtLignes->fetchAll();

        $stmtPays = $conn->prepare('SELECT pay.*, mp.typePaiement FROM Paiements pay,MoyensPaiement mp
                                    WHERE pay.idMoyenPaiement = mp.idMoyenPaiement
                                    AND pay.idCommande = ?
                                    ORDER BY pay.datePaiement DESC');
        $stmtPays->execute([$viewId]);
        $detailPaiements = $stmtPays->fetchAll();
    }
}

// Filtres de recherche pour la liste des commandes
$search = trim($_GET['q'] ?? '');
$filterStatut = trim($_GET['statut'] ?? '');

$sqlCommandes = 'SELECT c.*, u.nom, u.prenom, u.email, COALESCE(SUM(lc.nbProduit), 0) AS nbArticles FROM Commandes c
                 JOIN Utilisateurs u ON c.idUtilisateur = u.idUtilisateur
                 LEFT JOIN LigneCommande lc ON lc.idCommande = c.idCommande';

$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = '(CAST(c.idCommande AS CHAR) LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($filterStatut !== '' && in_array($filterStatut, $statutsCommande, true)) {
    $conditions[] = 'c.statutCommande = ?';
    $params[] = $filterStatut;
}

if (!empty($conditions)) {
    $sqlCommandes .= ' WHERE ' . implode(' AND ', $conditions);
}

$sqlCommandes .= ' GROUP BY c.idCommande, u.idUtilisateur
                   ORDER BY c.dateCommande DESC, c.idCommande DESC';

$stmtCmds = $conn->prepare($sqlCommandes);
$stmtCmds->execute($params);
$commandes = $stmtCmds->fetchAll();

require_once __DIR__ . '/includes/admin_header.php';
?>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<?php if ($detailCommande): ?>
    <?php
        $idDet = (int) $detailCommande['idCommande'];
        $sousTotal = 0.0;
        foreach ($detailLignes as $l) {
            $sousTotal += (float) $l['prixUnitaireAchat'] * (int) $l['nbProduit'];
        }
    ?>
    <section class="admin-card" style="margin-bottom: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <h2 style="margin: 0;">Commande #<?= $idDet ?></h2>
                <span class="badge <?= badgeStatutCommande($detailCommande['statutCommande']) ?>">
                    <?= htmlspecialchars($detailCommande['statutCommande'], ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
            <a href="commandes.php" class="btn btn-secondary">Fermer le détail</a>
        </div>

        <div class="form-grid" style="margin-bottom: 18px;">
            <div style="background: #18181b; border: 1px solid #27272a; border-radius: 8px; padding: 14px;">
                <h3 style="margin: 0 0 8px; font-size: 0.95rem;">Client</h3>
                <div><strong><?= htmlspecialchars($detailCommande['prenom'] . ' ' . $detailCommande['nom'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div style="font-size: 0.88rem; color: #a1a1aa; margin-top: 4px;">
                    <?= htmlspecialchars($detailCommande['email'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if (!empty($detailCommande['telephone'])): ?>
                        - <?= htmlspecialchars($detailCommande['telephone'], ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </div>
                <div style="font-size: 0.85rem; color: #a1a1aa; margin-top: 6px;">
                    Points fidélité actuels : <strong><?= (int) $detailCommande['pointFidelite'] ?> pts</strong>
                </div>
            </div>

            <div style="background: #18181b; border: 1px solid #27272a; border-radius: 8px; padding: 14px;">
                <h3 style="margin: 0 0 8px; font-size: 0.95rem;">Livraison &amp; Date</h3>
                <div style="font-size: 0.9rem;">
                    <?= htmlspecialchars($detailCommande['adresseLivraison'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div style="font-size: 0.85rem; color: #a1a1aa; margin-top: 6px;">
                    Passée le <?= date('d/m/Y à H:i', strtotime($detailCommande['dateCommande'])) ?>
                </div>
            </div>
        </div>

        <h3 style="margin: 0 0 10px; font-size: 1rem;">Articles commandés (<?= count($detailLignes) ?>)</h3>
        <?php if (empty($detailLignes)): ?>
            <p style="color: #a1a1aa;">Aucune ligne de commande enregistrée.</p>
        <?php else: ?>
            <div style="overflow-x: auto; margin-bottom: 18px;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Prix unitaire</th>
                            <th>Quantité</th>
                            <th>Sous-total</th>
                            <th>Certificat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detailLignes as $ligne): ?>
                            <?php $ligneTotal = (float) $ligne['prixUnitaireAchat'] * (int) $ligne['nbProduit']; ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <?php if (!empty($ligne['urlImage'])): ?>
                                            <img
                                                src="../<?= htmlspecialchars($ligne['urlImage'], ENT_QUOTES, 'UTF-8') ?>"
                                                alt=""
                                                style="width: 40px; height: 40px; object-fit: cover; border-radius: 6px; border: 1px solid #3f3f46;"
                                            >
                                        <?php endif; ?>
                                        <div>
                                            <strong><?= htmlspecialchars($ligne['nomProduit'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <div style="font-size: 0.8rem; color: #a1a1aa;">Produit #<?= (int) $ligne['idProduit'] ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= number_format((float) $ligne['prixUnitaireAchat'], 2, ',', ' ') ?> €</td>
                                <td>x<?= (int) $ligne['nbProduit'] ?></td>
                                <td><strong><?= number_format($ligneTotal, 2, ',', ' ') ?> €</strong></td>
                                <td>
                                    <?php if (!empty($ligne['numeroUnique'])): ?>
                                        <a
                                            href="../<?= htmlspecialchars($ligne['urlPdf'], ENT_QUOTES, 'UTF-8') ?>"
                                            target="_blank"
                                            class="btn btn-secondary"
                                            style="padding: 5px 10px; font-size: 0.82rem;"
                                        >
                                            <?= htmlspecialchars($ligne['numeroUnique'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    <?php else: ?>
                                        <span style="color: #a1a1aa; font-size: 0.85rem;">Aucun</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div style="display: flex; justify-content: flex-end; gap: 24px; flex-wrap: wrap; padding: 12px 14px; background: #18181b; border: 1px solid #27272a; border-radius: 8px; margin-bottom: 18px;">
            <div>Sous-total articles : <strong><?= number_format($sousTotal, 2, ',', ' ') ?> €</strong></div>
            <div>Frais de livraison : <strong><?= number_format((float) $detailCommande['fraisLivraison'], 2, ',', ' ') ?> €</strong></div>
            <div style="font-size: 1.05rem;">Total commande : <strong><?= number_format((float) $detailCommande['totalCommande'], 2, ',', ' ') ?> €</strong></div>
        </div>

        <h3 style="margin: 0 0 10px; font-size: 1rem;">Paiements associés (<?= count($detailPaiements) ?>)</h3>
        <?php if (empty($detailPaiements)): ?>
            <p style="color: #a1a1aa; margin: 0;">Aucun paiement enregistré pour cette commande.</p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Moyen</th>
                            <th>Référence</th>
                            <th>Montant</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detailPaiements as $pay): ?>
                            <tr>
                                <td>#<?= (int) $pay['idPaiement'] ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($pay['datePaiement'])) ?></td>
                                <td><?= htmlspecialchars($pay['typePaiement'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?= !empty($pay['refTransaction']) ? htmlspecialchars($pay['refTransaction'], ENT_QUOTES, 'UTF-8') : '<span style="color:#a1a1aa;">—</span>' ?>
                                </td>
                                <td><strong><?= number_format((float) $pay['montant'], 2, ',', ' ') ?> €</strong></td>
                                <td>
                                    <form method="post" action="commandes.php?view=<?= $idDet ?>" class="inline-form" style="gap: 6px;">
                                        <input type="hidden" name="action" value="update_paiement">
                                        <input type="hidden" name="idPaiement" value="<?= (int) $pay['idPaiement'] ?>">
                                        <select name="statutPaiement" style="min-width: 120px;">
                                            <?php foreach ($statutsPaiement as $stPay): ?>
                                                <option value="<?= $stPay ?>" <?= $pay['statutPaiement'] === $stPay ? 'selected' : '' ?>>
                                                    <?= $stPay ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-secondary" style="padding: 6px 10px;">OK</button>
                                        <span class="badge <?= badgeStatutPaiement($pay['statutPaiement']) ?>">
                                            <?= htmlspecialchars($pay['statutPaiement'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </form>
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
        <h2 style="margin: 0;">Liste des commandes (<?= count($commandes) ?>)</h2>

        <form method="get" class="inline-form">
            <input
                type="text"
                name="q"
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="N° commande, nom ou email..."
            >
            <select name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach ($statutsCommande as $st): ?>
                    <option value="<?= $st ?>" <?= $filterStatut === $st ? 'selected' : '' ?>>
                        <?= $st ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary">Filtrer</button>
            <?php if ($search !== '' || $filterStatut !== ''): ?>
                <a href="commandes.php" class="btn btn-secondary">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($commandes)): ?>
        <p style="color: #a1a1aa; margin: 0;">Aucune commande trouvée.</p>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Commande</th>
                        <th>Client</th>
                        <th>Articles</th>
                        <th>Total</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($commandes as $cmd): ?>
                        <?php $idCmd = (int) $cmd['idCommande']; ?>
                        <tr>
                            <td>
                                <strong>#<?= $idCmd ?></strong>
                                <div style="font-size: 0.82rem; color: #a1a1aa; margin-top: 3px;">
                                    <?= date('d/m/Y à H:i', strtotime($cmd['dateCommande'])) ?>
                                </div>
                            </td>

                            <td>
                                <strong><?= htmlspecialchars($cmd['prenom'] . ' ' . $cmd['nom'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <div style="font-size: 0.82rem; color: #a1a1aa; margin-top: 3px;">
                                    <?= htmlspecialchars($cmd['email'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </td>

                            <td>
                                <?= (int) $cmd['nbArticles'] ?> article<?= (int) $cmd['nbArticles'] > 1 ? 's' : '' ?>
                            </td>

                            <td>
                                <strong><?= number_format((float) $cmd['totalCommande'], 2, ',', ' ') ?> €</strong>
                                <?php if ((float) $cmd['fraisLivraison'] > 0): ?>
                                    <div style="font-size: 0.8rem; color: #a1a1aa;">
                                        dont <?= number_format((float) $cmd['fraisLivraison'], 2, ',', ' ') ?> € livr.
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php $suivants = $transitionsAutorisees[$cmd['statutCommande']] ?? []; ?>
                                <?php if (!empty($suivants)): ?>
                                    <form method="post" class="inline-form" style="gap: 6px;">
                                        <input type="hidden" name="action" value="update_statut">
                                        <input type="hidden" name="idCommande" value="<?= $idCmd ?>">
                                        <select name="statutCommande" style="min-width: 120px;">
                                            <option value="<?= htmlspecialchars($cmd['statutCommande'], ENT_QUOTES, 'UTF-8') ?>" selected>
                                                <?= htmlspecialchars($cmd['statutCommande'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                            <?php foreach ($suivants as $st): ?>
                                                <option value="<?= $st ?>"><?= $st ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-secondary" style="padding: 6px 10px;">OK</button>
                                    </form>
                                <?php endif; ?>

                                <div style="<?= !empty($suivants) ? 'margin-top: 6px;' : '' ?>">
                                    <span class="badge <?= badgeStatutCommande($cmd['statutCommande']) ?>">
                                        <?= htmlspecialchars($cmd['statutCommande'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>
                            </td>

                            <td>
                                <a href="commandes.php?view=<?= $idCmd ?>" class="btn btn-secondary">Détails</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>