<?php
/*
 * Traitement du formulaire de connexion.
 *   - @author hexootik : vérification des identifiants et ouverture de session
 *   - @author ACSClaw  : cookie « se souvenir de mon e-mail »
 */
// Traitement du formulaire de connexion : vérifie les identifiants puis ouvre la session.
session_start(); // nécessaire pour enregistrer l'utilisateur connecté en session
require_once 'connect.inc.php';   // fournit $conn (PDO)
require_once 'fonctions_auth.php'; // fournit connecterUtilisateur()

// Sécurité : on refuse un accès direct à cette page (elle attend les données du formulaire en POST).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: connexion.php");
    exit();
}

// Récupère les champs envoyés ; ?? '' évite un warning si un champ est absent.
$email = trim($_POST['email'] ?? '');
$mdp   = $_POST['password'] ?? '';

// Requête préparée : le "?" est remplacé par $email, ce qui protège de l'injection SQL.
$stmt = $conn->prepare("SELECT idUtilisateur, mdp, prenom, role FROM Utilisateurs WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

// password_verify compare le mot de passe saisi au hash stocké en base.
// Le message est volontairement générique : on ne révèle pas si l'e-mail existe ou non.
if (!$user || !password_verify($mdp, $user['mdp'])) {
    $msg = urlencode("Identifiants incorrects.");
    header("Location: connexion.php?msgErreur=" . $msg);
    exit();
}

// Identifiants valides : crée la session et transfère l'éventuel panier anonyme.
connecterUtilisateur($conn, (int) $user['idUtilisateur'], $user['prenom'], $user['role']); // @author hexootik

// @author ACSClaw : mémorisation de l'e-mail dans un cookie (case « se souvenir »).
// La checkbox « se souvenir » n'est envoyée que si elle est cochée.
$seSouvenir = isset($_POST['seSouvenir']);
// Cookie mémorisant l'e-mail : 30 jours si coché, sinon date passée (= suppression du cookie).
setcookie('email_memorise', $seSouvenir ? $email : '', [
    'expires'  => $seSouvenir ? time() + 30 * 24 * 3600 : time() - 3600, // 30 jours, ou date passée = suppression
    'path'     => '/',
    'httponly' => true,  // illisible en JavaScript (protection contre le vol via XSS)
    'samesite' => 'Lax', // le cookie n'est pas envoyé lors de requêtes cross-site
]);

// Redirection vers l'accueil après connexion réussie.
header("Location: index.php");
exit();
