<?php
try {
    $conn = new PDO('mysql:host=localhost;dbname=TheStarLandCompanyBD;charset=UTF8',"root", "root",[PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,]) ;
}
catch (PDOException $e) {
    echo "Erreur: ".$e->getMessage()."<br>" ;
    die() ;
}
?>
