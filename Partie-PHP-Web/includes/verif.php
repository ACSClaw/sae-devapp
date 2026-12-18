<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$idUtilisateur = (int) ($_SESSION['idUtilisateur'] ?? 0);
if ($idUtilisateur <= 0) {
    header('Location: connexion.php');
    exit;
}

require_once __DIR__ . '/../connect.inc.php';

// Charge le compte (sans le hash mdp, inutile sur la majorité des pages)
$stmtUser = $conn->prepare('SELECT idUtilisateur, email, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite
                            FROM Utilisateurs
                            WHERE idUtilisateur = ?');
$stmtUser->execute([$idUtilisateur]);
$user = $stmtUser->fetch();

if (!$user) {
    $_SESSION = [];
    session_destroy();
    header('Location: connexion.php');
    exit;
}

// Garde la session synchronisée avec la base
$_SESSION['prenom'] = $user['prenom'];
$_SESSION['role'] = strtoupper($user['role']);