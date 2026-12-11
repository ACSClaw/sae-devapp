<?php
/*
 * Page de déconnexion.
 * @author ACSClaw : vidage de la session, suppression du cookie PHPSESSID, redirection.
 */
// Page de déconnexion : on ouvre la session pour pouvoir la vider puis la détruire.
session_start(); // il faut ouvrir la session pour pouvoir la détruire

// Vide les données de session en mémoire (idUtilisateur, role, prenom, panier...).
$_SESSION = [];
// Détruit la session côté serveur (supprime le fichier de session PHP).
session_destroy();
// Récupère les paramètres du cookie de session (path, domain, secure, httponly) pour le recréer à l'identique.
$p = session_get_cookie_params();
// Envoie le cookie PHPSESSID avec une date d'expiration passée : le navigateur le supprime.
setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']); // supprime PHPSESSID
// Le cookie email_memorise est conservé volontairement : il permet de pré-remplir le formulaire de connexion.
// Redirection vers l'accueil ; exit() arrête le script pour ne rien exécuter après le header.
header("Location: index.php");
exit();
