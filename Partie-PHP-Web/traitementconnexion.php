<?php
require_once 'init_session.php';
require_once 'connect.inc.php';

$email = trim($_POST['email'] ?? '');
$mdp = $_POST['password'] ?? '';

$stmt = $conn->prepare("SELECT idUtilisateur, mdp, prenom, role FROM Utilisateurs WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($mdp, $user['mdp'])) {
    $msg = urlencode("Identifiants incorrects.");
    header("Location: connexion.php?msgErreur=" . $msg);
    exit();
}

session_regenerate_id(true);
$_SESSION['idUtilisateur'] = $user['idUtilisateur'];
$_SESSION['role']          = $user['role'];
$_SESSION['prenom']        = $user['prenom'];

if (!empty($_SESSION['panier'])) {
    $idUser = $user['idUtilisateur'];
    $stmt = $conn->prepare("SELECT idCommande FROM Commandes WHERE idUtilisateur = ? AND statutCommande = 'panier'");
    $stmt->execute([$idUser]);
    $commandePanier = $stmt->fetch();

    if (!$commandePanier) {
        $stmt = $conn->prepare("INSERT INTO Commandes (dateCommande, statutCommande, totalCommande, idUtilisateur) VALUES (NOW(), 'panier', 0, ?)");
        $stmt->execute([$idUser]);
        $idCommande = $conn->lastInsertId();
    } else {
        $idCommande = $commandePanier['idCommande'];
    }

    foreach ($_SESSION['panier'] as $idProduit => $quantite) {
        $stmtProd = $conn->prepare("SELECT p.prixProduit, pr.pourcentage, pr.dateDebut, pr.dateFin FROM Produits p, Promotions pr
                                    WHERE p.idPromo = pr.idPromo(+)
                                    AND p.idProduit = ? AND p.estDispo = TRUE
                                    ");
        $stmtProd->execute([$idProduit]);
        $prod = $stmtProd->fetch();

        if ($prod) {
            $prixFinal = $prod['prixProduit'];
            $now = date('Y-m-d H:i:s');
            if ($prod['pourcentage'] && $now >= $prod['dateDebut'] && $now <= $prod['dateFin']) {
                $prixFinal = $prixFinal * (1 - $prod['pourcentage'] / 100);
            }

            $stmtCheck = $conn->prepare("SELECT nbProduit FROM LigneCommande WHERE idCommande = ? AND idProduit = ?");
            $stmtCheck->execute([$idCommande, $idProduit]);
            $ligneExistante = $stmtCheck->fetch();

            if ($ligneExistante) {
                $stmtUpd = $conn->prepare("UPDATE LigneCommande SET nbProduit = nbProduit + ?, prixUnitaireAchat = ? WHERE idCommande = ? AND idProduit = ?");
                $stmtUpd->execute([$quantite, $prixFinal, $idCommande, $idProduit]);
            } else {
                $stmtIns = $conn->prepare("INSERT INTO LigneCommande (idCommande, idProduit, prixUnitaireAchat, nbProduit) VALUES (?, ?, ?, ?)");
                $stmtIns->execute([$idCommande, $idProduit, $prixFinal, $quantite]);
            }
        }
    }

    unset($_SESSION['panier']);
}

header("Location: accueil.php");
exit();