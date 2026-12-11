<?php
/*
 * Page de connexion.
 *
 * Répartition des auteurs (d'après git blame) :
 *   - @author hexootik      : ouverture de session, formulaire, affichage des erreurs
 *   - @author ACSClaw       : structure HTML de la page, bouton, liens, mémorisation de l'e-mail
 *   - @author oumarali-afk  : champs e-mail / mot de passe d'origine
 */
// Page de connexion : on ouvre la session pour savoir si l'utilisateur est déjà connecté.
session_start(); // @author hexootik
// Si l'utilisateur est déjà connecté, on n'affiche pas le formulaire : retour à l'accueil.
// @author ACSClaw : redirection + lecture du cookie « se souvenir ».
if(isset($_SESSION['idUtilisateur'])){header("Location: index.php"); exit();}
// Récupère l'e-mail mémorisé dans le cookie ; chaîne vide si le cookie n'existe pas.
$emailMemorise = $_COOKIE['email_memorise'] ?? '';
// Variables utilisées plus bas dans le HTML (titre, logo, texte alternatif).
$pageTitle = 'Connexion'; // @author hexootik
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
        <!-- @author hexootik : affichage du message d'erreur + formulaire de connexion. -->
        <?php if (!empty($_GET['msgErreur'])): ?>
            <!-- Message d'erreur renvoyé par traitementconnexion.php ; htmlspecialchars évite une injection HTML. -->
            <p class="error"><?= htmlspecialchars($_GET['msgErreur'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form action="traitementconnexion.php" method="post">
            <label for="email">E-mail :</label>
            <!-- Le champ est pré-rempli si un e-mail a été mémorisé lors d'une connexion précédente. -->
            <input type="email" id="email" name="email" required value="<?= htmlspecialchars($emailMemorise) ?>">
            <br>
            <label for="password">Mot de passe :</label>
            <input type="password" id="password" name="password" required>
            <br>
            <label class="remember" for="seSouvenir">
                <!-- Case cochée automatiquement si un e-mail est déjà mémorisé. -->
                <input type="checkbox" id="seSouvenir" name="seSouvenir" <?= $emailMemorise !== '' ? 'checked' : '' ?>>
                Se souvenir de mon e-mail
            </label>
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
