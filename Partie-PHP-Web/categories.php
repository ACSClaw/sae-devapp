<?php
require_once __DIR__ . '/connect.inc.php';

$filterCategory = max(0, (int) ($_GET['cat'] ?? 0));
$filterSubcategory = max(0, (int) ($_GET['sub'] ?? 0));
$search = trim($_GET['q'] ?? '');

$categories = $conn->query('SELECT idCategorie, nomCategorie FROM Categories ORDER BY nomCategorie')->fetchAll();
$subcategories = $conn->query('SELECT idSousCategorie, nomSousCategorie, idCategorie FROM SousCategories ORDER BY nomSousCategorie')->fetchAll();
$subcategoriesByCategory = [];
foreach ($subcategories as $subcategory) {
    $subcategoriesByCategory[(int) $subcategory['idCategorie']][] = $subcategory;
}

$conditions = [];
$params = [];
if ($filterCategory > 0) {
    $conditions[] = 'c.idCategorie = ?';
    $params[] = $filterCategory;
}
if ($filterSubcategory > 0) {
    $conditions[] = 'sc.idSousCategorie = ?';
    $params[] = $filterSubcategory;
}
if ($search !== '') {
    $conditions[] = '(p.nomProduit LIKE ? OR p.descriptionProduit LIKE ? OR p.nomMarque LIKE ?)';
    $searchTerm = '%' . $search . '%';
    array_push($params, $searchTerm, $searchTerm, $searchTerm);
}

$sql = 'SELECT p.idProduit, p.nomProduit, p.prixProduit, p.estDispo, p.stock,
               sc.nomSousCategorie, c.idCategorie, c.nomCategorie,
               ip.urlImage, pr.pourcentage, pr.dateDebut, pr.dateFin
        FROM Produits p
        JOIN SousCategories sc ON sc.idSousCategorie = p.idSousCategorie
        JOIN Categories c ON c.idCategorie = sc.idCategorie
        LEFT JOIN ImagesProduits ip ON ip.idProduit = p.idProduit AND ip.estPrincipale = 1
        LEFT JOIN Promotions pr ON pr.idPromo = p.idPromo';
if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY p.idProduit DESC';
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$selectedCategory = null;
foreach ($categories as $category) {
    if ((int) $category['idCategorie'] === $filterCategory) {
        $selectedCategory = $category;
        break;
    }
}
$selectedSubcategory = null;
foreach ($subcategories as $subcategory) {
    if ((int) $subcategory['idSousCategorie'] === $filterSubcategory) {
        $selectedSubcategory = $subcategory;
        break;
    }
}
$pageTitle = $selectedSubcategory['nomSousCategorie'] ?? $selectedCategory['nomCategorie'] ?? 'Nos univers';
$activePage = 'produits';
require __DIR__ . '/includes/header.php';
?>
<section class="category-page section-wrap">
    <div class="breadcrumbs"><a href="index.php">Accueil</a><span>/</span><a href="categories.php">Nos univers</a><?php if ($selectedCategory): ?><span>/</span><span><?= htmlspecialchars($selectedSubcategory['nomSousCategorie'] ?? $selectedCategory['nomCategorie'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?></div>
    <div class="category-title"><div><span class="eyebrow">La boutique</span><h1><?= htmlspecialchars($pageTitle === 'Nos univers' ? 'Explorez nos univers' : $pageTitle, ENT_QUOTES, 'UTF-8') ?></h1></div><p>Préparez votre prochaine aventure parmi notre sélection d’équipements et de destinations.</p></div>
    <div class="mega-categories">
        <?php foreach ($categories as $category): ?>
            <?php $categoryId = (int) $category['idCategorie']; ?>
            <div class="mega-column">
                <h2><a href="categories.php?cat=<?= $categoryId ?>"><?= htmlspecialchars($category['nomCategorie'], ENT_QUOTES, 'UTF-8') ?></a></h2>
                <?php foreach ($subcategoriesByCategory[$categoryId] ?? [] as $subcategory): ?>
                    <a href="categories.php?cat=<?= $categoryId ?>&amp;sub=<?= (int) $subcategory['idSousCategorie'] ?>"><?= htmlspecialchars($subcategory['nomSousCategorie'], ENT_QUOTES, 'UTF-8') ?></a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="collection-heading"><div><span class="eyebrow">Notre sélection</span><h2><?= $search !== '' ? 'Résultats de recherche' : 'Les essentiels du voyage' ?></h2></div><span class="muted"><?= count($products) ?> produit<?= count($products) === 1 ? '' : 's' ?></span></div>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <?php
            $price = (float) $product['prixProduit'];
            if ($product['pourcentage'] !== null && date('Y-m-d') >= $product['dateDebut'] && date('Y-m-d') <= $product['dateFin']) {
                $price *= 1 - (float) $product['pourcentage'] / 100;
            }
            $image = $product['urlImage'] ?: null;
            ?>
            <a class="product-card" href="produit.php?id=<?= (int) $product['idProduit'] ?>">
                <div class="product-art<?= $image ? '' : ' image-placeholder' ?>">
                    <?php if ($image): ?>
                        <img src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['nomProduit'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php else: ?>
                        Image du produit
                    <?php endif; ?>
                </div>
                <span class="product-category"><?= htmlspecialchars($product['nomCategorie'] . ' · ' . $product['nomSousCategorie'], ENT_QUOTES, 'UTF-8') ?></span>
                <h3><?= htmlspecialchars($product['nomProduit'], ENT_QUOTES, 'UTF-8') ?></h3>
                <span class="product-price"><?= number_format($price, 2, ',', ' ') ?> €</span>
                <?php if (!$product['estDispo'] || (int) $product['stock'] === 0): ?><span class="muted">Indisponible</span><?php endif; ?>
            </a>
        <?php endforeach; ?>
        <?php if (!$products): ?><p class="muted">Aucun produit ne correspond à cette sélection.</p><?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
