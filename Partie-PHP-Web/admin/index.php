<?php
require_once __DIR__ . '/auth_admin.php';

$adminTitle = 'Tableau de bord';
$adminActive = 'dashboard';

/**
 * Retourne la classe CSS de badge correspondant à un statut de commande.
 */
function badgeStatutCommande(string $statut): string
{
    return match ($statut) {
        'Payée'   => 'badge-purple',
        'Livrée'  => 'badge-green',
        'Annulée' => 'badge-red',
        default   => 'badge-orange',
    };
}

// Statistiques principales (KPI)
$caValide = (float) $conn->query("SELECT COALESCE(SUM(totalCommande), 0)
                                  FROM Commandes
                                  WHERE statutCommande IN ('Payée', 'Livrée')")->fetchColumn();

$nbCmdAttente = (int) $conn->query("SELECT COUNT(*)
                                    FROM Commandes
                                    WHERE statutCommande = 'En attente'")->fetchColumn();

$nbAvisAttente = (int) $conn->query("SELECT COUNT(*)
                                     FROM Avis
                                     WHERE statutModeration = 'En attente'")->fetchColumn();

$nbPromosActives = (int) $conn->query("SELECT COUNT(*)
                                       FROM Promotions
                                       WHERE dateDebut <= CURDATE()
                                       AND dateFin >= CURDATE()")->fetchColumn();

$nbProduits = (int) $conn->query("SELECT COUNT(*) FROM Produits")->fetchColumn();

$nbIndispos = (int) $conn->query("SELECT COUNT(*)
                                  FROM Produits
                                  WHERE stock = 0 OR estDispo = 0")->fetchColumn();

$nbClients = (int) $conn->query("SELECT COUNT(*)
                                 FROM Utilisateurs
                                 WHERE role = 'CLIENT'")->fetchColumn();

// 5 dernières commandes pour un aperçu rapide
$dernieresCommandes = $conn->query("SELECT c.idCommande, c.dateCommande, c.statutCommande, c.totalCommande,
                                           u.prenom, u.nom
                                    FROM Commandes c, Utilisateurs u
                                    WHERE c.idUtilisateur = u.idUtilisateur
                                    ORDER BY c.dateCommande DESC, c.idCommande DESC
                                    LIMIT 5")->fetchAll();

// Produits en rupture, indisponibles ou stock faible (<= 3)
$produitsAlerte = $conn->query("SELECT idProduit, nomProduit, stock, estDispo
                                FROM Produits
                                WHERE stock <= 3 OR estDispo = 0
                                ORDER BY stock ASC, nomProduit ASC
                                LIMIT 5")->fetchAll();

// 5 derniers avis en attente de modération
$avisAttente = $conn->query("SELECT a.idAvis, a.note, a.commentaire, a.dateAvis,
                                    u.prenom, u.nom, p.nomProduit
                             FROM Avis a, Utilisateurs u, Produits p
                             WHERE a.idUtilisateur = u.idUtilisateur
                             AND a.idProduit = p.idProduit
                             AND a.statutModeration = 'En attente'
                             ORDER BY a.dateAvis DESC, a.idAvis DESC
                             LIMIT 5")->fetchAll();

require_once __DIR__ . '/includes/admin_header.php';
?>

<section class="kpi-grid">
    <div class="kpi-card">
        <span>Chiffre d'affaires validé</span>
        <strong><?= number_format($caValide, 2, ',', ' ') ?> €</strong>
    </div>
    <a href="commandes.php?statut=<?= urlencode('En attente') ?>" class="kpi-card" style="text-decoration: none; color: inherit;">
        <span>Commandes en attente</span>
        <strong><?= $nbCmdAttente ?></strong>
    </a>
    <a href="avis.php?statut=<?= urlencode('En attente') ?>" class="kpi-card" style="text-decoration: none; color: inherit;">
        <span>Avis à modérer</span>
        <strong><?= $nbAvisAttente ?></strong>
    </a>
    <a href="promotions.php?statut=active" class="kpi-card" style="text-decoration: none; color: inherit;">
        <span>Promotions actives</span>
        <strong><?= $nbPromosActives ?></strong>
    </a>
    <a href="produits.php" class="kpi-card" style="text-decoration: none; color: inherit;">
        <span>Produits au catalogue</span>
        <strong><?= $nbProduits ?></strong>
    </a>
    <a href="produits.php" class="kpi-card" style="text-decoration: none; color: inherit;">
        <span>Rupture / Indisponibles</span>
        <strong><?= $nbIndispos ?></strong>
    </a>
    <a href="utilisateurs.php?role=CLIENT" class="kpi-card" style="text-decoration: none; color: inherit;">
        <span>Clients inscrits</span>
        <strong><?= $nbClients ?></strong>
    </a>
</section>

<section class="admin-card" style="margin-top: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
        <h2 style="margin: 0;">Dernières commandes</h2>
        <a href="commandes.php" class="btn btn-secondary">Tout voir</a>
    </div>

    <?php if (empty($dernieresCommandes)): ?>
        <p style="color: #a1a1aa; margin: 0;">Aucune commande enregistrée pour le moment.</p>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dernieresCommandes as $cmd): ?>
                        <?php $idCmd = (int) $cmd['idCommande']; ?>
                        <tr>
                            <td><strong>#<?= $idCmd ?></strong></td>
                            <td><?= htmlspecialchars($cmd['prenom'] . ' ' . $cmd['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= date('d/m/Y à H:i', strtotime($cmd['dateCommande'])) ?></td>
                            <td><strong><?= number_format((float) $cmd['totalCommande'], 2, ',', ' ') ?> €</strong></td>
                            <td>
                                <span class="badge <?= badgeStatutCommande($cmd['statutCommande']) ?>">
                                    <?= htmlspecialchars($cmd['statutCommande'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td>
                                <a href="commandes.php?view=<?= $idCmd ?>" class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.82rem;">
                                    Détails
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="form-grid" style="margin-top: 24px; align-items: start;">
    <section class="admin-card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
            <h2 style="margin: 0;">Alertes stocks faibles</h2>
            <a href="produits.php" class="btn btn-secondary">Gérer les stocks</a>
        </div>

        <?php if (empty($produitsAlerte)): ?>
            <p style="color: #a1a1aa; margin: 0;">Tous les produits ont un stock suffisant.</p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Stock</th>
                            <th>État</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produitsAlerte as $prod): ?>
                            <?php
                                $stock = (int) $prod['stock'];
                                $dispo = (int) $prod['estDispo'] === 1;
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($prod['nomProduit'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td><?= $stock ?></td>
                                <td>
                                    <?php if ($stock === 0 || !$dispo): ?>
                                        <span class="badge badge-red">Indisponible</span>
                                    <?php else: ?>
                                        <span class="badge badge-orange">Stock faible</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
            <h2 style="margin: 0;">Avis en attente</h2>
            <a href="avis.php?statut=<?= urlencode('En attente') ?>" class="btn btn-secondary">Modérer</a>
        </div>

        <?php if (empty($avisAttente)): ?>
            <p style="color: #a1a1aa; margin: 0;">Aucun avis en attente de modération.</p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Produit &amp; Client</th>
                            <th>Note</th>
                            <th>Commentaire</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($avisAttente as $avis): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($avis['nomProduit'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <div style="font-size: 0.8rem; color: #a1a1aa; margin-top: 2px;">
                                        <?= htmlspecialchars($avis['prenom'] . ' ' . $avis['nom'], ENT_QUOTES, 'UTF-8') ?>
                                        • <?= date('d/m/Y', strtotime($avis['dateAvis'])) ?>
                                    </div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <strong><?= (int) $avis['note'] ?> / 5</strong>
                                </td>
                                <td style="max-width: 240px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    <?= htmlspecialchars($avis['commentaire'], ENT_QUOTES, 'UTF-8') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>