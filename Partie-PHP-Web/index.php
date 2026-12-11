<?php
/*
 * Page d'accueil du site.
 * @author ACSClaw
 *
 * Elle affiche une bannière, les univers de la boutique et une sélection de produits.
 * Les notes et le nombre d'avis sont générés avec FakerPHP : ce sont des données
 * de démonstration, pas des données lues dans la base.
 */
use Faker\Factory;

require __DIR__ . '/vendor/autoload.php'; // charge les dépendances Composer (dont FakerPHP)
$pageTitle = 'Accueil';
$activePage = 'home';
require __DIR__ . '/includes/header.php'; // header commun (session, navigation, panier)

$faker = Factory::create('fr_FR'); // générateur de fausses données en français
$faker->seed(2026); // fixe la graine : mêmes notes et avis à chaque rechargement

// Catalogue de démonstration : [nom, catégorie, image, fond clair ?, prix, badge].
$catalogue = [
    ['Casque Horizon', 'Exploration · Équipement', 'casque.jpg', true, 249, 'Nouveauté'],
    ['Combinaison Nova', 'Astronautes · Combinaison', 'combinaison.jpg', true, 890, null],
    ['Parcelle sur Mars', 'Parcelles · Mars', 'Mars.jpg', false, 1200, 'Édition limitée'],
    ['Gants de mission', 'Astronautes · Accessoires', 'gants.webp', true, 89, '-20 %'],
    ['Parcelle sur la Lune', 'Parcelles · Lune', 'lune.webp', false, 990, null],
    ['Casque Apogée', 'Exploration · Équipement', 'casque.jpg', true, 329, '-20 %'],
];

// Transforme chaque ligne du catalogue en tableau associatif utilisé par l'affichage.
foreach ($catalogue as [$nom, $categorie, $image, $clair, $prix, $badge]) {
    $articles[] = [
        'nom' => $nom,
        'categorie' => $categorie,
        'image' => $image,
        'clair' => $clair,
        'prix' => $prix,
        'promo' => $badge === '-20 %', // le badge "-20 %" déclenche le calcul du prix remisé
        'badge' => $badge,
        'note' => $faker->randomFloat(1, 3.8, 5), // note fictive entre 3,8 et 5
        'avis' => $faker->numberBetween(3, 120), // nombre d'avis fictif
    ];
}

/**
 * Formate un prix à la française : 1 234,50 €.
 *
 * @param float $p Prix à formater
 * @return string Prix suivi du symbole €
 * @author ACSClaw
 */
function prix(float $p): string
{
    // number_format(nombre, décimales, séparateur décimal, séparateur des milliers)
    return number_format($p, 2, ',', ' ') . ' €';
}
?>
<!-- Bannière : accroche commerciale + image de Mars. -->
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

<!-- Réassurance : livraison, paiement, retours et service client. -->
<section class="reassurance">
    <div><b>Livraison offerte</b><span>dès 150 € d’achat</span></div>
    <div><b>Paiement sécurisé</b><span>CB, PayPal, virement</span></div>
    <div><b>Retours sous 30 jours</b><span>satisfait ou remboursé</span></div>
    <div><b>Service client</b><span>du lundi au samedi</span></div>
</section>

<!-- Univers : trois cartes qui renvoient vers les catégories. -->
<section class="section-wrap home-section">
    <div class="section-heading"><div><span class="eyebrow">Parcourir</span><h2>Nos univers</h2></div><a class="text-link" href="categories.php">Tout voir <span>↗</span></a></div>
    <div class="universe-grid">
        <a class="universe-card is-light" href="categories.php"><img src="assets/images/combinaison.jpg" alt=""><div><span>Combinaisons, gants</span><h3>Astronautes</h3></div></a>
        <a class="universe-card is-light" href="categories.php"><img src="assets/images/casque.jpg" alt=""><div><span>Casques et équipement</span><h3>Exploration</h3></div></a>
        <a class="universe-card" href="categories.php?type=lune"><img src="assets/images/lune.webp" alt=""><div><span>Lune et Mars</span><h3>Parcelles</h3></div></a>
    </div>
</section>

<!-- Sélection de produits : boucle sur les articles du catalogue. -->
<section class="section-wrap home-section">
    <div class="section-heading"><div><span class="eyebrow">Notre sélection</span><h2>Les essentiels du voyage</h2></div><a class="text-link" href="categories.php">Tout voir <span>↗</span></a></div>
    <div class="product-grid">
        <?php foreach ($articles as $a): // une carte produit par article ?>
            <a class="product-card" href="produit.php">
                <div class="product-art<?= $a['clair'] ? ' is-light' : '' ?>">
                    <?php if ($a['badge']): ?><span class="product-badge<?= $a['promo'] ? ' is-promo' : '' ?>"><?= $a['badge'] ?></span><?php endif; ?>
                    <img src="assets/images/<?= $a['image'] ?>" alt="<?= htmlspecialchars($a['nom']) ?>">
                </div>
                <span class="product-category"><?= $a['categorie'] ?></span>
                <h3><?= $a['nom'] ?></h3>
                <!-- Note affichée en étoiles (arrondi) + note chiffrée + nombre d'avis. -->
                <span class="card-rating"><span class="stars"><?= str_repeat('★', round($a['note'])) ?></span> <?= number_format($a['note'], 1, ',') ?> · <?= $a['avis'] ?> avis</span>
                <!-- Si promo : prix réduit de 20 % et ancien prix barré. -->
                <span class="product-price"><?= prix($a['promo'] ? $a['prix'] * 0.8 : $a['prix']) ?><?php if ($a['promo']): ?> <s class="old-price"><?= prix($a['prix']) ?></s><?php endif; ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Bandeau : mise en avant des parcelles lunaires. -->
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
