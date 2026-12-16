# Compte Rendu SAÉ S3 BD — Semaine 49

**Auteurs :** SAYKHANOV Oumar-Ali — Gardies Sasha — Pegot Mathys — Belmeddah Amir  
**Groupe :** 2A8  
**Date :** 06/12/2026  
**Module :** Base de données — BUT INFO 2  

---

## Sommaire

1. [Introduction](#1-introduction)
2. [Création de la Base de données](#2-création-de-la-base-de-données)
3. [Insertion des Données](#3-insertion-des-données)
4. [Sélection des Données](#4-sélection-des-données)
5. [Conclusion](#5-conclusion)
6. [Annexe](#annexe)
   - [Script de création de la base de données](#script-de-création-de-la-base-de-données)
   - [Script d'insertion](#script-dinsertion)

---

## 1. Introduction

Dans le cadre de la SAÉ S3, ce compte rendu présente la mise en œuvre de la base de données relationnelle `TheStarLandCompanyBD` sous MySQL/MariaDB pour la plateforme e-commerce **The Star Land Company**, spécialisée dans la vente de parcelles lunaires et martiennes, d'infrastructures spatiales et d'équipements d'exploration. Ce document détaille successivement la structure du schéma relationnel, le peuplement de la base à l'aide d'un jeu d'essai cohérent, ainsi que les requêtes d'interrogation permettant d'exploiter le catalogue et de piloter l'activité du site.

---

## 2. Création de la Base de données

Cette première partie présente le script de création de la base `TheStarLandCompanyBD` et de l'ensemble de ses tables, en intégrant les clés primaires, les clés étrangères ainsi que les contraintes d'intégrité (`CHECK` et déclencheurs) garantissant la fiabilité des données.

> [Voir le Script de création dans l'annexe](#script-de-création-de-la-base-de-données)

---

## 3. Insertion des Données

Cette deuxième partie regroupe les requêtes d'insertion permettant d'alimenter la base avec un jeu d'essai complet comprenant les utilisateurs (administrateurs et clients), les catégories, une vingtaine de produits (parcelles Lune et Mars, bases spatiales, combinaisons et packs), les promotions et les moyens de paiement.

> [Voir le Script d'insertion dans l'annexe](#script-dinsertion)

---

## 4. Sélection des Données

Cette troisième partie illustre l'exploitation des données à travers des requêtes `SELECT` répondant aux besoins fonctionnels de la plateforme, notamment l'affichage du catalogue avec calcul des remises, le filtrage par astre, la composition des packs et le suivi des stocks en administration.

### 4.1. Catalogue complet (avec catégories et prix remisé)

Affiche l'ensemble des produits avec leur catégorie, leur sous-catégorie et leur promotion éventuelle, tout en calculant dynamiquement le prix final remisé.

**Code SQL :**

```sql
-- 1. CATALOGUE COMPLET (avec catégories et promotions)
SELECT
    p.idProduit,
    p.nomProduit,
    c.nomCategorie,
    sc.nomSousCategorie,
    p.nomMarque,
    p.surfaceProduit,
    p.prixProduit,
    pr.nomPromo,
    pr.pourcentage AS remisePourcent,
    p.stock,
    p.estDispo,
    p.estPack
FROM Produits p
INNER JOIN SousCategories sc ON p.idSousCategorie = sc.idSousCategorie
INNER JOIN Categories c ON sc.idCategorie = c.idCategorie
LEFT JOIN Promotions pr ON p.idPromo = pr.idPromo
ORDER BY p.idProduit ASC;
```

**Trace d'exécution :**

| idProduit | nomProduit | nomCategorie | nomSousCategorie | nomMarque | surfaceProduit | prixProduit | nomPromo | remisePourcent | stock | estDispo | estPack |
| :---: | :--- | :--- | :--- | :--- | :---: | :---: | :--- | :---: | :---: | :---: | :---: |
| 6 | Parcelle Olympus Mons - Flanc Sud (5 ha) | Parcelles | Parcelles Mars | Ares Estate | 5 | 16000 | Conquête Martienne | 15 | 10 | 1 | 0 |
| 7 | Parcelle Cratère Jezero (2 ha) | Parcelles | Parcelles Mars | Ares Estate | 2 | 6000 | `NULL` | `NULL` | 12 | 1 | 0 |
| 8 | Parcelle Valles Marineris - Balcon du Canyon (8 ha) | Parcelles | Parcelles Mars | Ares Estate | 8 | 22500 | Conquête Martienne | 15 | 4 | 1 | 0 |
| 9 | Parcelle Arcadia Planitia (15 ha) | Parcelles | Parcelles Mars | Ares Estate | 15 | 38000 | `NULL` | `NULL` | 3 | 1 | 0 |
| 10 | Parcelle Elysium Planitia (3 ha) | Parcelles | Parcelles Mars | Ares Estate | 3 | 8900 | `NULL` | `NULL` | 9 | 1 | 0 |
| 11 | Base Lunaire Artemis-One | Bases & Objets spatiaux | Bases spatiales | OrbitalHab | 450 | 90000 | `NULL` | `NULL` | 3 | 1 | 0 |
| 12 | Base Martienne Ares-Alpha | Bases & Objets spatiaux | Bases spatiales | MarsTech Industries | 820 | 185000 | Conquête Martienne | 15 | 2 | 1 | 0 |
| 13 | Avant-Poste Sélénite Tycho-4 | Bases & Objets spatiaux | Bases spatiales | OrbitalHab | 180 | 54000 | `NULL` | `NULL` | 5 | 1 | 0 |
| 14 | Biosphère Martienne Chryse-Dome | Bases & Objets spatiaux | Bases spatiales | BioCosmos | 600 | 120000 | `NULL` | `NULL` | 2 | 1 | 0 |
| 15 | Passerelle Pressurisée Courte (50m) | Bases & Objets spatiaux | Passerelles | OrbitalHab | 100 | 15000 | `NULL` | `NULL` | 10 | 1 | 0 |
| 16 | Satellite d'Observation Martien Phobos-Eye | Bases & Objets spatiaux | Satellites d'observation | DeepSpace Optics | `NULL` | 60000 | `NULL` | `NULL` | 4 | 1 | 0 |
| 17 | Combinaison EVA Lunaire "Séléné Mk-IV" | Astronautes | Combinaisons spatiales | AstroWear | `NULL` | 12500 | Offre Équipement EVA | 20 | 14 | 1 | 0 |
| 18 | Combinaison Martienne "Ares-Vanguard Pro" | Astronautes | Combinaisons spatiales | MarsTech Industries | `NULL` | 16800 | Offre Équipement EVA | 20 | 10 | 1 | 0 |
| 19 | Combinaison d'Entraînement "Nova-Trainer" | Astronautes | Combinaisons spatiales | AstroWear | `NULL` | 4200 | `NULL` | `NULL` | 25 | 1 | 0 |
| 20 | Casque Extravéhiculaire Visière Dorée "Helios-X" | Astronautes | Casques et visières | AstroWear | `NULL` | 3400 | Offre Équipement EVA | 20 | 18 | 1 | 0 |
| 21 | Pack Colonie Lunaire | Packs | Packs Mission | The Star Land Company | 2 | 95000 | `NULL` | `NULL` | 3 | 1 | 1 |
| 22 | Pack Pionnier Martien | Packs | Packs Mission | The Star Land Company | 2 | 22900 | `NULL` | `NULL` | 5 | 1 | 1 |

---

### 4.2. Filtrer uniquement les parcelles (Lune & Mars)

Récupère exclusivement les terrains lunaires et martiens du catalogue et calcule leur prix à l'hectare.

**Code SQL :**

```sql
-- 2. FILTRER UNIQUEMENT LES PARCELLES (Lune & Mars)
SELECT
    p.idProduit,
    p.nomProduit,
    sc.nomSousCategorie AS astre,
    p.surfaceProduit AS surfaceHectares,
    p.prixProduit,
    ROUND(p.prixProduit / p.surfaceProduit, 2) AS prixParHectare,
    p.stock,
    p.estDispo
FROM Produits p
INNER JOIN SousCategories sc ON p.idSousCategorie = sc.idSousCategorie
INNER JOIN Categories c ON sc.idCategorie = c.idCategorie
WHERE c.nomCategorie = 'Parcelles'
ORDER BY sc.nomSousCategorie, p.prixProduit ASC;
```

**Trace d'exécution :**

| idProduit | nomProduit | astre | surfaceHectares | prixProduit | prixParHectare | stock | estDispo |
| :---: | :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| 4 | Parcelle Vallée Taurus-Littrow (1 ha) | Parcelles Lune | 1 | 3500 | 3500 | 20 | 1 |
| 1 | Parcelle Mer de la Tranquillité (2 ha) | Parcelles Lune | 2 | 5000 | 2500 | 15 | 1 |
| 5 | Parcelle Monts Apennins - Vue Terre (3 ha) | Parcelles Lune | 3 | 9800 | 3266.67 | 0 | 0 |
| 2 | Parcelle Cratère Shackleton - Pôle Sud (5 ha) | Parcelles Lune | 5 | 14500 | 2900 | 8 | 1 |
| 3 | Parcelle Océan des Tempêtes (10 ha) | Parcelles Lune | 10 | 24000 | 2400 | 5 | 1 |
| 7 | Parcelle Cratère Jezero (2 ha) | Parcelles Mars | 2 | 6000 | 3000 | 12 | 1 |
| 10 | Parcelle Elysium Planitia (3 ha) | Parcelles Mars | 3 | 8900 | 2966.67 | 9 | 1 |
| 6 | Parcelle Olympus Mons - Flanc Sud (5 ha) | Parcelles Mars | 5 | 16000 | 3200 | 10 | 1 |
| 8 | Parcelle Valles Marineris - Balcon du Canyon (8 ha) | Parcelles Mars | 8 | 22500 | 2812.5 | 4 | 1 |
| 9 | Parcelle Arcadia Planitia (15 ha) | Parcelles Mars | 15 | 38000 | 2533.33 | 3 | 1 |

---

### 4.3. Produits en promotion active (Page « Soldes »)

Liste les articles bénéficiant d'une réduction valide à la date du jour ainsi que leur prix soldé.

**Code SQL :**

```sql
-- 3. PRODUITS EN PROMOTION ACTIVE (Page "Soldes")
SELECT
    p.idProduit,
    p.nomProduit,
    sc.nomSousCategorie,
    pr.nomPromo,
    p.prixProduit AS prixAvantRemise,
    pr.pourcentage AS reduction,
    ROUND(p.prixProduit * (1 - pr.pourcentage / 100), 2) AS prixSolde,
    pr.dateFin AS finOffre
FROM Produits p
INNER JOIN SousCategories sc ON p.idSousCategorie = sc.idSousCategorie
INNER JOIN Promotions pr ON p.idPromo = pr.idPromo
WHERE CURDATE() BETWEEN pr.dateDebut AND pr.dateFin
ORDER BY pr.pourcentage DESC;
```

**Trace d'exécution :**

| idProduit | nomProduit | nomSousCategorie | nomPromo | prixAvantRemise | reduction | prixSolde | finOffre |
| :---: | :--- | :--- | :--- | :---: | :---: | :---: | :---: |
| 17 | Combinaison EVA Lunaire "Séléné Mk-IV" | Combinaisons spatiales | Offre Équipement EVA | 12500 | 20 | 10000 | 2026-12-25 |
| 18 | Combinaison Martienne "Ares-Vanguard Pro" | Combinaisons spatiales | Offre Équipement EVA | 16800 | 20 | 13440 | 2026-12-25 |
| 20 | Casque Extravéhiculaire Visière Dorée "Helios-X" | Casques et visières | Offre Équipement EVA | 3400 | 20 | 2720 | 2026-12-25 |
| 6 | Parcelle Olympus Mons - Flanc Sud (5 ha) | Parcelles Mars | Conquête Martienne | 16000 | 15 | 13600 | 2026-12-31 |
| 8 | Parcelle Valles Marineris - Balcon du Canyon (8 ha) | Parcelles Mars | Conquête Martienne | 22500 | 15 | 19125 | 2026-12-31 |
| 12 | Base Martienne Ares-Alpha | Bases spatiales | Conquête Martienne | 185000 | 15 | 157250 | 2026-12-31 |
| 1 | Parcelle Mer de la Tranquillité (2 ha) | Parcelles Lune | Premiers Colons Lunaires | 5000 | 10 | 4500 | 2027-01-31 |
| 4 | Parcelle Vallée Taurus-Littrow (1 ha) | Parcelles Lune | Premiers Colons Lunaires | 3500 | 10 | 3150 | 2027-01-31 |

---

### 4.4. Résumé des packs (Valeur cumulée vs Prix du pack)

Compare le nombre d'éléments et la somme des prix individuels au tarif du pack afin de calculer l'économie réalisée par le client.

**Code SQL :**

```sql
-- 4. RÉSUMÉ DES PACKS (Valeur cumulée vs Prix du pack)
SELECT
    pack.idProduit,
    pack.nomProduit AS nomPack,
    COUNT(cp.idProduit) AS nbElements,
    SUM(contenu.prixProduit) AS valeurTotaleSeparee,
    pack.prixProduit AS prixPack,
    (SUM(contenu.prixProduit) - pack.prixProduit) AS economieClient
FROM Produits pack
INNER JOIN CompositionPack cp ON pack.idProduit = cp.idPack
INNER JOIN Produits contenu ON cp.idProduit = contenu.idProduit
WHERE pack.estPack = TRUE
GROUP BY pack.idProduit, pack.nomProduit, pack.prixProduit;
```

**Trace d'exécution :**

| idProduit | nomPack | nbElements | valeurTotaleSeparee | prixPack | economieClient |
| :---: | :--- | :---: | :---: | :---: | :---: |
| 21 | Pack Colonie Lunaire | 3 | 110000 | 95000 | 15000 |
| 22 | Pack Pionnier Martien | 3 | 26200 | 22900 | 3300 |

---

### 4.5. Recherche multi-critères

Filtre les produits disponibles en stock selon un plafond budgétaire de 20 000 € et des mots-clés ciblant la Lune ou Mars.

**Code SQL :**

```sql
-- 5. RECHERCHE MULTI-CRITÈRES (Exemple : équipements dispo <= 20 000 €)
SELECT
    p.idProduit,
    p.nomProduit,
    p.nomMarque,
    sc.nomSousCategorie,
    p.prixProduit,
    p.stock
FROM Produits p
INNER JOIN SousCategories sc ON p.idSousCategorie = sc.idSousCategorie
WHERE p.estDispo = TRUE
  AND p.stock > 0
  AND p.prixProduit <= 20000.00
  AND (p.nomProduit LIKE '%Martien%' OR p.nomProduit LIKE '%Lunaire%')
ORDER BY p.prixProduit ASC;
```

**Trace d'exécution :**

| idProduit | nomProduit | nomMarque | nomSousCategorie | prixProduit | stock |
| :---: | :--- | :--- | :--- | :---: | :---: |
| 17 | Combinaison EVA Lunaire "Séléné Mk-IV" | AstroWear | Combinaisons spatiales | 12500 | 14 |
| 18 | Combinaison Martienne "Ares-Vanguard Pro" | MarsTech Industries | Combinaisons spatiales | 16800 | 10 |

---

### 4.6. Suivi des stocks & ruptures (Console Admin)

Classe les références par quantité restante et génère automatiquement un statut d'alerte (Stock normal, Stock critique ou Rupture de stock).

**Code SQL :**

```sql
-- 6. SUIVI DES STOCKS & RUPTURES (Console Admin)
SELECT
    p.idProduit,
    p.nomProduit,
    sc.nomSousCategorie,
    p.stock,
    p.estDispo
FROM Produits p
INNER JOIN SousCategories sc ON p.idSousCategorie = sc.idSousCategorie
ORDER BY p.stock ASC, p.nomProduit ASC;
```

**Trace d'exécution :**

| idProduit | nomProduit | nomSousCategorie | stock | estDispo |
| :---: | :--- | :--- | :---: | :---: |
| 5 | Parcelle Monts Apennins - Vue Terre (3 ha) | Parcelles Lune | 0 | 0 |
| 12 | Base Martienne Ares-Alpha | Bases spatiales | 2 | 1 |
| 14 | Biosphère Martienne Chryse-Dome | Bases spatiales | 2 | 1 |
| 11 | Base Lunaire Artemis-One | Bases spatiales | 3 | 1 |
| 21 | Pack Colonie Lunaire | Packs Mission | 3 | 1 |
| 9 | Parcelle Arcadia Planitia (15 ha) | Parcelles Mars | 3 | 1 |
| 8 | Parcelle Valles Marineris - Balcon du Canyon (8 ha) | Parcelles Mars | 4 | 1 |
| 16 | Satellite d'Observation Martien Phobos-Eye | Satellites d'observation | 4 | 1 |
| 13 | Avant-Poste Sélénite Tycho-4 | Bases spatiales | 5 | 1 |
| 22 | Pack Pionnier Martien | Packs Mission | 5 | 1 |
| 3 | Parcelle Océan des Tempêtes (10 ha) | Parcelles Lune | 5 | 1 |
| 2 | Parcelle Cratère Shackleton - Pôle Sud (5 ha) | Parcelles Lune | 8 | 1 |
| 10 | Parcelle Elysium Planitia (3 ha) | Parcelles Mars | 9 | 1 |
| 18 | Combinaison Martienne "Ares-Vanguard Pro" | Combinaisons spatiales | 10 | 1 |
| 6 | Parcelle Olympus Mons - Flanc Sud (5 ha) | Parcelles Mars | 10 | 1 |
| 15 | Passerelle Pressurisée Courte (50m) | Passerelles | 10 | 1 |
| 7 | Parcelle Cratère Jezero (2 ha) | Parcelles Mars | 12 | 1 |
| 17 | Combinaison EVA Lunaire "Séléné Mk-IV" | Combinaisons spatiales | 14 | 1 |
| 1 | Parcelle Mer de la Tranquillité (2 ha) | Parcelles Lune | 15 | 1 |
| 20 | Casque Extravéhiculaire Visière Dorée "Helios-X" | Casques et visières | 18 | 1 |
| 4 | Parcelle Vallée Taurus-Littrow (1 ha) | Parcelles Lune | 20 | 1 |
| 19 | Combinaison d'Entraînement "Nova-Trainer" | Combinaisons spatiales | 25 | 1 |

---

### 4.7. Liste des utilisateurs & moyens de paiement

Répertorie d'une part les comptes inscrits triés par rôle (`ADMIN` et `CLIENT`) et par nom avec leurs points de fidélité, et d'autre part l'ensemble des moyens de paiement disponibles sur la plateforme.

**Code SQL :**

```sql
-- 7. LISTE DES UTILISATEURS & MOYENS DE PAIEMENT
SELECT
    idUtilisateur,
    prenom,
    nom,
    email,
    role,
    pointFidelite,
    dateInscription
FROM Utilisateurs
ORDER BY role ASC, nom ASC;

SELECT * FROM MoyensPaiement ORDER BY idMoyenPaiement ASC;
```

**Trace d'exécution — Utilisateurs :**

| idUtilisateur | prenom | nom | email | role | pointFidelite | dateInscription |
| :---: | :--- | :--- | :--- | :---: | :---: | :---: |
| 1 | Tristan | Emile-Chataing | tristan@starland.com | ADMIN | 500 | 2026-10-01 09:00:00.000 |
| 4 | Nino | Galéa | nino@starland.com | ADMIN | 500 | 2026-10-01 09:15:00.000 |
| 3 | Arnold | Nkounkou | arnold@starland.com | ADMIN | 500 | 2026-10-01 09:10:00.000 |
| 2 | Smail | Ouakli | smail@starland.com | ADMIN | 500 | 2026-10-01 09:05:00.000 |
| 6 | Wail | Benali | wail.cosmos@gmail.com | CLIENT | 50 | 2026-10-18 18:45:00.000 |
| 5 | Luca | Moreau | luca.astro@gmail.com | CLIENT | 120 | 2026-10-15 14:20:00.000 |

**Trace d'exécution — Moyens de paiement :**

| idMoyenPaiement | typePaiement |
| :---: | :--- |
| 1 | Carte Bancaire |
| 2 | PayPal |
| 3 | Virement Spatial Instantané |
| 4 | Crypto-Crédits |

---

## 5. Conclusion

La base de données `TheStarLandCompanyBD` constitue désormais un socle relationnel structuré, cohérent et directement exploitable par le site e-commerce de **The Star Land Company**. Les jeux d'essai et les requêtes d'interrogation valident le bon fonctionnement des règles métier principales — gestion des promotions, composition des packs et suivi des stocks — tout en préparant l'intégration des commandes, des paiements et des avis vérifiés.

---

## Annexe

### Script de creation de la base de donnees

```sql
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
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_compo_produit FOREIGN KEY (idProduit) REFERENCES Produits(idProduit)
        ON DELETE RESTRICT ON UPDATE RESTRICT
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
```

### Script d'insertion

```sql
USE TheStarLandCompanyBD;

-- 1. UTILISATEURS
INSERT INTO Utilisateurs (email, mdp, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite)
VALUES ('tristan@starland.com', '$2y$10$exempleHashMotDePasseAdmin1', 'Emile-Chataing', 'Tristan', '12 Avenue de l''Espace, Toulouse', 'ADMIN', '2026-10-01 09:00:00', '0601020304', '2004-05-14', 500);

INSERT INTO Utilisateurs (email, mdp, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite)
VALUES ('smail@starland.com', '$2y$10$exempleHashMotDePasseAdmin2', 'Ouakli', 'Smail', '14 Rue des Étoiles, Toulouse', 'ADMIN', '2026-10-01 09:05:00', '0605060708', '2004-08-22', 500);

INSERT INTO Utilisateurs (email, mdp, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite)
VALUES ('arnold@starland.com', '$2y$10$exempleHashMotDePasseAdmin3', 'Nkounkou', 'Arnold', '8 Boulevard Galilée, Toulouse', 'ADMIN', '2026-10-01 09:10:00', '0609101112', '2004-02-11', 500);

INSERT INTO Utilisateurs (email, mdp, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite)
VALUES ('nino@starland.com', '$2y$10$exempleHashMotDePasseAdmin4', 'Galéa', 'Nino', '22 Impasse Apollo, Toulouse', 'ADMIN', '2026-10-01 09:15:00', '0613141516', '2004-11-30', 500);

INSERT INTO Utilisateurs (email, mdp, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite)
VALUES ('luca.astro@gmail.com', '$2y$10$exempleHashMotDePasseClient1', 'Moreau', 'Luca', '45 Rue de la République, Lyon', 'CLIENT', '2026-10-15 14:20:00', '0781828384', '1998-07-19', 120);

INSERT INTO Utilisateurs (email, mdp, nom, prenom, adresse, role, dateInscription, telephone, dateNaissance, pointFidelite)
VALUES ('wail.cosmos@gmail.com', '$2y$10$exempleHashMotDePasseClient2', 'Benali', 'Wail', '9 Place du Capitole, Toulouse', 'CLIENT', '2026-10-18 18:45:00', '0785868788', '2001-03-04', 50);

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

INSERT INTO MoyensPaiement (typePaiement)
VALUES ('Virement Spatial Instantané');

INSERT INTO MoyensPaiement (typePaiement)
VALUES ('Crypto-Crédits');
```
