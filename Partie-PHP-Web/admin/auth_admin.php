<?php
// Démarre la session si elle n'est pas déjà ouverte
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifie d'abord qu'un utilisateur est bien connecté
$idUtilisateur = (int) ($_SESSION['idUtilisateur'] ?? 0);
if ($idUtilisateur <= 0) {
    header('Location: ../index.php');
    exit;
}

// Charge la connexion PDO ($conn) et active les exceptions SQL
require_once __DIR__ . '/../connect.inc.php';

// Revérifie en base que le compte existe toujours et est bien ADMIN
$stmtAuth = $conn->prepare('SELECT role FROM Utilisateurs
                            WHERE idUtilisateur = ?');
$stmtAuth->execute([$idUtilisateur]);
$roleBdd = $stmtAuth->fetchColumn();

if ($roleBdd === false) {
    // Compte supprimé (ou base vidée/réinitialisée) : on détruit la session fantôme
    $_SESSION = [];
    session_destroy();
    header('Location: ../index.php');
    exit;
}

$roleBdd = strtoupper($roleBdd);
$_SESSION['role'] = $roleBdd;

if ($roleBdd !== 'ADMIN') {
    header('Location: ../index.php');
    exit;
}