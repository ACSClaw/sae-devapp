<?php
require_once __DIR__ . '/includes/verif.php';

/**
 * Formate une surface (supprime les décimales si c'est un entier).
 */
function formaterSurface(float $surface): string
{
    if (fmod($surface, 1.0) == 0.0) {
        return number_format($surface, 0, ',', ' ') . ' m²';
    }
    return number_format($surface, 2, ',', ' ') . ' m²';
}

// Nombre total de commandes pour l'onglet de navigation
$stmtNbCmd = $conn->prepare('SELECT COUNT(*) FROM Commandes WHERE idUtilisateur = ?');
$stmtNbCmd->execute([$idUtilisateur]);
$nbCommandes = (int) $stmtNbCmd->fetchColumn();

// 1. Parcelles achetées individuellement (commandes Payée ou Livrée)
$stmtDirect = $conn->prepare("SELECT c.idCommande, c.dateCommande, c.statutCommande, lc.nbProduit, p.idProduit, p.nomProduit, p.surfaceProduit, sc.nomSousCategorie, cat.idCategorie, cat.nomCategorie, ip.urlImage, cert.numeroUnique, cert.urlPdf
                              FROM Commandes c
                              JOIN LigneCommande lc ON lc.idCommande = c.idCommande
                              JOIN Produits p ON p.idProduit = lc.idProduit
                              LEFT JOIN SousCategories sc ON sc.idSousCategorie = p.idSousCategorie
                              LEFT JOIN Categories cat ON cat.idCategorie = sc.idCategorie
                              LEFT JOIN ImagesProduits ip ON ip.idProduit = p.idProduit AND ip.estPrincipale = 1
                              LEFT JOIN Certificats cert ON cert.idCommande = c.idCommande AND cert.idProduit = p.idProduit
                              WHERE c.idUtilisateur = ?
                              AND c.statutCommande IN ('Payée', 'Livrée')
                              AND p.estPack = 0
                              AND p.surfaceProduit IS NOT NULL
                              AND p.surfaceProduit > 0");
$stmtDirect->execute([$idUtilisateur]);
$directRows = $stmtDirect->fetchAll();

// 2. Parcelles incluses dans un pack acheté (commandes Payée ou Livrée)
$stmtPack = $conn->prepare("SELECT c.idCommande, c.dateCommande, c.statutCommande,
                                   lc.nbProduit,
                                   pack.nomProduit AS nomPack,
                                   p.idProduit, p.nomProduit, p.surfaceProduit,
                                   sc.nomSousCategorie, cat.idCategorie, cat.nomCategorie,
                                   ip.urlImage,
                                   certP.numeroUnique AS certParcelleNum, certP.urlPdf AS certParcellePdf,
                                   certPack.numeroUnique AS certPackNum, certPack.urlPdf AS certPackPdf
                            FROM Commandes c
                            JOIN LigneCommande lc ON lc.idCommande = c.idCommande
                            JOIN Produits pack ON pack.idProduit = lc.idProduit AND pack.estPack = 1
                            JOIN CompositionPack cp ON cp.idPack = pack.idProduit
                            JOIN Produits p ON p.idProduit = cp.idProduit
                            LEFT JOIN SousCategories sc ON sc.idSousCategorie = p.idSousCategorie
                            LEFT JOIN Categories cat ON cat.idCategorie = sc.idCategorie
                            LEFT JOIN ImagesProduits ip ON ip.idProduit = p.idProduit AND ip.estPrincipale = 1
                            LEFT JOIN Certificats certP ON certP.idCommande = c.idCommande AND certP.idProduit = p.idProduit
                            LEFT JOIN Certificats certPack ON certPack.idCommande = c.idCommande AND certPack.idProduit = pack.idProduit
                            WHERE c.idUtilisateur = ?
                            AND c.statutCommande IN ('Payée', 'Livrée')
                            AND p.surfaceProduit IS NOT NULL
                            AND p.surfaceProduit > 0");
$stmtPack->execute([$idUtilisateur]);
$packRows = $stmtPack->fetchAll();

// Fusionne les deux sources dans une liste unifiée
$toutesParcelles = [];

foreach ($directRows as $row) {
    $toutesParcelles[] = [
        'idCommande'       => (int) $row['idCommande'],
        'dateCommande'     => $row['dateCommande'],
        'statutCommande'   => $row['statutCommande'],
        'quantite'         => (int) $row['nbProduit'],
        'idProduit'        => (int) $row['idProduit'],
        'nomProduit'       => $row['nomProduit'],
        'surfaceProduit'   => (float) $row['surfaceProduit'],
        'idCategorie'      => (int) ($row['idCategorie'] ?? 0),
        'nomCategorie'     => $row['nomCategorie'] ?? '',
        'nomSousCategorie' => $row['nomSousCategorie'] ?? '',
        'urlImage'         => $row['urlImage'] ?? '',
        'nomPack'          => null,
        'numeroUnique'     => $row['numeroUnique'] ?? '',
        'urlPdf'           => $row['urlPdf'] ?? '',
    ];
}

foreach ($packRows as $row) {
    $certNum = !empty($row['certParcelleNum']) ? $row['certParcelleNum'] : ($row['certPackNum'] ?? '');
    $certPdf = !empty($row['certParcelleNum']) ? ($row['certParcellePdf'] ?? '') : ($row['certPackPdf'] ?? '');

    $toutesParcelles[] = [
        'idCommande'       => (int) $row['idCommande'],
        'dateCommande'     => $row['dateCommande'],
        'statutCommande'   => $row['statutCommande'],
        'quantite'         => (int) $row['nbProduit'],
        'idProduit'        => (int) $row['idProduit'],
        'nomProduit'       => $row['nomProduit'],
        'surfaceProduit'   => (float) $row['surfaceProduit'],
        'idCategorie'      => (int) ($row['idCategorie'] ?? 0),
        'nomCategorie'     => $row['nomCategorie'] ?? '',
        'nomSousCategorie' => $row['nomSousCategorie'] ?? '',
        'urlImage'         => $row['urlImage'] ?? '',
        'nomPack'          => $row['nomPack'],
        'numeroUnique'     => $certNum,
        'urlPdf'           => $certPdf,
    ];
}

// Trie du plus récent au plus ancien
usort($toutesParcelles, function (array $a, array $b): int {
    $cmpDate = strcmp($b['dateCommande'], $a['dateCommande']);
    if ($cmpDate !== 0) {
        return $cmpDate;
    }
    return $b['idCommande'] <=> $a['idCommande'];
});

// Statistiques globales + catégories présentes pour les filtres
$totalParcelles = 0;
$surfaceTotale = 0.0;
$certificatsUniques = [];
$categoriesDisponibles = [];

foreach ($toutesParcelles as $parcelle) {
    $totalParcelles += $parcelle['quantite'];
    $surfaceTotale += $parcelle['surfaceProduit'] * $parcelle['quantite'];

    if ($parcelle['numeroUnique'] !== '') {
        $certificatsUniques[$parcelle['numeroUnique']] = true;
    }

    if ($parcelle['idCategorie'] > 0 && $parcelle['nomCategorie'] !== '') {
        $categoriesDisponibles[$parcelle['idCategorie']] = $parcelle['nomCategorie'];
    }
}
asort($categoriesDisponibles);

$nbCertificats = count($certificatsUniques);

// Filtre GET optionnel par catégorie
$filterCat = (int) ($_GET['cat'] ?? 0);
if ($filterCat > 0 && !isset($categoriesDisponibles[$filterCat])) {
    $filterCat = 0;
}

$parcellesAffichees = [];
foreach ($toutesParcelles as $parcelle) {
    if ($filterCat === 0 || $parcelle['idCategorie'] === $filterCat) {
        $parcellesAffichees[] = $parcelle;
    }
}

$pageTitle = 'Mes parcelles';
$activePage = 'parcelles-compte';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section-wrap account-page">
    <nav class="breadcrumbs" aria-label="Fil d'Ariane">
        <a href="index.php">Accueil</a>
        <span>/</span>
        <a href="compte.php">Mon compte</a>
        <span>/</span>
        <span>Mes parcelles</span>
    </nav>

    <div class="account-header">
        <div>
            <span class="eyebrow">Espace explorateur</span>
            <h1>Mes parcelles</h1>
        </div>
        <a href="categories.php" class="button button-ghost button-sm">Explorer d'autres territoires</a>
    </div>

    <nav class="account-tabs" aria-label="Navigation du compte">
        <a href="compte.php">Paramètres du compte</a>
        <a href="commandes.php">Mes commandes (<?= $nbCommandes ?>)</a>
        <a href="mes-parcelles.php" class="is-active">Mes parcelles (<?= $totalParcelles ?>)</a>
    </nav>

    <div class="account-stats">
        <div class="account-stat-card">
            <span>Parcelles possédées</span>
            <strong><?= $totalParcelles ?></strong>
        </div>
        <div class="account-stat-card">
            <span>Surface cumulée</span>
            <strong><?= formaterSurface($surfaceTotale) ?></strong>
        </div>
        <div class="account-stat-card">
            <span>Certificats émis</span>
            <strong><?= $nbCertificats ?></strong>
        </div>
    </div>

    <?php if (count($categoriesDisponibles) > 1): ?>
        <div class="account-filters" aria-label="Filtrer par territoire">
            <a href="mes-parcelles.php" class="<?= $filterCat === 0 ? 'is-active' : '' ?>">Toutes</a>
            <?php foreach ($categoriesDisponibles as $idCat => $nomCat): ?>
                <a
                    href="mes-parcelles.php?cat=<?= (int) $idCat ?>"
                    class="<?= $filterCat === (int) $idCat ? 'is-active' : '' ?>"
                >
                    <?= htmlspecialchars($nomCat, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($parcellesAffichees)): ?>
        <div class="account-empty">
            <p>
                Vous ne possédez encore aucune parcelle validée.
                Les terrains apparaissent ici dès que votre commande est confirmée (statut « Payée » ou « Livrée »).
            </p>
            <a href="categories.php" class="button">Découvrir nos parcelles</a>
        </div>
    <?php else: ?>
        <div class="parcels-grid">
            <?php foreach ($parcellesAffichees as $p): ?>
                <?php
                    $surfaceLigne = $p['surfaceProduit'] * $p['quantite'];
                    $badgeStatut = $p['statutCommande'] === 'Livrée' ? 'status-green' : 'status-purple';
                ?>
                <article class="parcel-card">
                    <div class="parcel-visual">
                        <?php if ($p['urlImage'] !== ''): ?>
                            <img
                                src="<?= htmlspecialchars($p['urlImage'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($p['nomProduit'], ENT_QUOTES, 'UTF-8') ?>"
                            >
                        <?php else: ?>
                            <span class="muted" style="font-size: 12px;">Visuel indisponible</span>
                        <?php endif; ?>

                        <div class="parcel-badges">
                            <span class="status-badge <?= $badgeStatut ?>">
                                <?= htmlspecialchars($p['statutCommande'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <?php if ($p['quantite'] > 1): ?>
                                <span class="parcel-qty-badge">×<?= $p['quantite'] ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="parcel-body">
                        <?php if ($p['nomCategorie'] !== '' || $p['nomSousCategorie'] !== ''): ?>
                            <div class="parcel-location">
                                <?= htmlspecialchars($p['nomCategorie'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($p['nomSousCategorie'] !== ''): ?>
                                    · <?= htmlspecialchars($p['nomSousCategorie'], ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <h2>
                            <a href="produit.php?id=<?= $p['idProduit'] ?>">
                                <?= htmlspecialchars($p['nomProduit'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </h2>

                        <?php if ($p['nomPack'] !== null): ?>
                            <div class="parcel-pack-note">
                                Incluse dans le pack : <strong><?= htmlspecialchars($p['nomPack'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        <?php endif; ?>

                        <div class="parcel-meta">
                            <div>
                                <span>Surface</span>
                                <strong>
                                    <?= formaterSurface($surfaceLigne) ?>
                                    <?php if ($p['quantite'] > 1): ?>
                                        <small class="muted" style="font-weight: 400;">
                                            (<?= formaterSurface($p['surfaceProduit']) ?>/lot)
                                        </small>
                                    <?php endif; ?>
                                </strong>
                            </div>
                            <div>
                                <span>Acquise le</span>
                                <strong><?= date('d/m/Y', strtotime($p['dateCommande'])) ?></strong>
                            </div>
                            <div>
                                <span>Commande</span>
                                <strong>
                                    <a href="commandes.php?view=<?= $p['idCommande'] ?>" style="text-decoration: underline;">
                                        #<?= $p['idCommande'] ?>
                                    </a>
                                </strong>
                            </div>
                        </div>

                        <div class="parcel-footer">
                            <?php if ($p['numeroUnique'] !== ''): ?>
                                <button
                                    type="button"
                                    class="button button-ghost button-sm"
                                    title="Téléchargement bientôt disponible"
                                    disabled
                                >
                                    Certificat <?= htmlspecialchars($p['numeroUnique'], ENT_QUOTES, 'UTF-8') ?>
                                </button>
                            <?php else: ?>
                                <span class="muted" style="font-size: 12px;">Certificat en préparation</span>
                            <?php endif; ?>

                            <a href="produit.php?id=<?= $p['idProduit'] ?>" class="text-link">
                                Voir la fiche <span>→</span>
                            </a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>