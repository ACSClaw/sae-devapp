<?php
/*
- Header commun à toutes les pages.
-   - @author ACSClaw      : structure du header, bloc connexion / déconnexion
-   - @author oumarali-afk : navigation et formulaire de recherche d'origine
-   - @author hexootik : affichage dynamique des catégories et sous-catégories
 */
// Header commun : on démarre la session si elle n'est pas déjà ouverte.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../connect.inc.php';

// Récupération dynamique des catégories et sous-catégories
$navCategories =$conn->query('SELECT idCategorie, nomCategorie FROM Categories ORDER BY nomCategorie ASC')->fetchAll();
$navSousCategories =$conn->query('SELECT idSousCategorie, nomSousCategorie, idCategorie FROM SousCategories ORDER BY nomSousCategorie ASC')->fetchAll();

$navSubByParent = []; // Dictionnaire des catégories
foreach ($navSousCategories as $sc) {
    $navSubByParent[$sc['idCategorie']][] = $sc; // Ajout des sous catégories à leur catégories parent
}

$activeCat = (int) ($_GET['cat'] ?? 0);
$activeSub = (int) ($_GET['sub'] ?? 0);

// Booléen réutilisé plus bas pour afficher soit « Bonjour ... », soit l'icône de connexion.
$estConnecte = isset($_SESSION['idUtilisateur']);
$nbArticlesPanier = array_sum($_SESSION['panier'] ?? []);
// Valeurs par défaut si la page appelante n'a pas défini de titre / d'onglet actif.
$pageTitle =$pageTitle ?? 'The Star Land Company';
$activePage =$activePage ?? '';
$imagePath = 'assets/images/v1.webp';$altText = 'The Star Land Company';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#222222">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> — The Star Land Company</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/header.js" defer></script>
</head>
<body>
<header class="site-header">
    <div class="header-main">
        <a href="index.php"><img src="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($altText, ENT_QUOTES, 'UTF-8') ?>"></a>
        <div class="header-content">
            <nav class="primary-nav" aria-label="Navigation principale">
                <a class="<?= $activePage === 'home' ? 'is-active' : '' ?>" href="index.php">Accueil</a>
                <a class="<?= $activePage === 'parcelles' ? 'is-active' : '' ?>" href="categories.php">Parcelles</a>
                <a class="<?= $activePage === 'produits' ? 'is-active' : '' ?>" href="categories.php">Produits</a>
                <a href="categories.php">Soldes</a>
                <a href="categories.php">Nouveautés</a>
                <a href="categories.php">Édition limitée</a>
            </nav>
            <div class="header-tools">
                <form class="search-visual" action="categories.php" method="get" role="search">
                    <label class="visually-hidden" for="site-search">Rechercher un produit</label>
                    <input id="site-search" type="search" name="q" placeholder="Rechercher un produit">
                    <button type="submit" aria-label="Rechercher">
                        <span class="search-icon" aria-hidden="true"></span>
                    </button>
                </form>
                <div class="utility-links">
                    <a class="utility-icon help-icon" href="index.php#contact" aria-label="Aide">?</a>
                    <div class="user-menu">
                        <button
                            type="button"
                            class="user-menu-trigger"
                            id="userMenuBtn"
                            aria-expanded="false"
                            aria-haspopup="true"
                            aria-controls="userDropdown"
                            aria-label="<?= $estConnecte ? 'Menu du compte' : 'Connexion et inscription' ?>"
                        >
                            <span class="utility-icon user-icon" aria-hidden="true"></span>
                            <?php if ($estConnecte): ?>
                                <span class="user-status-dot" title="Connecté"></span>
                            <?php endif; ?>
                        </button>

                        <div class="user-dropdown" id="userDropdown" role="menu" hidden>
                            <?php if ($estConnecte): ?>
                                <div class="user-dropdown-header">
                                    <span class="user-greeting">Bonjour,</span>
                                    <strong><?= htmlspecialchars($_SESSION['prenom'] ?? 'Explorateur', ENT_QUOTES, 'UTF-8') ?></strong>
                                </div>

                                <a href="compte.php" role="menuitem">Paramètres du compte</a>
                                <a href="commandes.php" role="menuitem">Mes commandes</a>
                                <a href="mes-parcelles.php" role="menuitem">Mes parcelles</a>
                                <?php if (strtoupper($_SESSION['role'] ?? '') === 'ADMIN'): ?>
                                    <hr class="dropdown-divider">
                                    <a href="admin/index.php" role="menuitem">Espace Admin</a>
                                <?php endif; ?>

                                <hr class="dropdown-divider">
                                <a href="deconnexion.php" class="dropdown-logout" role="menuitem">Déconnexion</a>
                            <?php else: ?>
                                <div class="user-dropdown-guest">
                                    <a href="connexion.php" class="dropdown-btn-primary" role="menuitem">Se connecter</a>
                                    <a href="inscription.php" class="dropdown-btn-secondary" role="menuitem">Créer un compte</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <a class="utility-icon cart-icon" href="panier.php" aria-label="Panier"><span class="cart-count"><?= (int) $nbArticlesPanier ?></span></a>
                </div>
            </div>
        </div>
    </div>
    <nav class="category-nav" aria-label="Catégories">
            <?php foreach ($navCategories as $cat): ?>
                <?php $idCat = (int) $cat['idCategorie']; ?>
                <a class="<?= ($activeCat === $idCat && $activeSub === 0) ? 'is-active' : '' ?>" href="categories.php?cat=<?= $idCat ?>">
                    <?= htmlspecialchars($cat['nomCategorie'], ENT_QUOTES, 'UTF-8') ?>
                </a>
                <?php foreach ($navSubByParent[$idCat] ?? [] as $sc): ?>
                    <?php $idSub = (int) $sc['idSousCategorie']; ?>
                    <a class="<?= $activeSub === $idSub ? 'is-active' : '' ?>" href="categories.php?cat=<?= $idCat ?>&sub=<?= $idSub ?>">
                        <?= htmlspecialchars($sc['nomSousCategorie'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
    </nav>
</header>
<main>