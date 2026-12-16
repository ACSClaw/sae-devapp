<?php
// Démarre la session si elle n'est pas déjà ouverte
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Bloque l'accès si non connecté ou si le rôle n'est pas ADMIN
if (!isset($_SESSION['idUtilisateur']) || strtoupper($_SESSION['role'] ?? '') !== 'ADMIN') {
    header('Location: ../index.php');
    exit;
}

// Charge la connexion PDO ($conn) et active les exceptions SQL
require_once __DIR__ . '/../connect.inc.php';
