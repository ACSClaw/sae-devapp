<?php
session_start(); // il faut ouvrir la session pour pouvoir la détruire

//vider $_SESSION (affecter un tableau vide)
$_SESSION = [];
//détruire la session avec session_destroy()
session_destroy();
//rediriger vers index.php (header + exit)
header("Location: index.php");
exit();
