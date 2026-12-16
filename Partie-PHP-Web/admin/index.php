<?php
require_once __DIR__ . '/auth_admin.php';

$adminTitle = 'Tableau de bord';
$adminActive = 'dashboard';

// Statistiques principales (KPI)
$nbProduits = (int) $conn->query("SELECT COUNT(*) FROM Produits")->fetchColumn();
$nbIndispos = (int) $conn->query("SELECT COUNT(*) FROM Produits WHERE stock = 0 OR estDispo = 0")->fetchColumn();
$nbCmdAttente = (int) $conn->query("SELECT COUNT(*) FROM Commandes WHERE statutCommande = 'En attente'")->fetchColumn();
$nbClients = (int) $conn->query("SELECT COUNT(*) FROM Utilisateurs WHERE role = 'CLIENT'")->fetchColumn();

// 5 dernières commandes pour un aperçu rapide
$dernieresCommandes = $conn->query("SELECT c.idCommande, c.dateCommande, c.statutCommande, c.totalCommande,u.prenom, u.nom FROM Commandes c,Utilisateurs u
                                    WHERE c.idUtilisateur = u.idUtilisateur
                                    ORDER BY c.dateCommande DESC
                                    LIMIT 5")->fetchAll();

require_once __DIR__ . '/includes/admin_header.php';
?>

<section class="kpi-grid">
    <div class="kpi-card">
        <span>Produits au catalogue</span>
        <strong><?= $nbProduits ?></strong>
    </div>
    <div class="kpi-card">
        <span>Rupture / Indisponibles</span>
        <strong><?= $nbIndispos ?></strong>
    </div>
    <div class="kpi-card">
        <span>Commandes en attente</span>
        <strong><?= $nbCmdAttente ?></strong>
    </div>
    <div class="kpi-card">
        <span>Clients inscrits</span>
        <strong><?= $nbClients ?></strong>
    </div>
</section>

<section class="admin-card" style="margin-top: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
        <h2 style="margin: 0;">Dernières commandes</h2>
        <a href="commandes.php" class="btn btn-secondary">Tout voir</a>
    </div>

    <?php if (empty($dernieresCommandes)): ?>
        <p style="color: #a1a1aa; margin: 0;">Aucune commande enregistrée pour le moment.</p>
    <?php else: ?>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Client</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dernieresCommandes as $cmd): ?>
                    <?php
                        $badgeClass = match ($cmd['statutCommande']) {
                            'Payée', 'Livrée' => 'badge-green',
                            'Annulée' => 'badge-red',
                            default => 'badge-orange',
                        };
                    ?>
                    <tr>
                        <td>#<?= (int) $cmd['idCommande'] ?></td>
                        <td><?= htmlspecialchars($cmd['prenom'] . ' ' . $cmd['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($cmd['dateCommande'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format((float) $cmd['totalCommande'], 2, ',', ' ') ?> €</td>
                        <td>
                            <span class="badge <?= $badgeClass ?>">
                                <?= htmlspecialchars($cmd['statutCommande'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>