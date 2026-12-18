<?php
require_once __DIR__ . '/includes/verif.php';

$statutsCommande = ['En attente', 'Payée', 'Livrée', 'Annulée'];

/**
 * Retourne la classe CSS de badge correspondant à un statut de commande.
 */
function badgeStatutCommande(string $statut): string
{
    switch ($statut) {
        case 'Payée':
            return 'status-purple';
        case 'Livrée':
            return 'status-green';
        case 'Annulée':
            return 'status-red';
        default:
            return 'status-orange';
    }
}

/**
 * Retourne la classe CSS de badge correspondant à un statut de paiement.
 */
function badgeStatutPaiement(string $statut): string
{
    switch ($statut) {
        case 'Réussi':
            return 'status-green';
        case 'Échoué':
            return 'status-red';
        default:
            return 'status-orange';
    }
}

$success = '';
$error = '';

// Traitement de l'annulation d'une commande (uniquement si "En attente" et appartenant au client)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'cancel_order') {
        $idCommande = (int) ($_POST['idCommande'] ?? 0);

        if ($idCommande <= 0) {
            $error = 'Identifiant de commande invalide.';
        } else {
            try {
                $conn->beginTransaction();

                $stmtCheck = $conn->prepare('SELECT statutCommande
                                             FROM Commandes
                                             WHERE idCommande = ?
                                             AND idUtilisateur = ?');
                $stmtCheck->execute([$idCommande, $idUtilisateur]);
                $statutActuel = $stmtCheck->fetchColumn();

                if ($statutActuel === false) {
                    $conn->rollBack();
                    $error = 'Commande introuvable.';
                } elseif ($statutActuel !== 'En attente') {
                    $conn->rollBack();
                    $error = 'Seule une commande « En attente » peut être annulée.';
                } else {
                    $stmtCancel = $conn->prepare("UPDATE Commandes
                                                  SET statutCommande = 'Annulée'
                                                  WHERE idCommande = ?
                                                  AND idUtilisateur = ?");
                    $stmtCancel->execute([$idCommande, $idUtilisateur]);

                    // Réintègre le stock des produits de la commande annulée
                    $stmtLignes = $conn->prepare('SELECT idProduit, nbProduit
                                                  FROM LigneCommande
                                                  WHERE idCommande = ?');
                    $stmtLignes->execute([$idCommande]);
                    $lignesAnnulees = $stmtLignes->fetchAll();

                    $stmtRestock = $conn->prepare('UPDATE Produits
                                                   SET stock = stock + ?, estDispo = 1
                                                   WHERE idProduit = ?');
                    foreach ($lignesAnnulees as $ligne) {
                        $stmtRestock->execute([(int) $ligne['nbProduit'], (int) $ligne['idProduit']]);
                    }

                    $conn->commit();
                    $success = 'Votre commande #' . $idCommande . ' a bien été annulée.';
                }
            } catch (PDOException $ex) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $error = 'Une erreur technique est survenue lors de l\'annulation.';
            }
        }
    }
}

// Statistiques personnelles du client
$stmtStats = $conn->prepare("SELECT COUNT(*) AS nbTotal,
                                    SUM(IF(statutCommande IN ('En attente', 'Payée'), 1, 0)) AS nbEnCours,
                                    SUM(IF(statutCommande IN ('Payée', 'Livrée'), totalCommande, 0)) AS totalDepense
                             FROM Commandes
                             WHERE idUtilisateur = ?");
$stmtStats->execute([$idUtilisateur]);
$stats = $stmtStats->fetch();

$nbTotal = (int) ($stats['nbTotal'] ?? 0);
$nbEnCours = (int) ($stats['nbEnCours'] ?? 0);
$totalDepense = (float) ($stats['totalDepense'] ?? 0);

// Vue détaillée si ?view=<idCommande> est présent dans l'URL
$viewId = (int) ($_GET['view'] ?? 0);
$detailCommande = null;
$detailLignes = [];
$detailPaiements = [];

if ($viewId > 0) {
    $stmtDetail = $conn->prepare('SELECT idCommande, dateCommande, statutCommande, totalCommande, fraisLivraison, adresseLivraison
                                  FROM Commandes
                                  WHERE idCommande = ?
                                  AND idUtilisateur = ?');
    $stmtDetail->execute([$viewId, $idUtilisateur]);
    $detailCommande = $stmtDetail->fetch() ?: null;

    if ($detailCommande) {
        $stmtLignes = $conn->prepare('SELECT lc.idProduit, lc.nbProduit, lc.prixUnitaireAchat,p.nomProduit, p.estPack, ip.urlImage,cert.numeroUnique, cert.urlPdf
                                      FROM LigneCommande lc
                                      JOIN Produits p ON lc.idProduit = p.idProduit
                                      LEFT JOIN ImagesProduits ip ON ip.idProduit = p.idProduit AND ip.estPrincipale = 1
                                      LEFT JOIN Certificats cert ON cert.idCommande = lc.idCommande AND cert.idProduit = lc.idProduit
                                      WHERE lc.idCommande = ?
                                      ORDER BY p.nomProduit ASC');
        $stmtLignes->execute([$viewId]);
        $detailLignes = $stmtLignes->fetchAll();

        $stmtPays = $conn->prepare('SELECT pay.idPaiement, pay.datePaiement, pay.montant, pay.statutPaiement, pay.refTransaction,mp.typePaiement
                                    FROM Paiements pay, MoyensPaiement mp
                                    WHERE pay.idMoyenPaiement = mp.idMoyenPaiement
                                    AND pay.idCommande = ?
                                    ORDER BY pay.datePaiement DESC');
        $stmtPays->execute([$viewId]);
        $detailPaiements = $stmtPays->fetchAll();
    } else {
        $error = 'Commande introuvable.';
    }
}

// Filtre GET par statut pour la liste
$filterStatut = trim($_GET['statut'] ?? '');
if ($filterStatut !== '' && !in_array($filterStatut, $statutsCommande, true)) {
    $filterStatut = '';
}

$sqlListe = 'SELECT c.idCommande, c.dateCommande, c.statutCommande, c.totalCommande, c.fraisLivraison,SUM(lc.nbProduit) AS nbArticles
             FROM Commandes c
             LEFT JOIN LigneCommande lc ON lc.idCommande = c.idCommande
             WHERE c.idUtilisateur = ?';
$paramsListe = [$idUtilisateur];

if ($filterStatut !== '') {
    $sqlListe .= ' AND c.statutCommande = ?';
    $paramsListe[] = $filterStatut;
}

$sqlListe .= ' GROUP BY c.idCommande, c.dateCommande, c.statutCommande, c.totalCommande, c.fraisLivraison
               ORDER BY c.dateCommande DESC, c.idCommande DESC';

$stmtListe = $conn->prepare($sqlListe);
$stmtListe->execute($paramsListe);
$commandes = $stmtListe->fetchAll();

$pageTitle = 'Mes commandes';
$activePage = 'commandes';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section-wrap account-page">
    <nav class="breadcrumbs" aria-label="Fil d'Ariane">
        <a href="index.php">Accueil</a>
        <span>/</span>
        <a href="compte.php">Mon compte</a>
        <span>/</span>
        <span>Mes commandes</span>
    </nav>

    <div class="account-header">
        <div>
            <span class="eyebrow">Espace explorateur</span>
            <h1>Mes commandes</h1>
        </div>
        <a href="categories.php" class="button button-ghost button-sm">Continuer mes achats</a>
    </div>

    <nav class="account-tabs" aria-label="Navigation du compte">
        <a href="compte.php">Paramètres du compte</a>
        <a href="commandes.php" class="is-active">Mes commandes (<?= $nbTotal ?>)</a>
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
            <span>Total des commandes</span>
            <strong><?= $nbTotal ?></strong>
        </div>
        <div class="account-stat-card">
            <span>Commandes en cours</span>
            <strong><?= $nbEnCours ?></strong>
        </div>
        <div class="account-stat-card">
            <span>Montant validé</span>
            <strong><?= number_format($totalDepense, 2, ',', ' ') ?> €</strong>
        </div>
    </div>

    <?php if ($detailCommande): ?>
        <?php
            $idDet = (int) $detailCommande['idCommande'];
            $sousTotal = 0.0;
            foreach ($detailLignes as $l) {
                $sousTotal += (float) $l['prixUnitaireAchat'] * (int) $l['nbProduit'];
            }
        ?>
        <div class="account-card">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
                <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <h2 style="margin: 0;">Commande #<?= $idDet ?></h2>
                    <span class="status-badge <?= badgeStatutCommande($detailCommande['statutCommande']) ?>">
                        <?= htmlspecialchars($detailCommande['statutCommande'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <div class="order-actions">
                    <?php if ($detailCommande['statutCommande'] === 'En attente'): ?>
                        <form method="post" action="commandes.php?view=<?= $idDet ?>" onsubmit="return confirm('Annuler définitivement cette commande ?');">
                            <input type="hidden" name="action" value="cancel_order">
                            <input type="hidden" name="idCommande" value="<?= $idDet ?>">
                            <button type="submit" class="button button-danger button-sm">Annuler la commande</button>
                        </form>
                    <?php endif; ?>
                    <a href="commandes.php" class="button button-ghost button-sm">Fermer le détail</a>
                </div>
            </div>

            <div class="order-info-grid">
                <div class="order-info-box">
                    <h3>Date &amp; suivi</h3>
                    <div>Passée le <strong><?= date('d/m/Y à H:i', strtotime($detailCommande['dateCommande'])) ?></strong></div>
                    <div class="muted" style="font-size: 13px; margin-top: 6px;">
                        <?php if ($detailCommande['statutCommande'] === 'En attente'): ?>
                            En attente de validation du paiement. Vous pouvez encore l'annuler.
                        <?php elseif ($detailCommande['statutCommande'] === 'Payée'): ?>
                            Paiement confirmé : préparation de vos articles et certificats en cours.
                        <?php elseif ($detailCommande['statutCommande'] === 'Livrée'): ?>
                            Commande livrée. Retrouvez vos terrains dans « Mes parcelles ».
                        <?php else: ?>
                            Cette commande a été annulée.
                        <?php endif; ?>
                    </div>
                </div>

                <div class="order-info-box">
                    <h3>Adresse de livraison</h3>
                    <div><?= nl2br(htmlspecialchars($detailCommande['adresseLivraison'], ENT_QUOTES, 'UTF-8')) ?></div>
                </div>
            </div>

            <h3 style="color: #fff; font-size: 16px; margin-bottom: 10px;">
                Articles commandés (<?= count($detailLignes) ?>)
            </h3>

            <?php if (empty($detailLignes)): ?>
                <p class="muted">Aucun article enregistré sur cette commande.</p>
            <?php else: ?>
                <div class="account-table-wrap">
                    <table class="account-table">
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
                                        <div class="order-product-cell">
                                            <?php if (!empty($ligne['urlImage'])): ?>
                                                <img
                                                    src="<?= htmlspecialchars($ligne['urlImage'], ENT_QUOTES, 'UTF-8') ?>"
                                                    alt="<?= htmlspecialchars($ligne['nomProduit'], ENT_QUOTES, 'UTF-8') ?>"
                                                    class="order-product-thumb"
                                                >
                                            <?php endif; ?>
                                            <div>
                                                <a href="produit.php?id=<?= (int) $ligne['idProduit'] ?>" style="color: #fff; font-weight: 600;">
                                                    <?= htmlspecialchars($ligne['nomProduit'], ENT_QUOTES, 'UTF-8') ?>
                                                </a>
                                                <?php if ((int) $ligne['estPack'] === 1): ?>
                                                    <div style="margin-top: 3px;">
                                                        <span class="status-badge status-purple">Pack</span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= number_format((float) $ligne['prixUnitaireAchat'], 2, ',', ' ') ?> €</td>
                                    <td>×<?= (int) $ligne['nbProduit'] ?></td>
                                    <td><strong style="color: #fff;"><?= number_format($ligneTotal, 2, ',', ' ') ?> €</strong></td>
                                    <td>
                                        <?php if (!empty($ligne['numeroUnique']) && $detailCommande['statutCommande'] !== 'Annulée'): ?>
                                            <button
                                                type="button"
                                                class="button button-ghost button-sm"
                                                title="Téléchargement bientôt disponible"
                                                disabled
                                            >
                                                Certificat <?= htmlspecialchars($ligne['numeroUnique'], ENT_QUOTES, 'UTF-8') ?>
                                            </button>
                                        <?php else: ?>
                                            <span class="muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="order-totals-bar">
                <div>Sous-total : <strong><?= number_format($sousTotal, 2, ',', ' ') ?> €</strong></div>
                <div>Livraison : <strong><?= number_format((float) $detailCommande['fraisLivraison'], 2, ',', ' ') ?> €</strong></div>
                <div style="font-size: 16px;">Total : <strong><?= number_format((float) $detailCommande['totalCommande'], 2, ',', ' ') ?> €</strong></div>
            </div>

            <h3 style="color: #fff; font-size: 16px; margin-bottom: 10px;">
                Paiement<?= count($detailPaiements) > 1 ? 's' : '' ?> associé<?= count($detailPaiements) > 1 ? 's' : '' ?>
            </h3>

            <?php if (empty($detailPaiements)): ?>
                <p class="muted" style="margin-bottom: 0;">Aucun paiement enregistré pour cette commande.</p>
            <?php else: ?>
                <div class="account-table-wrap">
                    <table class="account-table">
                        <thead>
                            <tr>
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
                                    <td><?= date('d/m/Y H:i', strtotime($pay['datePaiement'])) ?></td>
                                    <td><?= htmlspecialchars($pay['typePaiement'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <?= !empty($pay['refTransaction']) ? htmlspecialchars($pay['refTransaction'], ENT_QUOTES, 'UTF-8') : '<span class="muted">—</span>' ?>
                                    </td>
                                    <td><strong style="color: #fff;"><?= number_format((float) $pay['montant'], 2, ',', ' ') ?> €</strong></td>
                                    <td>
                                        <span class="status-badge <?= badgeStatutPaiement($pay['statutPaiement']) ?>">
                                            <?= htmlspecialchars($pay['statutPaiement'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="account-card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
            <h2 style="margin: 0;">Historique (<?= count($commandes) ?>)</h2>
        </div>

        <div class="account-filters" aria-label="Filtrer par statut">
            <a href="commandes.php" class="<?= $filterStatut === '' ? 'is-active' : '' ?>">Toutes</a>
            <?php foreach ($statutsCommande as $st): ?>
                <a
                    href="commandes.php?statut=<?= urlencode($st) ?>"
                    class="<?= $filterStatut === $st ? 'is-active' : '' ?>"
                >
                    <?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($commandes)): ?>
            <div class="account-empty">
                <p>
                    <?= $filterStatut === ''
                        ? 'Vous n\'avez encore passé aucune commande.'
                        : 'Aucune commande avec le statut « ' . htmlspecialchars($filterStatut, ENT_QUOTES, 'UTF-8') . ' ».' ?>
                </p>
                <a href="categories.php" class="button">Découvrir le catalogue</a>
            </div>
        <?php else: ?>
            <div class="account-table-wrap">
                <table class="account-table">
                    <thead>
                        <tr>
                            <th>Commande</th>
                            <th>Date</th>
                            <th>Articles</th>
                            <th>Total</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($commandes as $cmd): ?>
                            <?php
                                $idCmd = (int) $cmd['idCommande'];
                                $nbArt = (int) $cmd['nbArticles'];
                            ?>
                            <tr>
                                <td><strong style="color: #fff;">#<?= $idCmd ?></strong></td>
                                <td><?= date('d/m/Y à H:i', strtotime($cmd['dateCommande'])) ?></td>
                                <td><?= $nbArt ?> article<?= $nbArt > 1 ? 's' : '' ?></td>
                                <td><strong style="color: #fff;"><?= number_format((float) $cmd['totalCommande'], 2, ',', ' ') ?> €</strong></td>
                                <td>
                                    <span class="status-badge <?= badgeStatutCommande($cmd['statutCommande']) ?>">
                                        <?= htmlspecialchars($cmd['statutCommande'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="order-actions">
                                        <a href="commandes.php?view=<?= $idCmd ?>" class="button button-ghost button-sm">
                                            Détails
                                        </a>
                                        <?php if ($cmd['statutCommande'] === 'En attente'): ?>
                                            <form method="post" onsubmit="return confirm('Annuler définitivement cette commande ?');">
                                                <input type="hidden" name="action" value="cancel_order">
                                                <input type="hidden" name="idCommande" value="<?= $idCmd ?>">
                                                <button type="submit" class="button button-danger button-sm">Annuler</button>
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
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>