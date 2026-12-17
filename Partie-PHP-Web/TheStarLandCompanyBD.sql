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

-- 1. UTILISATEURS

INSERT INTO Utilisateurs (email, mdp, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite)
VALUES ('tristan@starland.com', '2y10$exempleHashMotDePasseAdmin1', 'Emile-Chataing', 'Tristan', '12 Avenue de l''Espace, Toulouse', 'ADMIN', '2026-10-01 09:00:00', '0601020304', '2004-05-14', 500);

INSERT INTO Utilisateurs (email, mdp, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite)
VALUES ('smail@starland.com', '2y10$exempleHashMotDePasseAdmin2', 'Ouakli', 'Smail', '14 Rue des Étoiles, Toulouse', 'ADMIN', '2026-10-01 09:05:00', '0605060708', '2004-08-22', 500);

INSERT INTO Utilisateurs (email, mdp, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite)
VALUES ('arnold@starland.com', '2y10$exempleHashMotDePasseAdmin3', 'Nkounkou', 'Arnold', '8 Boulevard Galilée, Toulouse', 'ADMIN', '2026-10-01 09:10:00', '0609101112', '2004-02-11', 500);

INSERT INTO Utilisateurs (email, mdp, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite)
VALUES ('nino@starland.com', '2y10$exempleHashMotDePasseAdmin4', 'Galéa', 'Nino', '22 Impasse Apollo, Toulouse', 'ADMIN', '2026-10-01 09:15:00', '0613141516', '2004-11-30', 500);

INSERT INTO Utilisateurs (email, mdp, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite)
VALUES ('luca.astro@gmail.com', '2y10$exempleHashMotDePasseClient1', 'Moreau', 'Luca', '45 Rue de la République, Lyon', 'CLIENT', '2026-10-15 14:20:00', '0781828384', '1998-07-19', 120);

INSERT INTO Utilisateurs (email, mdp, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite)
VALUES ('wail.cosmos@gmail.com', '2y10$exempleHashMotDePasseClient2', 'Benali', 'Wail', '9 Place du Capitole, Toulouse', 'CLIENT', '2026-10-18 18:45:00', '0785868788', '2001-03-04', 50);


-- 2. CATEGORIES

INSERT INTO Categories (nomCategorie)
VALUES ('Parcelles');

INSERT INTO Categories (nomCategorie)
VALUES ('Bases & Objets spatiaux');

INSERT INTO Categories (nomCategorie)
VALUES ('Astronautes');

INSERT INTO Categories (nomCategorie)
VALUES ('Packs');


-- SOUS-CATEGORIES

INSERT INTO SousCategories (nomSousCategorie, idCategorie)
VALUES ('Parcelles Lune', 1);

INSERT INTO SousCategories (nomSousCategorie, idCategorie)
VALUES ('Parcelles Mars', 1);

INSERT INTO SousCategories (nomSousCategorie, idCategorie)
VALUES ('Bases spatiales', 2);

INSERT INTO SousCategories (nomSousCategorie, idCategorie)
VALUES ('Passerelles', 2);

INSERT INTO SousCategories (nomSousCategorie, idCategorie)
VALUES ('Satellites d''observation', 2);

INSERT INTO SousCategories (nomSousCategorie, idCategorie)
VALUES ('Combinaisons spatiales', 3);

INSERT INTO SousCategories (nomSousCategorie, idCategorie)
VALUES ('Casques et visières', 3);

INSERT INTO SousCategories (nomSousCategorie, idCategorie)
VALUES ('Packs Mission', 4);


-- 3. PROMOTIONS

INSERT INTO Promotions (nomPromo, pourcentage, dateDebut, dateFin)
VALUES ('Conquête Martienne', 15.00, '2026-11-01', '2026-12-31');

INSERT INTO Promotions (nomPromo, pourcentage, dateDebut, dateFin)
VALUES ('Premiers Colons Lunaires', 10.00, '2026-12-01', '2027-01-31');

