<?php
require_once 'verif.php';
require_once 'connect.inc.php';
require_once 'fonctions_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: connexion.php");
    exit();
}

$email = trim($_POST['email'] ?? '');
$mdp   = $_POST['password'] ?? '';

$stmt = $conn->prepare("SELECT idUtilisateur, mdp, prenom, role FROM Utilisateurs WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($mdp, $user['mdp'])) {
    $msg = urlencode("Identifiants incorrects.");
    header("Location: connexion.php?msgErreur=" . $msg);
    exit();
}

connecterUtilisateur($conn, (int) $user['idUtilisateur'], $user['prenom'], $user['role']);

header("Location: index.php");
exit();
