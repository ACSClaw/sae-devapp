<?php
require_once __DIR__ . '/includes/verif.php'; // réservé aux connectés
require_once __DIR__ . '/connect.inc.php';    // fournit $conn (PDO)

$sqlFile = __DIR__ . '/TheStarLandCompanyBD.sql'; // fichier absent du dépôt pour l'instant

// TODO 1 : si le fichier n'existe pas (file_exists) → die() avec un message
if(!file_exists($sqlFile)){
    echo "La fichier BD n'existe pas";
    die();
}
// TODO 2 : lire tout le fichier dans $sql (file_get_contents), die() si false

$contenueFichierSql = file_get_contents($sqlFile);

if($contenueFichierSql == false){
    die("Impossible de lire le fichier SQL");
}
// TODO 3 : découper $sql en commandes sur ';' (explode)
$commandes = explode(';', $contenueFichierSql);

// TODO 4 : pour chaque commande, trim() puis $conn->exec() si elle n'est pas vide
try{
    for($i = 0; $i < count($commande); $i++){
        trim($commande);
        $conn->exec($commande[$i]);
    }
}catch(PDOException $e){
    echo "Erreur Sql : ".$e->getMessage()."\n";
}
//          (entourer d'un try/catch PDOException pour afficher l'erreur)
// TODO 5 : rediriger vers index.php (header + exit)
header("Location: index.php");
exit();
