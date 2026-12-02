<?php
$pageTitle = 'Avis clients';
$activePage = 'produits';
require __DIR__ . '/includes/header.php';
?>
<section class="reviews-page section-wrap">
    <div class="breadcrumbs"><a href="index.php">Accueil</a><span>/</span><a href="produit.php">Casque Horizon</a><span>/</span><span>Avis clients</span></div>
    <div class="reviews-heading"><div><span class="eyebrow">Vos retours</span><h1>Avis clients</h1><p>Les explorateurs racontent leur expérience.</p></div><div class="review-score"><strong>4<span>/5</span></strong><div class="stars">★★★★<span>★</span></div><span>10 avis</span></div></div>
    <div class="review-list">
        <article class="review-item"><div class="review-author"><span class="avatar">L</span><div><strong>Luca</strong><span>Explorateur vérifié</span></div><div class="stars">★★★★★</div></div><div class="review-content"><div class="review-title"><h2>Incroyable !</h2><time>Vendredi 23 octobre 2026</time></div><p>Très bonne surprise ! Le produit répond parfaitement à mes attentes et semble solide. Je rachèterai sans problème.</p></div></article>
        <article class="review-item"><div class="review-author"><span class="avatar avatar-purple">W</span><div><strong>Wail</strong><span>Explorateur vérifié</span></div><div class="stars">★★★★<span>★</span></div></div><div class="review-content"><div class="review-title"><h2>Pas mal</h2><time>Samedi 24 octobre 2026</time></div><p>Bon produit, facile à utiliser et livraison rapide. Je recommande sans hésiter.</p></div></article>
        <div class="company-reply"><strong>Réponse The Star Land Company</strong><p>Bonjour,<br>Nous vous remercions sincèrement pour votre retour positif ! Nous sommes ravis que notre produit vous donne satisfaction. Votre confiance et votre satisfaction sont notre priorité. Au plaisir de vous revoir très bientôt !<br>L’équipe du service client</p></div>
    </div>
    <div class="review-pagination"><a href="#reviews">1</a><a href="#reviews">2</a><a href="#reviews">3</a></div>
    <form class="review-form" action="avis.php" method="post">
        <h2>Écrire un avis</h2>
        <label for="review-name">Votre nom</label>
        <input id="review-name" name="nom" type="text" autocomplete="name" required>
        <label for="review-rating">Votre note</label>
        <select id="review-rating" name="note" required>
            <option value="">Choisir une note</option>
            <option value="5">5 étoiles</option>
            <option value="4">4 étoiles</option>
            <option value="3">3 étoiles</option>
            <option value="2">2 étoiles</option>
            <option value="1">1 étoile</option>
        </select>
        <label for="review-title">Titre de votre avis</label>
        <input id="review-title" name="titre" type="text" required>
        <label for="review-message">Votre commentaire</label>
        <textarea id="review-message" name="commentaire" rows="5" required></textarea>
        <button class="static-cta" type="submit">Envoyer mon avis</button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
