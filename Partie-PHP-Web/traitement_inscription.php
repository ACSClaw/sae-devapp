<?php
require_once 'verif.php';
require_once 'connect.inc.php';
require_once 'fonctions_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: inscription.php");
    exit();
}

$nom = trim($_POST['nom'] ?? '');
$prenom = trim($_POST['prenom'] ?? '');
$email = trim($_POST['email'] ?? '');
$mdp = $_POST['motdepasse'] ?? '';
$confirmMdp = $_POST['confirmmotdepasse'] ?? '';

if (empty($nom) || empty($prenom) || empty($email) || empty($mdp)) {
    $msg = urlencode("Tous les champs sont obligatoires.");
    header("Location: inscription.php?msgErreur=" . $msg);
    exit();
}

$regexEmail = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
if (!preg_match($regexEmail, $email)) {
    $msg = urlencode("Adresse e-mail invalide.");
    header("Location: inscription.php?msgErreur=" . $msg);
    exit();
}

if ($mdp !== $confirmMdp) {
    $msg = urlencode("Les mots de passe ne correspondent pas.");
    header("Location: inscription.php?msgErreur=" . $msg);
    exit();
}

$stmt = $conn->prepare("SELECT idUtilisateur FROM Utilisateurs WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    $msg = urlencode("Cet e-mail est déjà utilisé.");
    header("Location: inscription.php?msgErreur=" . $msg);
    exit();
}

$mdpHash = password_hash($mdp, PASSWORD_DEFAULT);
$roleDefaut = 'CLIENT';

$stmt = $conn->prepare("INSERT INTO Utilisateurs (nom, prenom, email, mdp, role) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$nom, $prenom, $email, $mdpHash, $roleDefaut]);

$idNouvelUtilisateur = (int) $conn->lastInsertId();

connecterUtilisateur($conn, $idNouvelUtilisateur, $prenom, $roleDefaut);
header("Location: index.php");
exit();
