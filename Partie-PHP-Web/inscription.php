<?php
/*
 * Page du formulaire d'inscription.
 *   - @author ACSClaw      : structure HTML de la page
 *   - @author hexootik     : session, formulaire et affichage des erreurs
 *   - @author oumarali-afk : champs du formulaire d'origine
 */
// Page du formulaire d'inscription (l'enregistrement est fait par traitement_inscription.php).
session_start();

// Variables utilisées par le HTML (titre, logo, texte alternatif).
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
                <!-- Message d'erreur renvoyé par traitement_inscription.php ; htmlspecialchars évite une injection HTML. -->
                <p class="error"><?= htmlspecialchars($_GET['msgErreur'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <!-- @author hexootik : formulaire d'inscription. -->
            <!-- Les données partent en POST vers le script de traitement (validation + insertion en base). -->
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
