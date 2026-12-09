<?php
session_start();
$pageTitle = 'Connexion';
$imagePath = 'assets/images/v1.webp';
$altText   = 'The Star Land Company';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — The Star Land Company</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
<a href="index.php">
    <img src="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($altText, ENT_QUOTES, 'UTF-8') ?>">
</a>
<main class="auth-main">
    <section class="auth-card">
        <h1>Connexion</h1>
        <p class="auth-subtitle">Entrez vos informations de connexion.</p>
        <?php if (!empty($_GET['msgErreur'])): ?>
            <p class="error"><?= htmlspecialchars($_GET['msgErreur'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form action="traitementconnexion.php" method="post">
            <label for="email">E-mail :</label>
            <input type="email" id="email" name="email" required>
            <br>
            <label for="password">Mot de passe :</label>
            <input type="password" id="password" name="password" required>
            <br>
            <button type="submit">Envoyer</button>
            <br>
        </form>
        <br>
        <a class="forgot-link" href="#">Mot de passe oublié ?</a>
        <p class="auth-switch">Vous n’avez pas de compte ? <a href="inscription.php">Inscription</a></p>
    </section>
</main>
</body>
</html>
