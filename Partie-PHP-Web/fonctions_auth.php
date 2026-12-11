<?php
/*
 * Fonctions d'authentification.
 * @author hexootik : session, connexion et transfert du panier anonyme.
 */

/**
 * Connecte un utilisateur et transfère son panier anonyme vers sa commande en base.
 *
 * Étapes :
 *  1. démarre la session si nécessaire et enregistre l'identité de l'utilisateur ;
 *  2. récupère (ou crée) sa commande au statut « panier » ;
 *  3. pour chaque produit du panier en session, applique la promo en cours puis
 *     l'ajoute ou met à jour la ligne de commande ;
 *  4. recalcule le total de la commande et vide le panier de la session.
 *
 * @param PDO    $conn          Connexion PDO à la base de données
 * @param int    $idUtilisateur Identifiant de l'utilisateur qui vient de se connecter
 * @param string $prenom        Prénom affiché dans le header
 * @param string $role          Rôle de l'utilisateur ('CLIENT' ou 'ADMIN')
 * @author hexootik
 */
function connecterUtilisateur(PDO $conn, int $idUtilisateur, string $prenom, string $role): void {
    // La session est normalement déjà ouverte par la page appelante ; on la démarre seulement si besoin.
    if (session_status() === PHP_SESSION_NONE) { session_start(); } // déjà ouverte par les pages appelantes

    // Change l'identifiant de session : protège contre la fixation de session (vol de session).
    session_regenerate_id(true);
    // On garde en session le strict nécessaire pour identifier l'utilisateur sur les autres pages.
    $_SESSION['idUtilisateur'] = $idUtilisateur;
    $_SESSION['role']          = $role;
    $_SESSION['prenom']        = $prenom;

    // Pas de panier anonyme (ou panier mal formé) : rien à transférer, on s'arrête là.
    if (empty($_SESSION['panier']) || !is_array($_SESSION['panier'])) {
        return;
    }

    // Cherche une commande déjà en cours (statut 'panier') pour cet utilisateur.
    $stmt = $conn->prepare("SELECT idCommande FROM Commandes WHERE idUtilisateur = ? AND statutCommande = 'panier'");
    $stmt->execute([$idUtilisateur]);
    $commandePanier = $stmt->fetch();

    if (!$commandePanier) {
        // Aucune commande en cours : on en crée une vide, le total sera calculé à la fin.
        $stmt = $conn->prepare("INSERT INTO Commandes (dateCommande, statutCommande, totalCommande, idUtilisateur) VALUES (NOW(), 'panier', 0, ?)");
        $stmt->execute([$idUtilisateur]);
        $idCommande = (int) $conn->lastInsertId();
    } else {
        // Une commande 'panier' existe déjà : on réutilise son identifiant.
        $idCommande = (int) $commandePanier['idCommande'];
    }

    // Récupère le prix du produit et sa promotion éventuelle.
    // @author ACSClaw : correction de la jointure (LEFT JOIN au lieu de la syntaxe Oracle « (+) »).
    // LEFT JOIN (et non une jointure interne) : un produit sans promotion doit quand même ressortir.
    $stmtProd = $conn->prepare("SELECT p.prixProduit, pr.pourcentage, pr.dateDebut, pr.dateFin
                                FROM Produits p LEFT JOIN Promotions pr ON p.idPromo = pr.idPromo
                                WHERE p.idProduit = ? AND p.estDispo = TRUE"); // LEFT JOIN : garde les produits sans promo
    // Les requêtes sont préparées une seule fois puis réutilisées dans la boucle (plus efficace).
    $stmtCheck = $conn->prepare("SELECT nbProduit FROM LigneCommande WHERE idCommande = ? AND idProduit = ?");
    $stmtUpd   = $conn->prepare("UPDATE LigneCommande SET nbProduit = nbProduit + ?, prixUnitaireAchat = ? WHERE idCommande = ? AND idProduit = ?");
    $stmtIns   = $conn->prepare("INSERT INTO LigneCommande (idCommande, idProduit, prixUnitaireAchat, nbProduit) VALUES (?, ?, ?, ?)");

    // Date/heure actuelle, utilisée pour savoir si une promotion est en cours.
    $now = date('Y-m-d H:i:s');

    // Parcourt le panier : clé = idProduit, valeur = quantité.
    foreach ($_SESSION['panier'] as $idProduit => $quantite) {
        $quantite = (int) $quantite;
        // Ignore les quantités nulles ou négatives.
        if ($quantite <= 0) {
            continue;
        }

        $stmtProd->execute([$idProduit]);
        $prod = $stmtProd->fetch();

        // Produit introuvable ou plus disponible : on le saute.
        if (!$prod) {
            continue;
        }

        // Prix de base, puis réduction si une promo existe et que la date du jour est dans sa période.
        $prixFinal = (float) $prod['prixProduit'];
        if (!empty($prod['pourcentage']) && $now >= $prod['dateDebut'] && $now <= $prod['dateFin']) {
            $prixFinal = round($prixFinal * (1 - $prod['pourcentage'] / 100), 2);
        }

        // Le produit est-il déjà dans la commande ? Si oui on cumule, sinon on insère.
        $stmtCheck->execute([$idCommande, $idProduit]);
        if ($stmtCheck->fetch()) {
            $stmtUpd->execute([$quantite, $prixFinal, $idCommande, $idProduit]);
        } else {
            $stmtIns->execute([$idCommande, $idProduit, $prixFinal, $quantite]);
        }
    }

    // Recalcule le total de la commande à partir des lignes (COALESCE évite NULL si panier vide).
    $stmtTotal = $conn->prepare("UPDATE Commandes
                                 SET totalCommande = (SELECT COALESCE(SUM(prixUnitaireAchat * nbProduit), 0) FROM LigneCommande
                                                      WHERE idCommande = ?)
                                 WHERE idCommande = ?");
    $stmtTotal->execute([$idCommande, $idCommande]);

    // Le panier anonyme a été transféré en base : on le retire de la session.
    unset($_SESSION['panier']);
}
