<?php
require_once __DIR__ . '/connect.inc.php';

$productId = max(0, (int) ($_GET['id'] ?? 0));
$sqlProduct = 'SELECT p.*, sc.nomSousCategorie, c.idCategorie, c.nomCategorie,
                      ip.urlImage, pr.pourcentage, pr.dateDebut, pr.dateFin
               FROM Produits p
               JOIN SousCategories sc ON sc.idSousCategorie = p.idSousCategorie
               JOIN Categories c ON c.idCategorie = sc.idCategorie
               LEFT JOIN ImagesProduits ip ON ip.idProduit = p.idProduit AND ip.estPrincipale = 1
               LEFT JOIN Promotions pr ON pr.idPromo = p.idPromo';
if ($productId > 0) {
    $stmtProduct = $conn->prepare($sqlProduct . ' WHERE p.idProduit = ?');
    $stmtProduct->execute([$productId]);
} else {
    $stmtProduct = $conn->query($sqlProduct . ' WHERE p.estDispo = 1 ORDER BY p.idProduit LIMIT 1');
}
$product = $stmtProduct->fetch();

if (!$product) {
    http_response_code(404);
}

$pageTitle = $product['nomProduit'] ?? 'Produit introuvable';
$activePage = 'produits';
require __DIR__ . '/includes/header.php';
?>
<?php if (!$product): ?>
    <section class="product-detail section-wrap">
        <div class="breadcrumbs"><a href="index.php">Accueil</a><span>/</span><a href="categories.php">Nos univers</a><span>/</span><span>Produit introuvable</span></div>
        <h1>Produit introuvable</h1>
        <p class="product-lead">Ce produit n’existe pas ou n’est plus disponible.</p>
        <a class="text-link" href="categories.php">Retour aux produits <span>↗</span></a>
    </section>
