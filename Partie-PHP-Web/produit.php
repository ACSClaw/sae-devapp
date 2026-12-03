<?php
$pageTitle = 'Casque Horizon';
$activePage = 'produits';
require __DIR__ . '/includes/header.php';
?>
<section class="product-detail section-wrap">
    <div class="breadcrumbs"><a href="index.php">Accueil</a><span>/</span><a href="categories.php">Exploration</a><span>/</span><span>Casque Horizon</span></div>
    <div class="product-layout">
        <div class="product-gallery">
            <div class="gallery-main"><img src="assets/images/casque.jpg" alt="Casque d’astronaute Horizon"><span class="gallery-index">01</span></div>
            <div class="purchase-row">
                <label class="visually-hidden" for="product-size">Taille</label>
                <select id="product-size" name="taille" class="size-chip">
                    <option value="S">S</option>
                    <option value="M">M</option>
                    <option value="L">L</option>
                </select>
                <label class="visually-hidden" for="product-quantity">Quantité</label>
                <input id="product-quantity" class="fake-quantity" type="number" name="quantite" min="1" value="1">
            </div>
        </div>
        <div class="product-info">
            <span class="eyebrow">Exploration · Équipement</span><h1>Casque Horizon</h1>
            <div class="rating-line"><span class="stars">★★★★★</span><a href="avis.php">4/5 · 10 avis</a></div>
            <p class="detail-price">249,00 € <span>TTC</span></p>
            <p class="product-lead">Un champ de vision dégagé. Une protection fiable. Le compagnon idéal pour vos sorties hors station.</p>
            <div class="detail-description"><h2>Infos produit</h2><p>Conçu pour accompagner chaque exploration, le casque Horizon associe confort, visibilité et résistance dans un design pensé pour les environnements extrêmes.</p><ul><li>Visière panoramique à finition dorée</li><li>Coque légère et résistante</li><li>Doublure intérieure confortable</li><li>Compatible avec les équipements de la collection Nova</li></ul></div>
            <div class="static-cta">Ajouter au panier <span>↗</span></div>
            <p class="shipping-note">Livraison offerte dès 150 € d’achat</p>
        </div>
    </div>
    <section class="often-bought"><div class="section-heading"><div><span class="eyebrow">Complétez votre équipement</span><h2>Souvent acheté avec</h2></div><a class="text-link" href="categories.php">Tout voir <span>↗</span></a></div>
        <div class="related-grid"><a href="produit.php" class="related-card"><img class="related-art" src="assets/images/gants.webp" alt="Gants d’astronaute"><div><span>Accessoire</span><h3>Gants de mission</h3><b>89,00 €</b></div></a><a href="produit.php" class="related-card"><div class="related-art image-placeholder" role="img" aria-label="Emplacement pour l’image du Pack Explorateur">Image du produit</div><div><span>Exploration</span><h3>Pack Explorateur</h3><b>179,00 €</b></div></a></div>
    </section>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
