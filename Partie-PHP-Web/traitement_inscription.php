<?php
/*
 * Traitement du formulaire d'inscription.
 * @author hexootik : validations, hachage du mot de passe et insertion en base.
 */
// Traitement du formulaire d'inscription : validation puis création du compte en base.
session_start(); // nécessaire pour connecter automatiquement l'utilisateur à la fin
require_once 'connect.inc.php';   // fournit $conn (PDO)
require_once 'fonctions_auth.php'; // fournit connecterUtilisateur()

// Sécurité : cette page ne doit être appelée que par le formulaire (méthode POST).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: inscription.php");
    exit();
}

// Récupère les champs ; trim() enlève les espaces autour du nom, du prénom et de l'e-mail.
$nom = trim($_POST['nom'] ?? '');
$prenom = trim($_POST['prenom'] ?? '');
$email = trim($_POST['email'] ?? '');
$mdp = $_POST['motdepasse'] ?? '';
$confirmMdp = $_POST['confirmmotdepasse'] ?? '';

// Validation 1 : tous les champs obligatoires doivent être remplis.
if (empty($nom) || empty($prenom) || empty($email) || empty($mdp)) {
    // urlencode() permet de passer le message dans l'URL sans casser la query string.
    $msg = urlencode("Tous les champs sont obligatoires.");
    header("Location: inscription.php?msgErreur=" . $msg);
    exit();
}

// Validation 2 : format de l'e-mail (une seule @, un point et au moins 2 lettres après).
$regexEmail = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
if (!preg_match($regexEmail, $email)) {
    $msg = urlencode("Adresse e-mail invalide.");
    header("Location: inscription.php?msgErreur=" . $msg);
    exit();
}

// Validation 3 : les deux mots de passe saisis doivent être identiques.
if ($mdp !== $confirmMdp) {
    $msg = urlencode("Les mots de passe ne correspondent pas.");
    header("Location: inscription.php?msgErreur=" . $msg);
    exit();
}

// Validation 4 : l'e-mail ne doit pas déjà exister (requête préparée contre l'injection SQL).
$stmt = $conn->prepare("SELECT idUtilisateur FROM Utilisateurs WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    $msg = urlencode("Cet e-mail est déjà utilisé.");
    header("Location: inscription.php?msgErreur=" . $msg);
    exit();
}

// Validation 5 : longueur minimale du mot de passe (8 caractères).
// @author ACSClaw : contrôle ajouté.
if (strlen($mdp) < 8) {
    $msg = urlencode("Le mot de passe doit contenir au moins 8 caractères.");
    header("Location: inscription.php?msgErreur=" . $msg);
    exit();
}

// Hache le mot de passe : on ne stocke jamais le mot de passe en clair dans la base.
$mdpHash = password_hash($mdp, PASSWORD_DEFAULT);
// Tout nouvel inscrit est un client (les admins sont gérés autrement).
$roleDefaut = 'CLIENT';

// Insertion du compte ; dateInscription et pointFidelite sont NOT NULL dans le schéma.
// @author ACSClaw : colonnes NOT NULL renseignées explicitement.
$stmt = $conn->prepare("INSERT INTO Utilisateurs (nom, prenom, email, mdp, role, dateInscription, pointFidelite)
                        VALUES (?, ?, ?, ?, ?, NOW(), 0)"); // colonnes NOT NULL dans bd.md
$stmt->execute([$nom, $prenom, $email, $mdpHash, $roleDefaut]);

// Récupère l'id généré par l'AUTO_INCREMENT pour connecter le nouvel utilisateur.
$idNouvelUtilisateur = (int) $conn->lastInsertId();

// Connexion automatique : crée la session et transfère un éventuel panier anonyme.
connecterUtilisateur($conn, $idNouvelUtilisateur, $prenom, $roleDefaut);
// Retour à l'accueil ; exit() empêche l'exécution de la suite du script.
header("Location: index.php");
exit();