INSERT INTO Promotions (nomPromo, pourcentage, dateDebut, dateFin)
VALUES ('Offre Équipement EVA', 20.00, '2026-11-15', '2026-12-25');


-- 4. PRODUITS

-- PARCELLES LUNE

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Parcelle Mer de la Tranquillité (2 ha)', 'Terrain historique situé dans la célèbre Mare Tranquillitatis. Sol plat idéal pour une première installation lunaire.', 2.00, 5000.00, TRUE, 15, FALSE, '2026-11-01 10:00:00', 'StarLand Lunar', 1, 2);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Parcelle Cratère Shackleton - Pôle Sud (5 ha)', 'Parcelle stratégique au bord du pôle Sud lunaire bénéficiant d''un ensoleillement quasi permanent et de réserves de glace proches.', 5.00, 14500.00, TRUE, 8, FALSE, '2026-11-02 11:00:00', 'StarLand Lunar', 1, NULL);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Parcelle Océan des Tempêtes (10 ha)', 'Vaste étendue basaltique dans Oceanus Procellarum, parfaite pour déployer un complexe industriel ou un spatioport.', 10.00, 24000.00, TRUE, 5, FALSE, '2026-11-03 14:30:00', 'StarLand Lunar', 1, NULL);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Parcelle Vallée Taurus-Littrow (1 ha)', 'Terrain d''exception niché entre de hauts massifs montagneux lunaires, offrant un panorama géologique unique.', 1.00, 3500.00, TRUE, 20, FALSE, '2026-11-04 09:15:00', 'StarLand Lunar', 1, 2);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Parcelle Monts Apennins - Vue Terre (3 ha)', 'Parcelle rare sur les crêtes lunaires avec vue directe et permanente sur le croissant terrestre. Victime de son succès.', 3.00, 9800.00, FALSE, 0, FALSE, '2026-11-05 16:00:00', 'StarLand Lunar', 1, NULL);


-- PARCELLES MARS

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Parcelle Olympus Mons - Flanc Sud (5 ha)', 'Terrain situé au pied du plus grand volcan du système solaire. Relief spectaculaire et sous-sol riche en minéraux.', 5.00, 16000.00, TRUE, 10, FALSE, '2026-11-06 10:20:00', 'Ares Estate', 2, 1);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Parcelle Cratère Jezero (2 ha)', 'Ancien delta fluvial martien très prisé par les exobiologistes. Terrain stable prêt à accueillir un module d''habitation.', 2.00, 6000.00, TRUE, 12, FALSE, '2026-11-07 12:00:00', 'Ares Estate', 2, NULL);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Parcelle Valles Marineris - Balcon du Canyon (8 ha)', 'Parcelle vertigineuse surplombant le plus grand canyon de Mars de plus de 7 km de profondeur.', 8.00, 22500.00, TRUE, 4, FALSE, '2026-11-08 15:40:00', 'Ares Estate', 2, 1);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Parcelle Arcadia Planitia (15 ha)', 'Immense plaine des latitudes moyennes abritant d''importantes nappes de glace souterraine facilement exploitables.', 15.00, 38000.00, TRUE, 3, FALSE, '2026-11-09 17:10:00', 'Ares Estate', 2, NULL);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Parcelle Elysium Planitia (3 ha)', 'Plaine volcanique calme et dégagée, recommandée pour les atterrissages de cargos lourds.', 3.00, 8900.00, TRUE, 9, FALSE, '2026-11-10 08:50:00', 'Ares Estate', 2, NULL);


