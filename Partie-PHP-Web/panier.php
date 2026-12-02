<?php
$pageTitle = 'Mon panier';
$activePage = '';
require __DIR__ . '/includes/header.php';
?>
<section class="cart-page section-wrap">
    <div class="breadcrumbs"><a href="index.php">Accueil</a><span>/</span><span>Mon panier</span></div>
    <div class="checkout-steps"><span class="step-current">1</span><i></i><span>2</span><i></i><span>3</span></div>
    <h1>Mon panier <span>4 articles</span></h1>
    <div class="cart-layout">
        <div class="cart-items">
            <article class="cart-item"><img class="cart-product-art" src="assets/images/casque.jpg" alt="Casque d’astronaute Horizon"><div class="cart-product-info"><span>Exploration · Équipement</span><h2>Casque Horizon</h2><p>Taille : M</p><strong>249,00 €</strong></div><label class="visually-hidden" for="quantity-helmet">Quantité Casque Horizon</label><input id="quantity-helmet" class="fake-quantity" type="number" min="1" value="1"><span class="line-total">249,00 €</span></article>
            <article class="cart-item"><img class="cart-product-art" src="assets/images/combinaison.jpg" alt="Combinaison d’astronaute Nova"><div class="cart-product-info"><span>Astronautes · Combinaison</span><h2>Combinaison Nova</h2><p>Taille : S</p><strong>890,00 €</strong></div><label class="visually-hidden" for="quantity-suit">Quantité Combinaison Nova</label><input id="quantity-suit" class="fake-quantity" type="number" min="1" value="1"><span class="line-total">890,00 €</span></article>
            <article class="cart-item"><img class="cart-product-art" src="assets/images/gants.webp" alt="Gants d’astronaute de mission"><div class="cart-product-info"><span>Astronautes · Accessoires</span><h2>Gants de mission</h2><p>Taille : M</p><strong>89,00 €</strong></div><label class="visually-hidden" for="quantity-gloves">Quantité Gants de mission</label><input id="quantity-gloves" class="fake-quantity" type="number" min="1" value="1"><span class="line-total">89,00 €</span></article>
            <article class="cart-item"><div class="cart-product-art image-placeholder" role="img" aria-label="Emplacement pour l’image du Pack Explorateur">Image du produit</div><div class="cart-product-info"><span>Exploration · Accessoires</span><h2>Pack Explorateur</h2><p>Coloris : Nuit</p><strong>179,00 €</strong></div><label class="visually-hidden" for="quantity-pack">Quantité Pack Explorateur</label><input id="quantity-pack" class="fake-quantity" type="number" min="1" value="1"><span class="line-total">179,00 €</span></article>
        </div>
        <aside class="order-summary"><h2>Récapitulatif</h2><div><span>Produits</span><span>1 407,00 €</span></div><div><span>Livraison</span><span>Offerte</span></div><div class="summary-total"><strong>TOTAL</strong><strong>1 407,00 €</strong></div><div class="static-cta">Valider la commande <span>↗</span></div><p>Paiement sécurisé · Livraison offerte</p></aside>
    </div>
    <a class="text-link continue-shopping" href="categories.php">← Continuer mes achats</a>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
