<?php
/*
 * Header commun à toutes les pages.
 *   - @author ACSClaw      : structure du header, bloc connexion / déconnexion
 *   - @author oumarali-afk : navigation et formulaire de recherche d'origine
 */
// Header commun : on démarre la session pour savoir si un utilisateur est connecté.
session_start();
// Booléen réutilisé plus bas pour afficher soit « Bonjour ... », soit l'icône de connexion.
$estConnecte = isset($_SESSION['idUtilisateur']);
// Valeurs par défaut si la page appelante n'a pas défini de titre / d'onglet actif.
$pageTitle = $pageTitle ?? 'The Star Land Company';
$activePage = $activePage ?? '';
$imagePath ='assets/images/v1.webp';
$altText = 'The Star Land Company';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#222222">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> — The Star Land Company</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="header-main">
        
        <a href="index.php"><img src="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($altText, ENT_QUOTES, 'UTF-8') ?>">
        </a>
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
                    <!-- @author ACSClaw : affichage conditionnel connecté / visiteur. -->
                    <?php
                        if($estConnecte){
                            // Utilisateur connecté : prénom échappé (htmlspecialchars) + lien de déconnexion.
                            echo "Bonjour ".htmlspecialchars($_SESSION['prenom']);
                            echo "<a href=\"deconnexion.php\">Déconnexion</a>";
                        }else{
                            // Visiteur non connecté : icône renvoyant vers la page de connexion.
                            echo "<a class=\"utility-icon user-icon\" href=\"connexion.php\" aria-label=\"Connexion\"></a>";
                        }

                    ?>
                    <a class="utility-icon cart-icon" href="panier.php" aria-label="Panier"><span class="cart-count">0</span></a>
                </div>
            </div>
        </div>
    </div>
    <nav class="category-nav" aria-label="Catégories">
        <a href="categories.php">Astronautes</a>
        <a href="categories.php">Exploration</a>
        <a href="categories.php">Mobilier</a>
        <a href="categories.php?type=lune">Parcelles Lune</a>
        <a href="categories.php?type=mars">Parcelles Mars</a>
    </nav>
</header>
<main>
