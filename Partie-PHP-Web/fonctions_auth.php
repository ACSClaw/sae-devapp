<?php

function connecterUtilisateur(PDO $conn, int $idUtilisateur, string $prenom, string $role): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    session_regenerate_id(true);
    $_SESSION['idUtilisateur'] = $idUtilisateur;
    $_SESSION['role']          = $role;
    $_SESSION['prenom']        = $prenom;

    if (empty($_SESSION['panier']) || !is_array($_SESSION['panier'])) {
        return;
    }

    $stmt = $conn->prepare("SELECT idCommande FROM Commandes WHERE idUtilisateur = ? AND statutCommande = 'panier'");
    $stmt->execute([$idUtilisateur]);
    $commandePanier = $stmt->fetch();

    if (!$commandePanier) {
        $stmt = $conn->prepare("INSERT INTO Commandes (dateCommande, statutCommande, totalCommande, idUtilisateur) VALUES (NOW(), 'panier', 0, ?)");
        $stmt->execute([$idUtilisateur]);
        $idCommande = (int) $conn->lastInsertId();
    } else {
        $idCommande = (int) $commandePanier['idCommande'];
    }

    $stmtProd = $conn->prepare("SELECT p.prixProduit, pr.pourcentage, pr.dateDebut, pr.dateFin FROM Produits p, Promotions pr
                                WHERE p.idPromo = pr.idPromo(+)
                                AND p.idProduit = ? AND p.estDispo = TRUE");
    $stmtCheck = $conn->prepare("SELECT nbProduit FROM LigneCommande WHERE idCommande = ? AND idProduit = ?");
    $stmtUpd   = $conn->prepare("UPDATE LigneCommande SET nbProduit = nbProduit + ?, prixUnitaireAchat = ? WHERE idCommande = ? AND idProduit = ?");
    $stmtIns   = $conn->prepare("INSERT INTO LigneCommande (idCommande, idProduit, prixUnitaireAchat, nbProduit) VALUES (?, ?, ?, ?)");

    $now = date('Y-m-d H:i:s');

    foreach ($_SESSION['panier'] as $idProduit => $quantite) {
        $quantite = (int) $quantite;
        if ($quantite <= 0) {
            continue;
        }

        $stmtProd->execute([$idProduit]);
        $prod = $stmtProd->fetch();

        if (!$prod) {
            continue;
        }

        $prixFinal = (float) $prod['prixProduit'];
        if (!empty($prod['pourcentage']) && $now >= $prod['dateDebut'] && $now <= $prod['dateFin']) {
            $prixFinal = round($prixFinal * (1 - $prod['pourcentage'] / 100), 2);
        }

        $stmtCheck->execute([$idCommande, $idProduit]);
        if ($stmtCheck->fetch()) {
            $stmtUpd->execute([$quantite, $prixFinal, $idCommande, $idProduit]);
        } else {
            $stmtIns->execute([$idCommande, $idProduit, $prixFinal, $quantite]);
        }
    }

    $stmtTotal = $conn->prepare("UPDATE Commandes
                                 SET totalCommande = (SELECT COALESCE(SUM(prixUnitaireAchat * nbProduit), 0) FROM LigneCommande
                                                      WHERE idCommande = ?)
                                 WHERE idCommande = ?");
    $stmtTotal->execute([$idCommande, $idCommande]);

    unset($_SESSION['panier']);
}
