<?php
use Faker\Factory;

require __DIR__ . '/vendor/autoload.php';
$pageTitle = 'Accueil';
$activePage = 'home';
require __DIR__ . '/includes/header.php';

$faker = Factory::create('fr_FR');
$faker->seed(2026); // mêmes produits à chaque rechargement

// [type, catégorie, classe du fond, classe du dessin]
$modeles = [
    ['Casque', 'Exploration · Équipement', 'art-helmet', 'helmet-illustration'],
    ['Combinaison', 'Astronautes · Combinaison', 'art-suit', 'suit-illustration'],
    ['Parcelle', 'Parcelles · Mars', 'art-mars', 'mini-planet'],
    ['Pack', 'Exploration · Accessoires', 'art-pack', 'pack-illustration'],
    ['Parcelle', 'Parcelles · Lune', 'art-moon', 'mini-moon'],
    ['Gants', 'Astronautes · Accessoires', 'art-gloves', 'glove-illustration'],
];

for ($i = 0; $i < 9; $i++) {
    [$type, $categorie, $fond, $dessin] = $faker->randomElement($modeles);
    $promo = $i % 3 === 1; // 1 produit sur 3 en promo
    $articles[] = [
        'nom' => $type . ' ' . $faker->lastName(),
        'categorie' => $categorie,
        'fond' => $fond,
        'dessin' => $dessin,
        'prix' => $faker->randomFloat(2, 50, 1500),
        'promo' => $promo,
        'badge' => $promo ? '-20 %' : $faker->randomElement([null, null, 'Nouveauté', 'Édition limitée']),
        'note' => $faker->randomFloat(1, 3.5, 5),
        'avis' => $faker->numberBetween(3, 120),
    ];
}
?>
<!-- Bannière -->
<section class="home-hero">
    <div class="hero-copy">
        <span class="eyebrow">Nouvelle collection</span>
        <h1>Partez à la conquête <em>des étoiles</em></h1>
        <p>Équipements d’exploration, combinaisons et parcelles sur la Lune et sur Mars : tout pour votre prochaine mission.</p>
        <a class="button button-light" href="categories.php">Découvrir la boutique <span>↗</span></a>
    </div>
    <div class="hero-art" aria-hidden="true">
        <span class="hero-star star-a">✦</span><span class="hero-star star-b">✦</span><span class="hero-star star-c">✦</span>
        <div class="hero-planet"><span></span></div>
        <span class="planet-ring"></span><span class="planet-ring ring-two"></span>
        <span class="hero-moon"></span>
        <div class="hero-caption"><span>LIVRAISON OFFERTE DÈS 150 €</span><span>PAIEMENT SÉCURISÉ</span></div>
    </div>
</section>

<!-- Réassurance -->
<section class="section-wrap reassurance">
    <div><b>Livraison offerte</b><span>dès 150 € d’achat</span></div>
    <div><b>Paiement sécurisé</b><span>CB, PayPal, virement</span></div>
    <div><b>Retours sous 30 jours</b><span>satisfait ou remboursé</span></div>
</section>

<!-- Univers -->
<section class="section-wrap featured-section">
    <div class="section-heading"><div><span class="eyebrow">Parcourir</span><h2>Nos univers</h2></div><a class="text-link" href="categories.php">Tout voir <span>↗</span></a></div>
    <div class="universe-grid">
        <a class="universe-card" href="categories.php"><span class="universe-number">01</span><div><span>Combinaisons, casques</span><h3>Astronautes</h3></div><b>→</b></a>
        <a class="universe-card universe-explore" href="categories.php"><span class="universe-number">02</span><div><span>Équipement et mobilier</span><h3>Exploration</h3></div><b>→</b></a>
        <a class="universe-card universe-land" href="categories.php"><span class="universe-number">03</span><div><span>Lune et Mars</span><h3>Parcelles</h3></div><b>→</b></a>
    </div>
</section>

<!-- Sélection de produits -->
<section class="section-wrap featured-section">
    <div class="section-heading"><div><span class="eyebrow">Notre sélection</span><h2>Les essentiels du voyage</h2></div><a class="text-link" href="categories.php">Tout voir <span>↗</span></a></div>
    <div class="product-grid">
        <?php foreach ($articles as $a): ?>
            <a class="product-card" href="produit.php">
                <div class="product-art <?= $a['fond'] ?>">
                    <?php if ($a['badge']): ?><span class="product-badge"><?= $a['badge'] ?></span><?php endif; ?>
                    <span class="<?= $a['dessin'] ?>"><?= $a['dessin'] === 'glove-illustration' ? '✳' : '' ?></span>
                </div>
                <span class="product-category"><?= $a['categorie'] ?></span>
                <h3><?= $a['nom'] ?></h3>
                <span class="card-rating"><span class="stars"><?= str_repeat('★', round($a['note'])) ?></span> <?= number_format($a['note'], 1, ',') ?> · <?= $a['avis'] ?> avis</span>
                <span class="product-price"><?= number_format($a['promo'] ? $a['prix'] * 0.8 : $a['prix'], 2, ',', ' ') ?> €<?php if ($a['promo']): ?> <s class="old-price"><?= number_format($a['prix'], 2, ',', ' ') ?> €</s><?php endif; ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Bandeau -->
<section class="home-banner">
    <div class="banner-orbit" aria-hidden="true"><span></span></div>
    <div>
        <span class="eyebrow">Édition limitée</span>
        <h2>Votre parcelle vous attend</h2>
        <a class="text-link" href="categories.php?type=lune">Voir les parcelles <span>↗</span></a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
 