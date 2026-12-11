<?php
/*
 * Script utilitaire d'initialisation de la base.
 * @author ACSClaw : lecture et exécution du fichier SQL.
 */
// Script utilitaire : exécute le fichier SQL qui crée/schématise la base de données.
require_once __DIR__ . '/includes/verif.php'; // réservé aux connectés
require_once __DIR__ . '/connect.inc.php';    // fournit $conn (PDO)

// Chemin absolu du script SQL, livré avec le projet.
$sqlFile = __DIR__ . '/TheStarLandCompanyBD.sql';

// Vérifie que le fichier existe avant de tenter de le lire.
if(!file_exists($sqlFile)){
    echo "La fichier BD n'existe pas";
    die();
}

// Lit tout le fichier SQL dans une seule chaîne de caractères.
$contenueFichierSql = file_get_contents($sqlFile);

// file_get_contents() renvoie false en cas d'échec de lecture.
if($contenueFichierSql == false){
    die("Impossible de lire le fichier SQL");
}
// Découpe le script en commandes séparées par des points-virgules.
$commandes = explode(';', $contenueFichierSql);

try{
    // Exécute chaque commande une par une.
    foreach ($commandes as $commande) {
        $commande = trim($commande);
        if ($commande !== '') { // ignore le vide après le dernier ';'
            $conn->exec($commande); // exec() est adapté aux requêtes qui ne renvoient pas de résultat
        }
    }
}catch(PDOException $e){
    // Affiche l'erreur SQL sans interrompre brutalement le script.
    echo "Erreur Sql : ".$e->getMessage()."\n";
}
// Retour à l'accueil une fois le script exécuté (ou en cas d'erreur affichée).
header("Location: index.php");
exit();
