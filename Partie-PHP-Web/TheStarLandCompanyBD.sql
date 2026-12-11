CREATE DATABASE IF NOT EXISTS TheStarLandCompanyBD;

USE TheStarLandCompanyBD;

DROP TABLE IF EXISTS ImagesAvis;
DROP TABLE IF EXISTS ImagesProduits;
DROP TABLE IF EXISTS Certificats;
DROP TABLE IF EXISTS Paiements;
DROP TABLE IF EXISTS MoyensPaiement;
DROP TABLE IF EXISTS LigneCommande;
DROP TABLE IF EXISTS Commandes;
DROP TABLE IF EXISTS Avis;
DROP TABLE IF EXISTS CompositionPack;
DROP TABLE IF EXISTS Produits;
DROP TABLE IF EXISTS Promotions;
DROP TABLE IF EXISTS SousCategories;
DROP TABLE IF EXISTS Categories;
DROP TABLE IF EXISTS Utilisateurs;


CREATE TABLE Utilisateurs (
    idUtilisateur INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    mdp VARCHAR(255) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    adresse VARCHAR(255),
    role VARCHAR(30) NOT NULL DEFAULT 'CLIENT',
    dateInscription DATETIME NOT NULL,
    telephone VARCHAR(20),
    dateNaissance DATE,
    pointFidelite INT NOT NULL DEFAULT 0,

    CONSTRAINT chk_user_role CHECK(role IN ('CLIENT', 'ADMIN')),
    CONSTRAINT chk_user_points CHECK(pointFidelite >= 0)
);


CREATE TABLE Categories (
    idCategorie INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nomCategorie VARCHAR(100) NOT NULL UNIQUE
);


CREATE TABLE SousCategories (
    idSousCategorie INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nomSousCategorie VARCHAR(100) NOT NULL,
    idCategorie INT NOT NULL,

    CONSTRAINT uq_souscat_nom UNIQUE(nomSousCategorie, idCategorie),
    CONSTRAINT fk_souscat_categorie FOREIGN KEY (idCategorie) REFERENCES Categories(idCategorie)
    ON DELETE RESTRICT ON UPDATE CASCADE
);


CREATE TABLE Promotions (
    idPromo INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nomPromo VARCHAR(100) NOT NULL,
    pourcentage DECIMAL(5, 2) NOT NULL,
    dateDebut DATE NOT NULL,
    dateFin DATE NOT NULL,

    CONSTRAINT chk_promo_pourcentage CHECK(pourcentage > 0 AND pourcentage <= 100),
    CONSTRAINT chk_promo_dates CHECK(dateFin >= dateDebut)
);


CREATE TABLE Produits (
    idProduit INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nomProduit VARCHAR(150) NOT NULL,
    descriptionProduit TEXT NOT NULL,
    surfaceProduit DECIMAL(12, 2),
    prixProduit DECIMAL(10, 2) NOT NULL,
    estDispo BOOLEAN NOT NULL DEFAULT TRUE,
    stock INT NOT NULL DEFAULT 1,
    estPack BOOLEAN NOT NULL DEFAULT FALSE,
    dateAjout DATETIME NOT NULL,
    nomMarque VARCHAR(100),
    idSousCategorie INT NOT NULL,
    idPromo INT,

    CONSTRAINT chk_produit_prix CHECK(prixProduit >= 0),
    CONSTRAINT chk_produit_stock CHECK(stock >= 0),
    CONSTRAINT fk_produit_souscat FOREIGN KEY (idSousCategorie) REFERENCES SousCategories(idSousCategorie)
    ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_produit_promo FOREIGN KEY (idPromo) REFERENCES Promotions(idPromo)
    ON DELETE SET NULL ON UPDATE CASCADE
);


CREATE TABLE CompositionPack (
    idPack INT NOT NULL,
    idProduit INT NOT NULL,

    PRIMARY KEY (idPack, idProduit),
    CONSTRAINT chk_compo_pack CHECK(idPack <> idProduit),
    CONSTRAINT fk_compo_pack FOREIGN KEY (idPack) REFERENCES Produits(idProduit)
    ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_compo_produit FOREIGN KEY (idProduit) REFERENCES Produits(idProduit)
    ON DELETE CASCADE ON UPDATE CASCADE
);


CREATE TABLE ImagesProduits (
    idImageProduit INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    urlImage VARCHAR(255) NOT NULL,
    estPrincipale BOOLEAN NOT NULL DEFAULT FALSE,
    idProduit INT NOT NULL,

    CONSTRAINT fk_imgprod_produit FOREIGN KEY (idProduit) REFERENCES Produits(idProduit)
    ON DELETE CASCADE ON UPDATE CASCADE
);


CREATE TABLE Avis (
    idAvis INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    commentaire TEXT NOT NULL,
    note DECIMAL(1) NOT NULL,
    dateAvis DATETIME NOT NULL,
    statutModeration VARCHAR(30) NOT NULL DEFAULT 'En attente',
    idUtilisateur INT NOT NULL,
    idProduit INT NOT NULL,

    CONSTRAINT chk_avis_note CHECK(note BETWEEN 1 AND 5),
    CONSTRAINT chk_avis_statut CHECK(statutModeration IN ('En attente', 'Validé', 'Refusé')),
    CONSTRAINT uq_avis_client_produit UNIQUE(idUtilisateur, idProduit),
    CONSTRAINT fk_avis_utilisateur FOREIGN KEY (idUtilisateur) REFERENCES Utilisateurs(idUtilisateur)
    ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_avis_produit FOREIGN KEY (idProduit) REFERENCES Produits(idProduit)
    ON DELETE CASCADE ON UPDATE CASCADE
);