-- BASES SPATIALES ET INFRASTRUCTURES

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Base Lunaire Artemis-One', 'Dôme pressurisé modulaire pour 6 astronautes avec bouclier anti-micrométéorites, panneaux solaires orientables et serre.', 450.00, 90000.00, TRUE, 3, FALSE, '2026-11-11 11:00:00', 'OrbitalHab', 3, NULL);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Base Martienne Ares-Alpha', 'Complexe résidentiel et scientifique autonome conçu pour résister aux tempêtes de poussière martiennes. Capacité 10 colons.', 820.00, 185000.00, TRUE, 2, FALSE, '2026-11-12 13:25:00', 'MarsTech Industries', 3, 1);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Avant-Poste Sélénite Tycho-4', 'Station avancée compacte pour 2 chercheurs équipée d''un laboratoire d''analyse de régolithe et d''un sas double.', 180.00, 54000.00, TRUE, 5, FALSE, '2026-11-13 14:00:00', 'OrbitalHab', 3, NULL);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Biosphère Martienne Chryse-Dome', 'Serre géodésique pressurisée produisant oxygène, eau recyclée et cultures hydroponiques pour colonie permanente.', 600.00, 120000.00, TRUE, 2, FALSE, '2026-11-14 10:10:00', 'BioCosmos', 3, NULL);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Passerelle Pressurisée Courte (50m)', 'Tunnel flexible pressurisé permettant de relier en toute sécurité deux modules de base spatiale ou deux parcelles voisines.', 100.00, 15000.00, TRUE, 10, FALSE, '2026-11-15 16:30:00', 'OrbitalHab', 4, NULL);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Satellite d''Observation Martien Phobos-Eye', 'Micro-satellite en orbite basse martienne offrant une surveillance vidéo HD continue de vos parcelles et installations.', NULL, 60000.00, TRUE, 4, FALSE, '2026-11-16 09:45:00', 'DeepSpace Optics', 5, NULL);


-- COMBINAISONS ET CASQUES

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Combinaison EVA Lunaire "Séléné Mk-IV"', 'Combinaison extravéhiculaire renforcée contre le régolithe abrasif. Autonomie 8h, articulations motorisées et régulation thermique.', NULL, 12500.00, TRUE, 14, FALSE, '2026-11-17 11:20:00', 'AstroWear', 6, 3);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Combinaison Martienne "Ares-Vanguard Pro"', 'Combinaison allégée à contre-pression mécanique conçue pour la gravité martienne. Résiste de -120°C à +30°C.', NULL, 16800.00, TRUE, 10, FALSE, '2026-11-18 15:00:00', 'MarsTech Industries', 6, 3);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Combinaison d''Entraînement "Nova-Trainer"', 'Combinaison pressurisée légère idéale pour les vols suborbitaux, l''entraînement en piscine neutre et les transferts en navette.', NULL, 4200.00, TRUE, 25, FALSE, '2026-11-19 10:05:00', 'AstroWear', 6, NULL);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Casque Extravéhiculaire Visière Dorée "Helios-X"', 'Casque haute résistance avec double visière filtrante plaquée or contre les radiations solaires et affichage tête haute (HUD).', NULL, 3400.00, TRUE, 18, FALSE, '2026-11-20 14:15:00', 'AstroWear', 7, 3);


-- PACKS

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Pack Colonie Lunaire', 'L''offre tout-en-un pour démarrer votre présence sur la Lune : 1 Parcelle Mer de la Tranquillité (2 ha) + 1 Base Artemis-One + 1 Passerelle Pressurisée.', 2.00, 95000.00, TRUE, 3, TRUE, '2026-11-21 12:00:00', 'The Star Land Company', 8, NULL);

INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
VALUES ('Pack Pionnier Martien', 'Équipement complet de l''explorateur sur Mars : 1 Parcelle Cratère Jezero (2 ha) + 1 Combinaison Ares-Vanguard Pro + 1 Casque Helios-X.', 2.00, 22900.00, TRUE, 5, TRUE, '2026-11-22 12:30:00', 'The Star Land Company', 8, NULL);


-- 5. COMPOSITION DES PACKS

INSERT INTO CompositionPack (idPack, idProduit)
VALUES (21, 1);

INSERT INTO CompositionPack (idPack, idProduit)
VALUES (21, 11);

INSERT INTO CompositionPack (idPack, idProduit)
VALUES (21, 15);

INSERT INTO CompositionPack (idPack, idProduit)
VALUES (22, 7);

