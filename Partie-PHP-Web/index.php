<?php
$pageTitle = 'Accueil';
$activePage = 'home';
use Faker\Factory;
require __DIR__ . '/includes/header.php';

require __DIR__ . '/vendor/autoload.php';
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

$articles = [];
for ($i = 0; $i < 6; $i++) {
    [$type, $categorie, $fond, $dessin] = $faker->randomElement($modeles);
    $nom = $type . ' ' . $faker->lastName();
    $prix = number_format($faker->randomFloat(2, 50, 1500), 2, ',', ' ') . ' €';
    $articles[] = [$nom, $categorie, $prix, $fond, $dessin];
}
?>
<section class="category-page section-wrap">
    <div class="collection-heading"><div><span class="eyebrow">Notre sélection</span><h2>Les essentiels du voyage</h2></div></div>
    <div class="product-grid">
        <?php foreach ($articles as [$nom, $categorie, $prix, $fond, $dessin]): ?>
            <a class="product-card" href="produit.php">
                <div class="product-art <?= $fond ?>"><span class="<?= $dessin ?>"><?= $dessin === 'glove-illustration' ? '✳' : '' ?></span></div>
                <span class="product-category"><?= htmlspecialchars($categorie) ?></span>
                <h3><?= htmlspecialchars($nom) ?></h3>
                <span class="product-price"><?= htmlspecialchars($prix) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
 