CREATE TABLE ImagesAvis (
    idImageAvis INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    urlImage VARCHAR(255) NOT NULL,
    idAvis INT NOT NULL,
    CONSTRAINT fk_imgavis_avis FOREIGN KEY (idAvis) REFERENCES Avis(idAvis)
    ON DELETE CASCADE ON UPDATE CASCADE
);


CREATE TABLE Commandes (
    idCommande INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    dateCommande DATETIME NOT NULL,
    statutCommande VARCHAR(30) NOT NULL DEFAULT 'En attente',
    totalCommande DECIMAL(10, 2) NOT NULL,
    adresseLivraison VARCHAR(255) NOT NULL,
    fraisLivraison DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    idUtilisateur INT NOT NULL,

    CONSTRAINT chk_commande_statut CHECK(statutCommande IN ('En attente', 'Payée', 'Livrée', 'Annulée')),
    CONSTRAINT chk_commande_total CHECK(totalCommande >= 0),
    CONSTRAINT chk_commande_frais CHECK(fraisLivraison >= 0),
    CONSTRAINT fk_commande_utilisateur FOREIGN KEY (idUtilisateur) REFERENCES Utilisateurs(idUtilisateur)
    ON DELETE RESTRICT ON UPDATE CASCADE
);


CREATE TABLE LigneCommande (
    idCommande INT NOT NULL,
    idProduit INT NOT NULL,
    prixUnitaireAchat DECIMAL(10, 2) NOT NULL,
    nbProduit INT NOT NULL DEFAULT 1,

    PRIMARY KEY (idCommande, idProduit),
    CONSTRAINT chk_ligne_prix CHECK(prixUnitaireAchat >= 0),
    CONSTRAINT chk_ligne_nb CHECK(nbProduit > 0),
    CONSTRAINT fk_ligne_commande FOREIGN KEY (idCommande) REFERENCES Commandes(idCommande)
    ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ligne_produit FOREIGN KEY (idProduit) REFERENCES Produits(idProduit)
    ON DELETE RESTRICT ON UPDATE CASCADE
);


CREATE TABLE MoyensPaiement (
    idMoyenPaiement INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    typePaiement VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE Paiements (
    idPaiement INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    montant DECIMAL(10, 2) NOT NULL,
    datePaiement DATETIME NOT NULL,
    statutPaiement VARCHAR(30) NOT NULL DEFAULT 'En attente',
    refTransaction VARCHAR(100),
    idCommande INT NOT NULL,
    idMoyenPaiement INT NOT NULL,

    CONSTRAINT chk_paiement_montant CHECK(montant >= 0),
    CONSTRAINT chk_paiement_statut CHECK(statutPaiement IN ('En attente', 'Réussi', 'Échoué')),
    CONSTRAINT fk_paiement_commande FOREIGN KEY (idCommande) REFERENCES Commandes(idCommande)
    ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_paiement_moyen FOREIGN KEY (idMoyenPaiement) REFERENCES MoyensPaiement(idMoyenPaiement)
    ON DELETE RESTRICT ON UPDATE CASCADE
);


CREATE TABLE Certificats (
    idCertificat INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    numeroUnique VARCHAR(100) NOT NULL UNIQUE,
    dateEmission DATETIME NOT NULL,
    urlPdf VARCHAR(255) NOT NULL,
    idCommande INT NOT NULL,
    idProduit INT NOT NULL,

    CONSTRAINT uq_certificat_ligne UNIQUE(idCommande, idProduit),
    CONSTRAINT fk_certificat_ligne FOREIGN KEY (idCommande, idProduit) REFERENCES LigneCommande(idCommande, idProduit)
    ON DELETE CASCADE ON UPDATE CASCADE
);


-- Décrémente le stock et met à jour la disponibilité après l'ajout d'une ligne de commande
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
END;/


-- Donne les points de fidélité du client lorsqu'une commande est validée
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
END;/



-- 1. Créer une commande pour l'utilisateur 1
INSERT INTO Commandes (dateCommande, statutCommande, totalCommande, adresseLivraison, fraisLivraison, idUtilisateur)
VALUES (NOW(), 'En attente', 110.00, '12 rue des Étoiles, 31000 Toulouse', 5.00, 1);

-- Stocker l'ID de la commande créée dans une variable SQL
SET @id_nouvelle_commande = LAST_INSERT_ID();

-- 2. Insérer une ligne de commande (déclenche t_a_i_LigneCommande)
INSERT INTO LigneCommande (idCommande, idProduit, prixUnitaireAchat, nbProduit)
VALUES (@id_nouvelle_commande, 1, 55.00, 2);

SELECT idProduit, stock, estDispo FROM Produits WHERE idProduit = 1;
SELECT idCommande, totalCommande, statutCommande FROM Commandes WHERE idCommande = @id_nouvelle_commande;

-- 3. Valider la commande (déclenche t_a_u_Commandes)
UPDATE Commandes
SET statutCommande = 'Validé'
WHERE idCommande = @id_nouvelle_commande;

SELECT idUtilisateur, pointFidelite FROM Utilisateurs WHERE idUtilisateur = 1;
