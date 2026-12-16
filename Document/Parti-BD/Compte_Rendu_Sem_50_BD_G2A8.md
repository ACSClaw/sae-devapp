# Compte Rendu SAÉ S3 BD — Semaine 50

**Auteurs :** SAYKHANOV Oumar-Ali — Gardies Sasha — Pegot Mathys — Belmeddah Amir  
**Groupe :** 2A8  
**Date :** 13/12/2026  
**Module :** Base de données — BUT INFO 2  

---

## Sommaire

1. [Introduction](#1-introduction)
2. [Les Triggers](#2-les-triggers)
3. [Les Procédures stockées](#3-les-procédures-stockées)
4. [Les Tests de validation](#4-les-tests-de-validation)
5. [Annexe](#annexe)
   - [Code Trigger `t_a_i_LigneCommande`](#code-trigger-t_a_i_lignecommande)
   - [Code Trigger `t_a_u_Commandes`](#code-trigger-t_a_u_commandes)
   - [Procédure `p_creer_utilisateur`](#procédure-p_creer_utilisateur)
   - [Procédure `p_annuler_commande`](#procédure-p_annuler_commande)
   - [Procédure `p_ajouter_avis`](#procédure-p_ajouter_avis)

---

## 1. Introduction

Dans le cadre de la SAÉ S3, ce compte rendu présente l'automatisation des règles de gestion de la base de données `TheStarLandCompanyBD` (sous MariaDB/MySQL) à l'aide de déclencheurs (*triggers*) et de procédures stockées, ainsi que le protocole de tests permettant de valider leur bon fonctionnement et la gestion des erreurs.

---

## 2. Les Triggers

Cette première partie présente les déclencheurs chargés d'automatiser la mise à jour des stocks et l'attribution des points de fidélité lors des opérations sur les commandes.

* **`t_a_i_LigneCommande`** : Vérifie avant chaque ajout de ligne de commande que le stock disponible est suffisant (bloque l'opération sinon), décrémente la quantité restante et passe le produit en indisponible (`estDispo = 0`) lorsque le stock atteint zéro.  
  *[Voir le code du Trigger dans l'annexe](#code-trigger-t_a_i_lignecommande)*

* **`t_a_u_Commandes`** : Crédite automatiquement 1 point de fidélité par tranche complète de 10 € dépensés dès qu'une commande passe au statut `'Validé'`, tout en empêchant tout double crédit lors d'une modification ultérieure.  
  *[Voir le code du Trigger dans l'annexe](#code-trigger-t_a_u_commandes)*

---

## 3. Les Procédures stockées

Cette deuxième partie détaille les procédures stockées encadrant la création sécurisée des comptes clients, l'annulation des commandes et le dépôt des avis vérifiés.

* **`p_creer_utilisateur`** : Contrôle l'unicité de l'adresse e-mail avant d'insérer un nouveau compte client avec les valeurs par défaut (`CLIENT`, 0 point) et renvoie l'identifiant généré.  
  *[Voir le code de la procédure dans l'annexe](#procédure-p_creer_utilisateur)*

* **`p_annuler_commande`** : Vérifie l'existence et l'état de la commande, recrédite le stock des produits associés (`estDispo = 1`), puis passe son statut à `'Refusé'`.  
  *[Voir le code de la procédure dans l'annexe](#procédure-p_annuler_commande)*

* **`p_ajouter_avis`** : Contrôle que la note est comprise entre 1 et 5, que le client possède bien une commande validée pour ce produit et qu'il n'a pas encore publié d'avis, avant de l'enregistrer en attente de modération.  
  *[Voir le code de la procédure dans l'annexe](#procédure-p_ajouter_avis)*

---

## 4. Les Tests de validation

Cette troisième partie regroupe l'ensemble des scénarios de tests exécutés pour vérifier les cas nominaux ainsi que le rejet des opérations invalides (`SIGNAL SQLSTATE '45000'`).

* **0. Préparation :** Crée une catégorie (`CatTest`), une sous-catégorie (`SousCatTest`) et un produit de test (`AstreTest` avec un stock initial de 2) afin d'isoler les essais du catalogue principal.

```sql
-- 0. Préparation : création d'un produit de test indépendant (stock = 2, dispo = 1)
INSERT INTO Categories (nomCategorie) VALUES ('CatTest');
SET @id_cat = LAST_INSERT_ID();

INSERT INTO SousCategories (nomSousCategorie, idCategorie) VALUES ('SousCatTest', @id_cat);
SET @id_sous_cat = LAST_INSERT_ID();

INSERT INTO Produits (nomProduit, descriptionProduit, nomMarque, prixProduit, estDispo, stock, estPack, dateAjout, idSousCategorie)
VALUES ('AstreTest', 'Produit pour tester les triggers et procédures', 'MarqueTest01', 55.00, 1, 2, 0, NOW(), @id_sous_cat);
SET @id_prod = LAST_INSERT_ID();
```

* **Test 1 (`p_creer_utilisateur`) :** Valide la création d'un client test (`luna.test@mail.com`) et vérifie l'attribution automatique du rôle `'CLIENT'` et de 0 point de fidélité.

```sql
-- 1. Test p_creer_utilisateur
-- Attendu : role = 'CLIENT', pointFidelite = 0, et @id_user rempli
CALL p_creer_utilisateur('luna.test@mail.com', 'hash_mdp_123', 'Martin', 'Luna', @id_user);
SELECT idUtilisateur, email, role, pointFidelite FROM Utilisateurs WHERE idUtilisateur = @id_user;
```

* **Tests 2 et 3 (`t_a_i_LigneCommande`) :** Simule l'achat des 2 derniers exemplaires du produit test dans une commande et confirme que son stock passe à 0 et `estDispo` à 0.

```sql
-- 2. Création d'une commande 'En attente' de 110 €
INSERT INTO Commandes (dateCommande, statutCommande, totalCommande, adresseLivraison, fraisLivraison, idUtilisateur)
VALUES (NOW(), 'En attente', 110.00, '12 rue des Étoiles, 31000 Toulouse', 5.00, @id_user);
SET @id_cmd = LAST_INSERT_ID();

-- 3. Test Trigger 1 (t_a_i_LigneCommande) : achat des 2 exemplaires restants
-- Attendu : stock passe de 2 à 0, estDispo passe de 1 à 0
INSERT INTO LigneCommande (idCommande, idProduit, prixUnitaireAchat, nbProduit)
VALUES (@id_cmd, @id_prod, 55.00, 2);
SELECT idProduit, nomProduit, stock, estDispo FROM Produits WHERE idProduit = @id_prod;
```

* **Tests 4 et 4 bis (`t_a_u_Commandes`) :** Vérifie le gain de 11 points de fidélité lors du passage de la commande de 110 € au statut `'Validé'`, puis s'assure que les points restent inchangés après modification de l'adresse de livraison.

```sql
-- 4. Test Trigger 2 (t_a_u_Commandes) : passage de la commande à 'Validé'
-- Attendu : pointFidelite passe de 0 à 11 (110 DIV 10)
UPDATE Commandes
SET statutCommande = 'Validé'
WHERE idCommande = @id_cmd;
SELECT idUtilisateur, pointFidelite FROM Utilisateurs WHERE idUtilisateur = @id_user;

-- 4 bis. Test anti-doublon du Trigger 2 : modification d'une commande déjà validée
-- Attendu : pointFidelite reste bloqué à 11 (ne passe pas à 22)
UPDATE Commandes
SET adresseLivraison = '99 avenue de la Lune, 31000 Toulouse'
WHERE idCommande = @id_cmd;
SELECT idUtilisateur, pointFidelite FROM Utilisateurs WHERE idUtilisateur = @id_user;
```

* **Test 5 (`p_ajouter_avis`) :** Contrôle qu'un client ayant une commande validée peut déposer un avis noté `5/5` et que celui-ci est bien enregistré au statut `'En attente'`.

```sql
-- 5. Test p_ajouter_avis (autorisé car la commande est 'Validé')
-- Attendu : avis créé avec statutModeration = 'En attente'
CALL p_ajouter_avis(@id_user, @id_prod, 5, 'Superbe produit, certificat reçu rapidement !');
SELECT idAvis, note, statutModeration, commentaire FROM Avis WHERE idUtilisateur = @id_user;
```

* **Test 6 (`p_annuler_commande`) :** Valide le passage de la commande au statut `'Refusé'` ainsi que la remise en stock automatique des 2 unités (`estDispo = 1`).

```sql
-- 6. Test p_annuler_commande
-- Attendu : statutCommande = 'Refusé', stock revient à 2 et estDispo revient à 1
CALL p_annuler_commande(@id_cmd);
SELECT idCommande, statutCommande FROM Commandes WHERE idCommande = @id_cmd;
SELECT idProduit, nomProduit, stock, estDispo FROM Produits WHERE idProduit = @id_prod;
```

* **Tests des cas d'erreur :** Vérifie que le SGBD bloque bien les 6 anomalies prévues : e-mail déjà utilisé, stock insuffisant (10 unités demandées pour 2 en stock), note invalide (6), avis sans achat validé, commande déjà annulée et commande introuvable (`999999`).

```sql
-- Tests des cas d'erreur

-- Attendu : Erreur : cette adresse e-mail est déjà utilisée.
CALL p_creer_utilisateur('luna.test@mail.com', 'autre_hash', 'Dupont', 'Paul', @id);

-- Attendu : Erreur : stock insuffisant pour ce produit.
SET @id_user = (SELECT idUtilisateur FROM Utilisateurs WHERE email = 'luna.test@mail.com');
SET @id_prod = (SELECT idProduit FROM Produits WHERE nomProduit = 'AstreTest');

-- On crée une nouvelle commande pour éviter une erreur de clé primaire sur LigneCommande
INSERT INTO Commandes (dateCommande, statutCommande, totalCommande, adresseLivraison, fraisLivraison, idUtilisateur)
VALUES (NOW(), 'En attente', 550.00, '12 rue des Étoiles', 5.00, @id_user);

-- Stock actuel = 2, on demande 10 -> bloqué par le trigger
INSERT INTO LigneCommande (idCommande, idProduit, prixUnitaireAchat, nbProduit)
VALUES (LAST_INSERT_ID(), @id_prod, 55.00, 10);

-- Attendu : Erreur : la note doit être comprise entre 1 et 5.
SET @id_user = (SELECT idUtilisateur FROM Utilisateurs WHERE email = 'luna.test@mail.com');
SET @id_prod = (SELECT idProduit FROM Produits WHERE nomProduit = 'AstreTest');
CALL p_ajouter_avis(@id_user, @id_prod, 6, 'Note invalide');

-- Attendu : Erreur : vous devez avoir acheté ce produit pour laisser un avis.
SET @id_user = (SELECT idUtilisateur FROM Utilisateurs WHERE email = 'luna.test@mail.com');
SET @id_prod = (SELECT idProduit FROM Produits WHERE nomProduit = 'AstreTest');
CALL p_ajouter_avis(@id_user, @id_prod, 4, 'Test sans achat validé');

-- Attendu : Erreur : cette commande est déjà annulée.
SET @id_cmd = (SELECT MIN(idCommande) FROM Commandes WHERE idUtilisateur = (SELECT idUtilisateur FROM Utilisateurs WHERE email = 'luna.test@mail.com'));
CALL p_annuler_commande(@id_cmd);

-- Attendu : Erreur : commande introuvable.
CALL p_annuler_commande(999999);
```

* **Nettoyage :** Supprime toutes les données temporaires générées durant le script afin de laisser la base dans un état propre.

```sql
SET @id_user = (SELECT idUtilisateur FROM Utilisateurs WHERE email = 'luna.test@mail.com');
DELETE FROM Avis WHERE idUtilisateur = @id_user;
DELETE FROM LigneCommande WHERE idCommande IN (SELECT idCommande FROM Commandes WHERE idUtilisateur = @id_user);
DELETE FROM Commandes WHERE idUtilisateur = @id_user;
DELETE FROM Utilisateurs WHERE idUtilisateur = @id_user;
DELETE FROM Produits WHERE nomProduit = 'AstreTest';
DELETE FROM SousCategories WHERE nomSousCategorie = 'SousCatTest';
DELETE FROM Categories WHERE nomCategorie = 'CatTest';
```

---

## Annexe

### Code Trigger `t_a_i_LigneCommande`

```sql
-- Trigger 1 : Décrémente le stock et met à jour la disponibilité après l'ajout d'une ligne de commande
DELIMITER //

CREATE TRIGGER t_a_i_LigneCommande
AFTER INSERT ON LigneCommande
FOR EACH ROW
BEGIN
    DECLARE v_stock_actuel INT;
    DECLARE v_nouveau_stock INT;

    -- Récupère le stock actuel du produit commandé
    SELECT stock INTO v_stock_actuel
    FROM Produits
    WHERE idProduit = NEW.idProduit;

    -- Bloque l'insertion si le stock est insuffisant
    IF v_stock_actuel < NEW.nbProduit THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Erreur : stock insuffisant pour ce produit.';
    END IF;

    -- Calcule et applique le nouveau stock (passe en indisponible s'il atteint 0)
    SET v_nouveau_stock = v_stock_actuel - NEW.nbProduit;

    IF v_nouveau_stock = 0 THEN
        UPDATE Produits
        SET stock = 0, estDispo = 0
        WHERE idProduit = NEW.idProduit;
    ELSE
        UPDATE Produits
        SET stock = v_nouveau_stock
        WHERE idProduit = NEW.idProduit;
    END IF;
END //

DELIMITER ;
```

---

### Code Trigger `t_a_u_Commandes`

```sql
-- Trigger 2 : Crédite les points de fidélité du client lorsqu'une commande est validée
DELIMITER //

CREATE TRIGGER t_a_u_Commandes
AFTER UPDATE ON Commandes
FOR EACH ROW
BEGIN
    DECLARE v_points_gagnes INT;

    -- Vérifie que la commande vient tout juste de passer au statut 'Validé'
    IF OLD.statutCommande <> 'Validé' AND NEW.statutCommande = 'Validé' THEN
        -- 1 point par tranche complète de 10 €
        SET v_points_gagnes = NEW.totalCommande DIV 10;

        -- Ajoute les points au compte de l'utilisateur
        IF v_points_gagnes > 0 THEN
            UPDATE Utilisateurs
            SET pointFidelite = pointFidelite + v_points_gagnes
            WHERE idUtilisateur = NEW.idUtilisateur;
        END IF;
    END IF;
END //

DELIMITER ;
```

---

### Procédure `p_creer_utilisateur`

```sql
-- Procédure 1 : Crée un nouveau client en vérifiant l'unicité de l'email
DELIMITER //

CREATE PROCEDURE p_creer_utilisateur (
    IN p_email VARCHAR(150),
    IN p_mdp VARCHAR(255),
    IN p_nom VARCHAR(100),
    IN p_prenom VARCHAR(100),
    OUT p_id_cree INT
)
BEGIN
    DECLARE v_existe INT;

    -- Vérifie si l'adresse e-mail est déjà utilisée
    SELECT COUNT(*) INTO v_existe
    FROM Utilisateurs
    WHERE email = p_email;

    IF v_existe > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Erreur : cette adresse e-mail est déjà utilisée.';
    END IF;

    -- Insère l'utilisateur avec les valeurs par défaut sécurisées
    INSERT INTO Utilisateurs (email, mdp, nom, prenom, role, dateInscription, pointFidelite)
    VALUES (p_email, p_mdp, p_nom, p_prenom, 'CLIENT', NOW(), 0);

    -- Renvoie l'ID généré dans le paramètre de sortie
    SET p_id_cree = LAST_INSERT_ID();
END //

DELIMITER ;
```

---

### Procédure `p_annuler_commande`

```sql
-- Procédure 2 : Annule une commande et remet ses produits en stock
DELIMITER //

CREATE PROCEDURE p_annuler_commande (IN p_idCommande INT)
BEGIN
    DECLARE v_statut VARCHAR(30) DEFAULT NULL;

    -- Récupère le statut actuel de la commande
    SELECT statutCommande INTO v_statut
    FROM Commandes
    WHERE idCommande = p_idCommande;

    -- Vérifie que la commande existe et n'est pas déjà annulée
    IF v_statut IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Erreur : commande introuvable.';
    END IF;

    IF v_statut = 'Refusé' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Erreur : cette commande est déjà annulée.';
    END IF;

    -- Recrédite le stock et repasse en disponible les produits de la commande
    UPDATE Produits p, LigneCommande lc
    SET p.stock = p.stock + lc.nbProduit, p.estDispo = 1
    WHERE p.idProduit = lc.idProduit
      AND lc.idCommande = p_idCommande;

    -- Passe le statut de la commande à 'Refusé'
    UPDATE Commandes
    SET statutCommande = 'Refusé'
    WHERE idCommande = p_idCommande;
END //

DELIMITER ;
```

---

### Procédure `p_ajouter_avis`

```sql
-- Procédure 3 : Ajoute un avis uniquement si le client a acheté le produit
DELIMITER //

CREATE PROCEDURE p_ajouter_avis (
    IN p_idUtilisateur INT,
    IN p_idProduit INT,
    IN p_note INT,
    IN p_commentaire TEXT
)
BEGIN
    DECLARE v_a_achete INT;
    DECLARE v_deja_avis INT;

    -- Vérifie que la note est entre 1 et 5
    IF p_note < 1 OR p_note > 5 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Erreur : la note doit être comprise entre 1 et 5.';
    END IF;

    -- Vérifie que le client a bien une commande validée contenant ce produit
    SELECT COUNT(*) INTO v_a_achete
    FROM Commandes c
    INNER JOIN LigneCommande lc ON c.idCommande = lc.idCommande
    WHERE c.idUtilisateur = p_idUtilisateur
      AND lc.idProduit = p_idProduit
      AND c.statutCommande = 'Validé';

    IF v_a_achete = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Erreur : vous devez avoir acheté ce produit pour laisser un avis.';
    END IF;

    -- Vérifie qu'un avis n'existe pas déjà pour ce duo utilisateur / produit
    SELECT COUNT(*) INTO v_deja_avis
    FROM Avis
    WHERE idUtilisateur = p_idUtilisateur
      AND idProduit = p_idProduit;

    IF v_deja_avis > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Erreur : vous avez déjà laissé un avis sur ce produit.';
    END IF;

    -- Insère l'avis en attente de modération
    INSERT INTO Avis (commentaire, note, dateAvis, statutModeration, idUtilisateur, idProduit)
    VALUES (p_commentaire, p_note, NOW(), 'En attente', p_idUtilisateur, p_idProduit);
END //

DELIMITER ;
```