<?php else: ?>
    <?php
    $productId = (int) $product['idProduit'];
    $stmtImages = $conn->prepare('SELECT urlImage FROM ImagesProduits WHERE idProduit = ? ORDER BY estPrincipale DESC, idImageProduit ASC');
    $stmtImages->execute([$productId]);
    $productImages = $stmtImages->fetchAll(PDO::FETCH_COLUMN);
    $price = (float) $product['prixProduit'];
    if ($product['pourcentage'] !== null && date('Y-m-d') >= $product['dateDebut'] && date('Y-m-d') <= $product['dateFin']) {
        $price *= 1 - (float) $product['pourcentage'] / 100;
    }
    $stmtReviews = $conn->prepare("SELECT COUNT(*) AS nbAvis, AVG(note) AS noteMoyenne FROM Avis WHERE idProduit = ? AND statutModeration = 'Validé'");
    $stmtReviews->execute([$productId]);
    $reviews = $stmtReviews->fetch();

    $stmtRelated = $conn->prepare('SELECT p.idProduit, p.nomProduit, p.prixProduit, ip.urlImage
                                   FROM Produits p
                                   LEFT JOIN ImagesProduits ip ON ip.idProduit = p.idProduit AND ip.estPrincipale = 1
                                   WHERE p.idSousCategorie = ? AND p.idProduit <> ?
                                   ORDER BY p.estDispo DESC, p.idProduit DESC
                                   LIMIT 2');
    $stmtRelated->execute([(int) $product['idSousCategorie'], $productId]);
    $relatedProducts = $stmtRelated->fetchAll();
    ?>
<section class="product-detail section-wrap">
    <div class="breadcrumbs"><a href="index.php">Accueil</a><span>/</span><a href="categories.php?cat=<?= (int) $product['idCategorie'] ?>"><?= htmlspecialchars($product['nomCategorie'], ENT_QUOTES, 'UTF-8') ?></a><span>/</span><span><?= htmlspecialchars($product['nomProduit'], ENT_QUOTES, 'UTF-8') ?></span></div>
    <form class="product-layout" method="post" action="panier.php">
        <div class="product-gallery">
            <div class="gallery-main<?= empty($productImages) ? ' image-placeholder' : '' ?>">
                <?php if (!empty($productImages)): ?>
                    <img id="gallery-image" src="<?= htmlspecialchars($productImages[0], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['nomProduit'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (count($productImages) > 1): ?>
                        <button class="gallery-arrow gallery-previous" type="button" data-gallery-step="-1" aria-label="Image précédente">‹</button>
                        <button class="gallery-arrow gallery-next" type="button" data-gallery-step="1" aria-label="Image suivante">›</button>
                    <?php endif; ?>
                <?php else: ?>
                    <span>Image du produit</span>
                <?php endif; ?>
                <?php if (count($productImages) > 1): ?>
                    <span class="gallery-index" id="gallery-index" aria-live="polite">01 / <?= str_pad((string) count($productImages), 2, '0', STR_PAD_LEFT) ?></span>
                <?php endif; ?>
            </div>
            <?php if (count($productImages) > 1): ?>
                <div class="gallery-thumbnails" aria-label="Aperçu des images du produit">
                    <?php foreach ($productImages as $imageIndex => $imagePath): ?>
                        <button class="gallery-thumbnail" type="button" data-gallery-index="<?= (int) $imageIndex ?>" aria-label="Afficher l’image <?= (int) $imageIndex + 1 ?>" aria-pressed="<?= $imageIndex === 0 ? 'true' : 'false' ?>">
                            <img src="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (count($productImages) > 1): ?>
                <script>
                    const galleryImages = <?= json_encode($productImages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
                    const galleryImage = document.getElementById('gallery-image');
                    const galleryIndex = document.getElementById('gallery-index');
                    const galleryThumbnails = document.querySelectorAll('.gallery-thumbnail');
                    let currentGalleryIndex = 0;

                    function showGalleryImage(index) {
                        currentGalleryIndex = (index + galleryImages.length) % galleryImages.length;
                        galleryImage.src = galleryImages[currentGalleryIndex];
                        galleryIndex.textContent = `${String(currentGalleryIndex + 1).padStart(2, '0')} / ${String(galleryImages.length).padStart(2, '0')}`;

                        galleryThumbnails.forEach((thumbnail, thumbnailIndex) => {
                            thumbnail.setAttribute('aria-pressed', String(thumbnailIndex === currentGalleryIndex));
                        });
                    }

                    document.querySelectorAll('.gallery-arrow').forEach((button) => {
                        button.addEventListener('click', () => {
                            showGalleryImage(currentGalleryIndex + Number(button.dataset.galleryStep));
                        });
                    });

                    galleryThumbnails.forEach((thumbnail) => {
                        thumbnail.addEventListener('click', () => {
                            showGalleryImage(Number(thumbnail.dataset.galleryIndex));
                        });
                    });
                </script>
            <?php endif; ?>
            <div class="purchase-row">
                <input type="hidden" name="action" value="ajouter">
                <input type="hidden" name="idProduit" value="<?= $productId ?>">
                <label class="visually-hidden" for="product-quantity">Quantité</label>
                <input id="product-quantity" class="fake-quantity" type="number" name="quantite" min="1" max="<?= max(1, (int) $product['stock']) ?>" value="1" <?= (!$product['estDispo'] || (int) $product['stock'] < 1) ? 'disabled' : '' ?>>
            </div>
        </div>
        <div class="product-info">
            <span class="eyebrow"><?= htmlspecialchars($product['nomCategorie'] . ' · ' . $product['nomSousCategorie'], ENT_QUOTES, 'UTF-8') ?></span><h1><?= htmlspecialchars($product['nomProduit'], ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="rating-line"><span class="stars"><?= $reviews['noteMoyenne'] ? str_repeat('★', (int) round((float) $reviews['noteMoyenne'])) . str_repeat('☆', 5 - (int) round((float) $reviews['noteMoyenne'])) : '☆☆☆☆☆' ?></span><a href="avis.php?id=<?= $productId ?>"><?= $reviews['noteMoyenne'] ? number_format((float) $reviews['noteMoyenne'], 1, ',', '') . '/5' : 'Aucun avis' ?> · <?= (int) $reviews['nbAvis'] ?> avis</a></div>
            <p class="detail-price"><?= number_format($price, 2, ',', ' ') ?> € <span>TTC</span></p>
            <p class="product-lead"><?= nl2br(htmlspecialchars($product['descriptionProduit'], ENT_QUOTES, 'UTF-8')) ?></p>
            <div class="detail-description"><h2>Infos produit</h2><p><?= nl2br(htmlspecialchars($product['descriptionProduit'], ENT_QUOTES, 'UTF-8')) ?></p>
                <?php if (!empty($product['nomMarque'])): ?><p>Marque : <?= htmlspecialchars($product['nomMarque'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <?php if ($product['surfaceProduit'] !== null): ?><p>Surface : <?= number_format((float) $product['surfaceProduit'], 2, ',', ' ') ?> ha</p><?php endif; ?>
                <p><?= (!$product['estDispo'] || (int) $product['stock'] < 1) ? 'Indisponible' : 'En stock : ' . (int) $product['stock'] ?></p>
            </div>
            <button type="submit" class="static-cta product-add-button" <?= (!$product['estDispo'] || (int) $product['stock'] < 1) ? 'disabled' : '' ?>>Ajouter au panier <span>↗</span></button>
            <p class="shipping-note">Livraison offerte dès 150 € d’achat</p>
        </div>
    </form>
    <section class="often-bought"><div class="section-heading"><div><span class="eyebrow">Complétez votre équipement</span><h2>Dans le même univers</h2></div><a class="text-link" href="categories.php?sub=<?= (int) $product['idSousCategorie'] ?>">Tout voir <span>↗</span></a></div>
        <?php if ($relatedProducts): ?>
            <div class="related-grid">
                <?php foreach ($relatedProducts as $related): ?>
                    <a href="produit.php?id=<?= (int) $related['idProduit'] ?>" class="related-card">
                        <?php if (!empty($related['urlImage'])): ?>
                            <img class="related-art" src="<?= htmlspecialchars($related['urlImage'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($related['nomProduit'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php else: ?>
                            <div class="related-art image-placeholder" role="img" aria-label="Image indisponible">Image du produit</div>
                        <?php endif; ?>
                        <div><span><?= htmlspecialchars($product['nomSousCategorie'], ENT_QUOTES, 'UTF-8') ?></span><h3><?= htmlspecialchars($related['nomProduit'], ENT_QUOTES, 'UTF-8') ?></h3><b><?= number_format((float) $related['prixProduit'], 2, ',', ' ') ?> €</b></div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
