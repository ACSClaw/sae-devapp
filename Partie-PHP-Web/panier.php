<?php
session_start();
require_once __DIR__ . '/connect.inc.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $idProduit = (int) ($_POST['idProduit'] ?? 0);
    if ($action === 'ajouter' && $idProduit > 0) {
        $stmt = $conn->prepare('SELECT stock FROM Produits WHERE idProduit = ? AND estDispo = TRUE');
        $stmt->execute([$idProduit]);
        $stock = $stmt->fetchColumn();
        if ($stock !== false && (int) $stock > 0) {
            $quantite = max(1, (int) ($_POST['quantite'] ?? 1));
            $_SESSION['panier'][$idProduit] = min(($_SESSION['panier'][$idProduit] ?? 0) + $quantite, (int) $stock);
        }
    } elseif ($action === 'modifier' && $idProduit > 0) {
        $quantite = (int) ($_POST['quantite'] ?? 0);
        if ($quantite <= 0) {
            unset($_SESSION['panier'][$idProduit]);
        } else {
            $_SESSION['panier'][$idProduit] = $quantite;
        }
    } elseif ($action === 'supprimer' && $idProduit > 0) {
        unset($_SESSION['panier'][$idProduit]);
    }
    header('Location: panier.php');
    exit();
}

$panier = $_SESSION['panier'] ?? [];
$articles = [];
if (!empty($panier)) {
    $ids = array_map('intval', array_keys($panier));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("SELECT p.idProduit, p.nomProduit, p.prixProduit, p.stock,
                                   sc.nomSousCategorie, c.nomCategorie, ip.urlImage,
                                   pr.pourcentage, pr.dateDebut, pr.dateFin
                            FROM Produits p
                            JOIN SousCategories sc ON sc.idSousCategorie = p.idSousCategorie
                            JOIN Categories c ON c.idCategorie = sc.idCategorie
                            LEFT JOIN ImagesProduits ip ON ip.idProduit = p.idProduit AND ip.estPrincipale = 1
                            LEFT JOIN Promotions pr ON pr.idPromo = p.idPromo
                            WHERE p.idProduit IN ($placeholders)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $produit) {
        $prixUnitaire = (float) $produit['prixProduit'];
        if ($produit['pourcentage'] !== null && date('Y-m-d') >= $produit['dateDebut'] && date('Y-m-d') <= $produit['dateFin']) {
            $prixUnitaire *= 1 - (float) $produit['pourcentage'] / 100;
        }
        $quantite = (int) ($panier[$produit['idProduit']] ?? 0);
        if ($quantite < 1) {
            continue;
        }
        $articles[] = [
            'idProduit' => (int) $produit['idProduit'],
            'nom' => $produit['nomProduit'],
            'categorie' => $produit['nomCategorie'] . ' · ' . $produit['nomSousCategorie'],
            'image' => $produit['urlImage'],
            'prixUnitaire' => $prixUnitaire,
            'quantite' => $quantite,
            'stock' => (int) $produit['stock'],
        ];
    }
}
$total = array_sum(array_map(fn($a) => $a['prixUnitaire'] * $a['quantite'], $articles));
$nbArticles = array_sum(array_column($articles, 'quantite'));
$formatPrix = fn(float $valeur): string => number_format($valeur, 2, ',', ' ') . ' €';
$pageTitle = 'Mon panier';
$activePage = '';
require __DIR__ . '/includes/header.php';
?>
<section class="cart-page section-wrap">
    <div class="breadcrumbs"><a href="index.php">Accueil</a><span>/</span><span>Mon panier</span></div>
    <div class="checkout-steps"><span class="step-current">1</span><i></i><span>2</span><i></i><span>3</span></div>
    <h1>Mon panier <span><?= $nbArticles ?> article<?= $nbArticles > 1 ? 's' : '' ?></span></h1>
    <div class="cart-layout">
        <div class="cart-items">
            <?php if (empty($articles)): ?>
                <p>Votre panier est vide.</p>
            <?php else: ?>
                <?php foreach ($articles as $article): ?>
                    <form class="cart-item" method="post" action="panier.php">
                        <input type="hidden" name="idProduit" value="<?= $article['idProduit'] ?>">
                        <?php if (!empty($article['image'])): ?>
                            <img class="cart-product-art" src="<?= htmlspecialchars($article['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($article['nom'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php else: ?>
                            <div class="cart-product-art image-placeholder" role="img" aria-label="Image indisponible">Image du produit</div>
                        <?php endif; ?>
                        <div class="cart-product-info">
                            <span><?= htmlspecialchars($article['categorie'], ENT_QUOTES, 'UTF-8') ?></span>
                            <h2><?= htmlspecialchars($article['nom'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <strong><?= $formatPrix($article['prixUnitaire']) ?></strong>
                            <p><button type="submit" name="action" value="modifier">Mettre à jour</button> <button type="submit" name="action" value="supprimer">Supprimer</button></p>
                        </div>
                        <label class="visually-hidden" for="quantity-<?= $article['idProduit'] ?>">Quantité <?= htmlspecialchars($article['nom'], ENT_QUOTES, 'UTF-8') ?></label>
                        <input id="quantity-<?= $article['idProduit'] ?>" class="fake-quantity" type="number" name="quantite" min="1" max="<?= max(1, $article['stock']) ?>" value="<?= $article['quantite'] ?>">
                        <span class="line-total"><?= $formatPrix($article['prixUnitaire'] * $article['quantite']) ?></span>
                    </form>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <aside class="order-summary"><h2>Récapitulatif</h2><div><span>Produits</span><span><?= $formatPrix($total) ?></span></div><div><span>Livraison</span><span>Offerte</span></div><div class="summary-total"><strong>TOTAL</strong><strong><?= $formatPrix($total) ?></strong></div><div class="static-cta">Valider la commande <span>↗</span></div><p>Paiement sécurisé · Livraison offerte</p></aside>
    </div>
    <a class="text-link continue-shopping" href="categories.php">← Continuer mes achats</a>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
