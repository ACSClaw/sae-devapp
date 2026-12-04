<?php
session_start();

// si $_SESSION['idUtilisateur'] n'existe pas
if (!isset($_SESSION['idUtilisateur'])) {
    //redirige vers la page de redirection
    header('Location: connexion.php');
    exit(0);
}
