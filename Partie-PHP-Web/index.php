<?php
use Faker\Factory;

require __DIR__ . '/vendor/autoload.php';
$pageTitle = 'Accueil';
$activePage = 'home';
require __DIR__ . '/includes/header.php';

$faker = Factory::create('fr_FR');
$faker->seed(2026); // mêmes notes à chaque rechargement

// [nom, catégorie, image, fond clair ?, prix, badge]
$catalogue = [
    ['Casque Horizon', 'Exploration · Équipement', 'casque.jpg', true, 249, 'Nouveauté'],
    ['Combinaison Nova', 'Astronautes · Combinaison', 'combinaison.jpg', true, 890, null],
    ['Parcelle sur Mars', 'Parcelles · Mars', 'Mars.jpg', false, 1200, 'Édition limitée'],
    ['Gants de mission', 'Astronautes · Accessoires', 'gants.webp', true, 89, '-20 %'],
    ['Parcelle sur la Lune', 'Parcelles · Lune', 'lune.webp', false, 990, null],
    ['Casque Apogée', 'Exploration · Équipement', 'casque.jpg', true, 329, '-20 %'],
];

foreach ($catalogue as [$nom, $categorie, $image, $clair, $prix, $badge]) {
    $articles[] = [
        'nom' => $nom,
        'categorie' => $categorie,
        'image' => $image,
        'clair' => $clair,
        'prix' => $prix,
        'promo' => $badge === '-20 %',
        'badge' => $badge,
        'note' => $faker->randomFloat(1, 3.8, 5),
        'avis' => $faker->numberBetween(3, 120),
    ];
}

function prix(float $p): string
{
    return number_format($p, 2, ',', ' ') . ' €';
}
?>
<!-- Bannière -->
<section class="home-hero">
    <div class="hero-copy">
        <span class="eyebrow">Nouvelle collection 2026</span>
        <h1>Partez à la conquête <em>des étoiles</em></h1>
        <p>Équipements d’exploration, combinaisons et parcelles sur la Lune et sur Mars : tout pour votre prochaine mission.</p>
        <div class="hero-actions">
            <a class="button" href="categories.php">Découvrir la boutique</a>
            <a class="button button-ghost" href="categories.php?type=mars">Acheter une parcelle</a>
        </div>
    </div>
    <img class="hero-planet" src="assets/images/Mars.jpg" alt="">
</section>

<!-- Réassurance -->
<section class="reassurance">
    <div><b>Livraison offerte</b><span>dès 150 € d’achat</span></div>
    <div><b>Paiement sécurisé</b><span>CB, PayPal, virement</span></div>
    <div><b>Retours sous 30 jours</b><span>satisfait ou remboursé</span></div>
    <div><b>Service client</b><span>du lundi au samedi</span></div>
</section>

<!-- Univers -->
<section class="section-wrap home-section">
    <div class="section-heading"><div><span class="eyebrow">Parcourir</span><h2>Nos univers</h2></div><a class="text-link" href="categories.php">Tout voir <span>↗</span></a></div>
    <div class="universe-grid">
        <a class="universe-card is-light" href="categories.php"><img src="assets/images/combinaison.jpg" alt=""><div><span>Combinaisons, gants</span><h3>Astronautes</h3></div></a>
        <a class="universe-card is-light" href="categories.php"><img src="assets/images/casque.jpg" alt=""><div><span>Casques et équipement</span><h3>Exploration</h3></div></a>
        <a class="universe-card" href="categories.php?type=lune"><img src="assets/images/lune.webp" alt=""><div><span>Lune et Mars</span><h3>Parcelles</h3></div></a>
    </div>
</section>

<!-- Sélection de produits -->
<section class="section-wrap home-section">
    <div class="section-heading"><div><span class="eyebrow">Notre sélection</span><h2>Les essentiels du voyage</h2></div><a class="text-link" href="categories.php">Tout voir <span>↗</span></a></div>
    <div class="product-grid">
        <?php foreach ($articles as $a): ?>
            <a class="product-card" href="produit.php">
                <div class="product-art<?= $a['clair'] ? ' is-light' : '' ?>">
                    <?php if ($a['badge']): ?><span class="product-badge<?= $a['promo'] ? ' is-promo' : '' ?>"><?= $a['badge'] ?></span><?php endif; ?>
                    <img src="assets/images/<?= $a['image'] ?>" alt="<?= htmlspecialchars($a['nom']) ?>">
                </div>
                <span class="product-category"><?= $a['categorie'] ?></span>
                <h3><?= $a['nom'] ?></h3>
                <span class="card-rating"><span class="stars"><?= str_repeat('★', round($a['note'])) ?></span> <?= number_format($a['note'], 1, ',') ?> · <?= $a['avis'] ?> avis</span>
                <span class="product-price"><?= prix($a['promo'] ? $a['prix'] * 0.8 : $a['prix']) ?><?php if ($a['promo']): ?> <s class="old-price"><?= prix($a['prix']) ?></s><?php endif; ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Bandeau -->
<section class="section-wrap home-banner">
    <div>
        <span class="eyebrow">Édition limitée</span>
        <h2>Votre parcelle sur la Lune vous attend</h2>
        <p>Certificat de propriété officiel et coordonnées exactes de votre terrain, livrés sous 48 h.</p>
        <a class="button" href="categories.php?type=lune">Voir les parcelles</a>
    </div>
    <img src="assets/images/lune.webp" alt="">
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
