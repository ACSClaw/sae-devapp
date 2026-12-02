# Conception de la Base de Données — `star_land_company`

## 1. Schéma relationnel

> **Légende :** **<u>Clé primaire</u>** | Clé étrangère`#`

* **Utilisateurs** (**<u>idUtilisateur</u>**, email, mdp, nom, prenom, telephone, dateNaissance, adresse, role, dateInscription, pointFidelite)
* **Categories** (**<u>idCategorie</u>**, nomCategorie)
* **SousCategories** (**<u>idSousCategorie</u>**, nomSousCategorie, idCategorie#)
* **Marques** (**<u>idMarque</u>**)
* **Promotions** (**<u>idPromo</u>**, nomPromo, pourcentage, dateDebut, dateFin)
* **Produits** (**<u>idProduit</u>**, nomProduit, descriptionProduit, nomMarque, surfaceProduit, prixProduit, estDispo, stock, dateFinReservation, estPack, dateAjout, image, idSousCategorie#, idMarque#, idPromo#)
* **CompositionPack** (**<u>idPack#</u>**, **<u>idProduit#</u>**)
* **Commandes** (**<u>idCommande</u>**, dateCommande, statutCommande, totalCommande, adresseLivraison, fraisLivraison, idUtilisateur#)
* **LigneCommande** (**<u>idCommande#</u>**, **<u>idProduit#</u>**, prixUnitaireAchat, nombre)
* **MoyensPaiement** (**<u>idMoyenPaiement</u>**, typePaiement)
* **Paiements** (**<u>idPaiement</u>**, montant, datePaiement, statutPaiement, refTransaction, idCommande#, idMoyenPaiement#)
* **Certificats** (**<u>idCertificat</u>**, numeroUnique, dateEmission, urlPdf, idCommande#, idProduit#)
* **Avis** (**<u>idAvis</u>**, commentaire, note, dateAvis, statutModeration, idUtilisateur#, idProduit#)
* **ImagesProduits** (**<u>idImages</u>**, urlImage, estPrincipale, idProduit#)
* **ImagesAvis** (**<u>idImages</u>**, urlImage, idAvis#)

---

## 2. Diagramme de classes

*Réalisé sur Draw.io :*

[Diagramme de classes](https://github.com/ACSClaw/sae-devapp/blob/main/Docs/schema-relationnel-G2A8.png)


---

## 3. Dictionnaire de données complet

| Table | Champ | Description | Type SQL | Clé | Null ? | Contraintes & Règles métier | Référence FK |
| :--- | :--- | :--- | :--- | :---: | :---: | :--- | :--- |
| **Utilisateurs** | `idUtilisateur` | Identifiant unique de l'utilisateur | `INT` | PK | NON | Clé primaire, `AUTO_INCREMENT` | - |
| **Utilisateurs** | `email` | Adresse e-mail de connexion | `VARCHAR(150)` | - | NON | `UNIQUE` (un seul compte par adresse e-mail) | - |
| **Utilisateurs** | `mdp` | Mot de passe hashé côté serveur | `VARCHAR(255)` | - | NON | Stocké via `password_hash()` en PHP | - |
| **Utilisateurs** | `nom` | Nom de famille de l'utilisateur | `VARCHAR(100)` | - | NON | Obligatoire | - |
| **Utilisateurs** | `prenom` | Prénom de l'utilisateur | `VARCHAR(100)` | - | NON | Obligatoire | - |
| **Utilisateurs** | `adresse` | Adresse postale de facturation | `VARCHAR(255)` | - | OUI | Facultative à l'inscription | - |
| **Utilisateurs** | `role` | Niveau d'accès sur la plateforme | `VARCHAR(30)` | - | NON | `CHECK (role IN ('CLIENT','ADMIN'))` | - |
| **Utilisateurs** | `dateInscription` | Date et heure de création du compte | `DATETIME` | - | NON | Horodatage automatique à l'inscription | - |
| **Utilisateurs** | `telephone` | Numéro de téléphone de l'utilisateur | `DECIMAL(10)` | - | OUI | Facultative à l'inscription | - |
| **Utilisateurs** | `dateNaissance` | Date de naissance de l'utilisateur | `DATE` | - | OUI | Facultative à l'inscription | - |
| **Utilisateurs** | `pointFidelite` | Nombre de points de fidélité | `INT` | - | NON | `CHECK (nbProduit >= 0)` ; Incrémentation automatique au moment de l'achat | - |
| **Avis** | `idAvis` | Identifiant unique de l'avis client | `INT` | PK | NON | Clé primaire, `AUTO_INCREMENT` | - |
| **Avis** | `commentaire` | Texte de l'avis rédigé par le client | `TEXT` | - | NON | Obligatoire | - |
| **Avis** | `note` | Note attribuée au produit | `DECIMAL(1)` | - | NON | `CHECK (note BETWEEN 1 AND 5)` | - |
| **Avis** | `dateAvis` | Date et heure de publication de l'avis | `DATETIME` | - | NON | Horodatage automatique | - |
| **Avis** | `statutModeration` | État de validation par l'administrateur | `VARCHAR(30)` *(Possiblement ENUM)* | - | NON | `CHECK (statutModeration IN ('En attente', 'Validé', 'Refusé'))` | - |
| **Avis** | `idUtilisateur` | Client auteur de l'avis | `INT` | FK | NON | `UNIQUE (idUtilisateur, idProduit)` ; achat livré vérifié en PHP | `Utilisateurs(idUtilisateur)` |
| **Avis** | `idProduit` | Produit évalué par le client | `INT` | FK | NON | `UNIQUE (idUtilisateur, idProduit)` | `Produits(idProduit)` |
| **Categories** | `idCategorie` | Identifiant unique de la catégorie | `INT` | PK | NON | Clé primaire, `AUTO_INCREMENT` | - |
| **Categories** | `nomCategorie` | Libellé (Terrains, Astres, Objets spatiaux, Passerelles) | `VARCHAR(100)` | - | NON | `UNIQUE` | - |
| **SousCategories** | `idSousCategorie` | Identifiant unique de la sous-catégorie | `INT` | PK | NON | Clé primaire, `AUTO_INCREMENT` | - |
| **SousCategories** | `nomSousCategorie` | Libellé (ex. Grande lune, Terrain lunaire) | `VARCHAR(100)` | - | NON | `UNIQUE (nomSousCategorie, idCategorie)` | - |
| **SousCategories** | `idCategorie` | Catégorie mère associée | `INT` | FK | NON | - | `Categories(idCategorie)` |
| **Marques** | `idMarque` | Identifiant unique de la marque | `INT` | PK | NON | Clé primaire, `AUTO_INCREMENT` | - |
| **Promotions** | `idPromo` | Identifiant unique de la promotion | `INT` | PK | NON | Clé primaire, `AUTO_INCREMENT` | - |
| **Promotions** | `nomPromo` | Intitulé de la promotion | `VARCHAR(100)` | - | NON | Obligatoire | - |
| **Promotions** | `pourcentage` | Taux de réduction appliqué (%) | `DECIMAL(5, 2)` | - | NON | `CHECK (pourcentage > 0 AND pourcentage <= 100)` | - |
| **Promotions** | `dateDebut` | Date de début de validité de la promo | `DATE` | - | NON | Obligatoire | - |
| **Promotions** | `dateFin` | Date de fin de validité de la promo | `DATE` | - | NON | `CHECK (dateFin >= dateDebut)` | - |
| **Produits** | `idProduit` | Identifiant unique du produit ou du pack | `INT` | PK | NON | Clé primaire, `AUTO_INCREMENT` | - |
| **Produits** | `nomProduit` | Nom commercial (ex. Titan, Pack Archipel) | `VARCHAR(150)` | - | NON | Obligatoire | - |
| **Produits** | `descriptionProduit` | Description détaillée affichée sur la fiche | `TEXT` | - | NON | Obligatoire | - |
| **Produits** | `surfaceProduit` | Surface du terrain ou de l'astre (km² / ha) | `DECIMAL(12, 2)` | - | OUI | `NULL` pour les satellites (ex. 83000000.00 pour Titan) | - |
| **Produits** | `prixProduit` | Prix de vente unitaire en euros (€) | `DECIMAL(10, 2)` | - | NON | `CHECK (prixProduit >= 0)` | - |
| **Produits** | `estDispo` | Disponibilité de l'article unique | `BOOLEAN` | - | NON | Vrai si `stock > 0` | - |
| **Produits** | `stock` | Nombre de produits encore en stock | `INT` | - | NON | - | - |
| **Produits** | `estPack` | Indique si le produit est un lot groupé | `BOOLEAN` | - | NON | `TRUE` (1) pour un pack composé dans `CompositionPack` | - |
| **Produits** | `dateAjout` | Date d'ajout au catalogue (filtre Nouveautés) | `DATETIME` | - | NON | Horodatage automatique | - |
| **Produits** | `nomMarque` | Nom du fabricant ou de la marque | `VARCHAR(100)` | - | NON | `UNIQUE` | - |
| **Produits** | `idSousCategorie` | Sous-catégorie de classement du produit | `INT` | FK | NON | - | `SousCategories(idSousCategorie)` |
| **Produits** | `idMarque` | Marque associée (facultative pour un astre) | `INT` | FK | OUI | - | `Marques(idMarque)` |
| **Produits** | `idPromo` | Marque associée (facultative pour un astre) | `INT` | FK | OUI | - | `Promotions(idPromo)` |
| **CompositionPack** | `idPack` | Produit de type pack (`estPack = TRUE`) | `INT` | PK / FK | NON | Clé primaire composée ; `CHECK (idPack <> idProduit)` | `Produits(idProduit)` |
| **CompositionPack** | `idProduit` | Produit individuel inclus dans le pack | `INT` | PK / FK | NON | Clé primaire composée | `Produits(idProduit)` |
| **Commandes** | `idCommande` | Identifiant unique de la commande | `INT` | PK | NON | Clé primaire, `AUTO_INCREMENT` | - |
| **Commandes** | `dateCommande` | Date et heure de création de la commande | `DATETIME` | - | NON | Sert aussi au délai de réservation en état `'En attente'` | - |
| **Commandes** | `statutCommande` | État d'avancement de la commande | `VARCHAR(30)` *(Possiblement ENUM)* | - | NON | `CHECK (statutCommande IN ('En attente', 'Validé', 'Refusé'))` | - |
| **Commandes** | `totalCommande` | Montant total de la commande en euros (€) | `DECIMAL(10, 2)` | - | NON | `CHECK (totalCommande >= 0)` | - |
| **Commandes** | `adresseLivraison` | Adresse à laquelle est livrée la commande | `VARCHAR(255)` | - | NON | Vérifier si existante et dans un endroit accessible | - |
| **Commandes** | `fraisLivraison` | Frais de livraison appliqués lors du paiement | `INT` | - | NON | `CHECK (fraisLivraison >= 0)` | - |
| **Commandes** | `idUtilisateur` | Client ayant passé la commande | `INT` | FK | NON | - | `Utilisateurs(idUtilisateur)` |
| **LigneCommande** | `idCommande` | Commande concernée par cette ligne | `INT` | PK / FK | NON | Clé primaire composée | `Commandes(idCommande)` |
| **LigneCommande** | `idProduit` | Produit unique acheté dans cette commande | `INT` | PK / FK | NON | Clé primaire composée | `Produits(idProduit)` |
| **LigneCommande** | `prixUnitaireAchat` | Prix figé payé le jour de la commande (€) | `DECIMAL(10, 2)` | - | NON | `CHECK (prixUnitaireAchat >= 0)` | - |
| **LigneCommande** | `nbProduit` | Nombre de fois où le produit a été acheté dans la commande | `INT` | - | NON | `CHECK (nbProduit >= 0)` | - |
| **MoyensPaiement** | `idMoyenPaiement` | Identifiant unique du moyen de paiement | `INT` | PK | NON | Clé primaire, `AUTO_INCREMENT` | - |
| **MoyensPaiement** | `typePaiement` | Libellé (ex. Carte Bancaire, PayPal) | `VARCHAR(50)` | - | NON | `UNIQUE` | - |
| **Paiements** | `idPaiement` | Identifiant unique de la transaction | `INT` | PK | NON | Clé primaire, `AUTO_INCREMENT` | - |
| **Paiements** | `montant` | Somme débitée en euros (€) | `DECIMAL(10, 2)` | - | NON | `CHECK (montant >= 0)` | - |
| **Paiements** | `datePaiement` | Date et heure de la tentative de paiement | `DATETIME` | - | NON | Horodatage automatique | - |
| **Paiements** | `statutPaiement` | Résultat renvoyé par le prestataire | `VARCHAR(30)` *(Possiblement ENUM)* | - | NON | `CHECK (statutPaiement IN ('En attente', 'Réussi', 'Échoué'))` | - |
| **Paiements** | `refTransaction` | Référence externe (ex. ID Stripe / banque) | `VARCHAR(100)` | - | OUI | Traçabilité des transactions et litiges | - |
| **Paiements** | `idCommande` | Commande réglée par cette transaction | `INT` | FK | NON | - | `Commandes(idCommande)` |
| **Paiements** | `idMoyenPaiement` | Méthode utilisée pour la transaction | `INT` | FK | NON | - | `MoyensPaiement(idMoyenPaiement)` |
| **Certificats** | `idCertificat` | Identifiant unique du certificat de propriété | `INT` | PK | NON | Clé primaire, `AUTO_INCREMENT` | - |
| **Certificats** | `numeroUnique` | Numéro officiel d'authenticité du certificat | `VARCHAR(100)` | - | NON | `UNIQUE` | - |
| **Certificats** | `dateEmission` | Date et heure de génération du document | `DATETIME` | - | NON | Horodatage automatique | - |
| **Certificats** | `urlPdf` | Chemin vers le fichier PDF téléchargeable | `VARCHAR(255)` | - | NON | Accessible depuis l'espace client | - |
| **Certificats** | `idCommande` | Commande associée (FK composée) | `INT` | FK | NON | `UNIQUE (idCommande, idProduit)` | `LigneCommande(idCommande, idProduit)` |
| **Certificats** | `idProduit` | Produit certifié (FK composée) | `INT` | FK | NON | `UNIQUE (idCommande, idProduit)` | `LigneCommande(idCommande, idProduit)` |
| **ImagesProduits** | `idImages` | Identifiant unique de l'image Produits | `INT` | PK | NON | Clé primaire, `AUTO_INCREMENT` | - |
| **ImagesProduits** | `urlImage` | Chemin de l'image du Produit | `VARCHAR(255)` | - | NON | Obligatoire | - |
| **ImagesProduits** | `estPrincipale` | Image principale à mettre en avant | `BOOLEAN` | - | NON | - | - |
| **ImagesProduits** | `idProduit` | Produit associé à l'image | `INT` | FK | NON | Obligatoire | `Produit(idProduit)` |
| **ImagesAvis** | `idImages` | Identifiant unique de l'image Produits | `INT` | PK | NON | Clé primaire, `AUTO_INCREMENT` | - |
| **ImagesAvis** | `urlImage` | Chemin de l'image de l'Avis | `VARCHAR(255)` | - | NON | Obligatoire | - |
| **ImagesAvis** | `idAvis` | Avis associé à l'image | `INT` | FK | NON | Obligatoire | `Avis(idAvis)` |