INSERT INTO CompositionPack (idPack, idProduit)
VALUES (22, 18);

INSERT INTO CompositionPack (idPack, idProduit)
VALUES (22, 20);


-- 6. MOYENS DE PAIEMENT

INSERT INTO MoyensPaiement (typePaiement)
VALUES ('Carte Bancaire');

INSERT INTO MoyensPaiement (typePaiement)
VALUES ('PayPal');

USE TheStarLandCompanyBD;

-- Parcelles lunaires
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-mer-de-la-tranquillite-1.jpeg', TRUE, 1);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-mer-de-la-tranquillite-2.jpeg', FALSE, 1);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-cratere-shackleton-1.jpeg', TRUE, 2);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-cratere-shackleton-2.jpeg', FALSE, 2);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-ocean-des-tempetes-1.jpeg', TRUE, 3);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-ocean-des-tempetes-2.jpeg', FALSE, 3);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-vallee-taurus-littrow-1.jpeg', TRUE, 4);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-vallee-taurus-littrow-2.jpeg', FALSE, 4);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-monts-apennins-1.jpeg', TRUE, 5);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-monts-apennins-2.jpeg', FALSE, 5);

-- Parcelles martiennes
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-olympus-mons-1.jpeg', TRUE, 6);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-olympus-mons-2.jpeg', FALSE, 6);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-cratere-jezero-1.jpeg', TRUE, 7);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-cratere-jezero-2.jpeg', FALSE, 7);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-valles-marineris-1.jpeg', TRUE, 8);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-valles-marineris-2.jpeg', FALSE, 8);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-arcadia-planitia-1.jpeg', TRUE, 9);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-arcadia-planitia-2.jpeg', FALSE, 9);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-elysium-planitia-1.jpeg', TRUE, 10);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/parcelle-elysium-planitia-2.jpeg', FALSE, 10);

-- Bases et infrastructures
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/base-lunaire-artemis-one-1.jpeg', TRUE, 11);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/base-lunaire-artemis-one-2.jpeg', FALSE, 11);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/base-martienne-ares-alpha-1.jpeg', TRUE, 12);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/base-martienne-ares-alpha-2.jpeg', FALSE, 12);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/avant-poste-selenite-tycho-4-1.jpeg', TRUE, 13);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/avant-poste-selenite-tycho-4-2.jpeg', FALSE, 13);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/biosphere-martienne-chryse-dome-1.jpeg', TRUE, 14);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/biosphere-martienne-chryse-dome-2.jpeg', FALSE, 14);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/passerelle-pressurisee-courte-1.jpeg', TRUE, 15);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/passerelle-pressurisee-courte-2.jpeg', FALSE, 15);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/satellite-phobos-eye-1.jpeg', TRUE, 16);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/satellite-phobos-eye-2.jpeg', FALSE, 16);

-- Combinaisons et casque
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/combinaison-lunaire-selene-mk-iv-1.jpeg', TRUE, 17);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/combinaison-lunaire-selene-mk-iv-2.jpeg', FALSE, 17);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/combinaison-martienne-ares-vanguard-pro-1.jpeg', TRUE, 18);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/combinaison-martienne-ares-vanguard-pro-2.jpeg', FALSE, 18);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/combinaison-entrainement-nova-trainer-1.jpeg', TRUE, 19);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/combinaison-entrainement-nova-trainer-2.jpeg', FALSE, 19);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/casque-helios-x-1.jpeg', TRUE, 20);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/casque-helios-x-2.jpeg', FALSE, 20);

-- Packs
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/pack-colonie-lunaire-1.jpeg', TRUE, 21);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/pack-colonie-lunaire-2.jpeg', FALSE, 21);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/pack-pionnier-martien-1.jpeg', TRUE, 22);
INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit) VALUES ('assets/images/pack-pionnier-martien-2.jpeg', FALSE, 22);


UPDATE Produits
SET stock = 0,
    estDispo = TRUE
WHERE nomProduit = 'Casque Extravéhiculaire Visière Dorée "Helios-X"';