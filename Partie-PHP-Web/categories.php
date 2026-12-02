<?php
$pageTitle = 'Nos univers';
$activePage = 'produits';
require __DIR__ . '/includes/header.php';
?>
<section class="category-page section-wrap">
    <div class="breadcrumbs"><a href="index.php">Accueil</a><span>/</span><span>Nos univers</span></div>
    <div class="category-title"><div><span class="eyebrow">La boutique</span><h1>Explorez nos univers</h1></div><p>Préparez votre prochaine aventure parmi notre sélection d’équipements et de destinations.</p></div>
    <div class="mega-categories">
        <div class="mega-column"><h2>Astronautes</h2><a href="produit.php">Combinaisons d’entraînement</a><a href="produit.php">Combinaisons de vol</a><a href="produit.php">Combinaisons enfant</a><a href="produit.php">Casques de vol</a></div>
        <div class="mega-column"><h2>Exploration</h2><a href="produit.php">Casques et visières</a><a href="produit.php">Casques de sortie extravéhiculaire</a><a href="produit.php">Visières dorées</a><a href="produit.php">Gants & bottes</a></div>
        <div class="mega-column"><h2>Mobilier</h2><a href="produit.php">Mobilier de bord</a><a href="produit.php">Éclairage spatial</a><a href="produit.php">Rangement de mission</a><a href="produit.php">Accessoires</a></div>
        <div class="mega-column"><h2>Parcelles</h2><a href="produit.php">Parcelles Lune</a><a href="produit.php">Parcelles Mars</a><a href="produit.php">Pack Explorateur</a><a href="produit.php">Pack Mission Lune</a></div>
    </div>
    <div class="collection-heading"><div><span class="eyebrow">Notre sélection</span><h2>Les essentiels du voyage</h2></div><span class="muted">06 produits</span></div>
    <div class="product-grid">
        <a class="product-card" href="produit.php"><div class="product-art"><span class="product-badge">Nouveauté</span><img src="assets/images/casque.jpg" alt="Casque d’astronaute Horizon"></div><span class="product-category">Exploration · Équipement</span><h3>Casque Horizon</h3><span class="product-price">249,00 €</span></a>
        <a class="product-card" href="produit.php"><div class="product-art"><img src="assets/images/combinaison.jpg" alt="Combinaison d’astronaute Nova"></div><span class="product-category">Astronautes · Combinaison</span><h3>Combinaison Nova</h3><span class="product-price">890,00 €</span></a>
        <a class="product-card" href="produit.php"><div class="product-art"><span class="product-badge">Édition limitée</span><img src="assets/images/Mars.jpg" alt="Planète Mars"></div><span class="product-category">Parcelles · Mars</span><h3>Parcelle Sur Mars</h3><span class="product-price">À partir de 1 200 €</span></a>
        <a class="product-card" href="produit.php"><div class="product-art image-placeholder" role="img" aria-label="Emplacement pour l’image du Pack Explorateur">Image du produit</div><span class="product-category">Exploration · Accessoires</span><h3>Pack Explorateur</h3><span class="product-price">179,00 €</span></a>
        <a class="product-card" href="produit.php"><div class="product-art"><img src="assets/images/lune.webp" alt="La Lune"></div><span class="product-category">Parcelles · Lune</span><h3>Parcelle Sur la Lune</h3><span class="product-price">À partir de 990 €</span></a>
        <a class="product-card" href="produit.php"><div class="product-art"><img src="assets/images/gants.webp" alt="Gants d’astronaute"></div><span class="product-category">Astronautes · Accessoires</span><h3>Gants de mission</h3><span class="product-price">89,00 €</span></a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
