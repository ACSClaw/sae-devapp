<?php
session_start();

$pageTitle = 'Inscription';
$imagePath = 'assets/images/v1.webp';
$altText   = 'The Star Land Company';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription — The Star Land Company</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
<a href="index.php">
    <img src="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($altText, ENT_QUOTES, 'UTF-8') ?>">
</a>
<main class="auth-main">
    <section class="auth-card signup-card">
        <h1>Inscription</h1>
        <div class="signup-fields">
            <p class="auth-subtitle">Entrez vos informations de connexion.</p>
            <?php if (!empty($_GET['msgErreur'])): ?>
                <p class="error"><?= htmlspecialchars($_GET['msgErreur'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <form action="traitement_inscription.php" method="post">
                <label for="nom">Nom :</label>
                <input type="text" id="nom" name="nom" required>
                <br>
                <label for="prenom">Prénom :</label>
                <input type="text" id="prenom" name="prenom" required>
                <br>
                <label for="email">E-mail :</label>
                <input type="email" id="email" name="email" required>
                <br>
                <label for="mdp">Mot de Passe :</label>
                <input type="password" id="mdp" name="motdepasse" required>
                <br>
                <label for="confirmmdp">Confirmer votre Mot de Passe :</label>
                <input type="password" id="confirmmdp" name="confirmmotdepasse" required>
                <br>
                <button type="submit">Envoyer</button>
                <br>
            </form>
        </div>
    </section>
</main>
</body>
</html>
