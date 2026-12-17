<?php
// Valeurs par défaut si la page admin ne les définit pas
$adminTitle = $adminTitle ?? 'Administration';
$adminActive = $adminActive ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($adminTitle, ENT_QUOTES, 'UTF-8') ?> — Admin The Star Land Company</title>
    <link rel="stylesheet" href="includes/admin.css">
</head>
<body class="admin-body">
    <aside class="admin-sidebar">
        <div class="admin-brand">
            <strong>The Star Land Co.</strong>
            <span>Panel Admin</span>
        </div>

        <nav class="admin-nav">
            <a class="<?= $adminActive === 'dashboard' ? 'is-active' : '' ?>" href="index.php">Tableau de bord</a>
            <a class="<?= $adminActive === 'categories' ? 'is-active' : '' ?>" href="categories.php">Catégories</a>
            <a class="<?= $adminActive === 'produits' ? 'is-active' : '' ?>" href="produits.php">Produits &amp; Stocks</a>
            <a class="<?= $adminActive === 'commandes' ? 'is-active' : '' ?>" href="commandes.php">Commandes</a>
            <a class="<?= $adminActive === 'utilisateurs' ? 'is-active' : '' ?>" href="utilisateurs.php">Utilisateurs</a>
            <a class="<?= $adminActive === 'avis' ? 'is-active' : '' ?>" href="avis.php">Avis</a>
            <a class="<?= $adminActive === 'promotions' ? 'is-active' : '' ?>" href="promotions.php">Promotions</a>
        </nav>

        <div class="admin-sidebar-footer">
            <a href="../index.php">← Retour au site</a>
            <a href="../deconnexion.php" class="logout-link">Déconnexion</a>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <h1><?= htmlspecialchars($adminTitle, ENT_QUOTES, 'UTF-8') ?></h1>
            <span>Connecté : <strong><?= htmlspecialchars($_SESSION['prenom'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?></strong></span>
        </header>
        <div class="admin-content">