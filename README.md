# SAE S3 — The StarLand Company Site E-Commerce (Groupe 2A8)

Projet réalisé dans le cadre de la **SAE S3 (2026-2027)** en 2ème année de BUT Informatique.  
Ce dépôt regroupe l'ensemble du code source, de la documentation de conception, des tests et du suivi Agile du projet.

> — Évaluatrice des dépôts GitHub : **E. Pendaries (EP)**

---

## La SAE est divisé en 4 Sprint ( pour la parti Web)

- Sprint 0 : Mise en place du projet, backlog produit, première réunion client, mise en place des user story avec validation client, mise en place des issues en fonction des user story, mise en place du github.

- Sprint 1 : Commencement du site par rapport au issue prévu sur le sprint 1, sprint review semaine 48 avec le client pour savoir si le début du site leur convient avec, s'il y a des rajouts de fonction.

- Sprint 2 : Suite du site par rapport au issue prévu sur le sprint 2, sprint review semaine 50 avec le client pour savoir si le début du site leur convient avec, s'il y a des rajouts de fonction.

- Sprint 3 : Finalisation du site par rapport au issue prévu sur le sprint 3, réunion avec le client sur la semaine 1 afin de lui rendre le projet.

---

## L'équipe — Groupe 2A8

| Membre | Rôle | Profil GitHub |
| :--- | :--- | :--- |
| **Saykhanov Oumar-Ali** | Scrum Master | [@oumarali-afk](https://github.com/oumarali-afk) |
| **Pegot Mathys** | Product Owner | [@hexootik](https://github.com/hexootik) |
| **Gardies Sasha** | Développeur  | [@SashaG-4A](https://github.com/SashaG-4A) |
| **Belmeddah Amir** | Développeur | [@ACSClaw](https://github.com/ACSClaw) |

---

## Planning des séances de télétravail

| Date | Semaine | Sprint | Horaires |
| :--- | :---: | :---: | :--- |
| Jeudi 12/11/2026 | Sem 46 | Sprint 0 | Journée |
| Vendredi 20/11/2026 | Sem 47 | Sprint 1 | Journée |
| Mardi 24/11/2026 | Sem 48 | Sprint 1 | 14h15 – 17h10 |
| Mardi 01/12/2026 | Sem 49 | Sprint 2 | 14h15 – 17h10 |
| Vendredi 04/12/2026 | Sem 49 | Sprint 2 | 08h00 – 12h30 |
| Lundi 07/12/2026 | Sem 50 | Sprint 2 | 14h15 – 17h10 |
| Mercredi 09/12/2026 | Sem 50 | Sprint 2 | 14h15 – 17h10 |
| Mardi 15/12/2026 | Sem 51 | Sprint 3 | Journée |
| Mercredi 16/12/2026 | Sem 51 | Sprint 3 | 14h15 – 17h10 |
| Jeudi 17/12/2026 | Sem 51 | Sprint 3 | 09h30 – 12h30 |
| Vendredi 18/12/2026 | Sem 51 | Sprint 3 | 08h00 – 12h30 |

L'oral de PHP du vendredi ayant été fait la semaine d'avant, la matinée se fait en télétravail.

---

## Technologies utilisées

* **Site Web E-Commerce :** PHP , HTML5 / CSS3 , JavaScript
* **Base de données :** MySQL
* **Application lourde & Ordonnancement :** Java (JavaFX), Python 
* **Gestion de projet :** GitHub

---

## Arborescence du dépôt

```text
├── Docs/
│   ├── US/                             # User Stories classées par rôle (Admin, Client, Visiteur)
│   ├── bd.md                           # Schéma relationnel et dictionnaire de données
│   ├── contrat_equipe.md               # Contrat d'équipe (PoseTonBlock — Groupe 2A8)
│   ├── schema-relationnel-G2A8.drawio  # Source Draw.io du schéma de BD
│   └── schema-relationnel-G2A8.png     # Export image du schéma de BD
├── Partie PHP-Web/
│   ├── assets/css/                     # Feuilles de style du site e-commerce
│   ├── includes/                       # Composants réutilisables (header, footer, connexion BD...)
│   └── *.php                           # Pages du site (categories, produit, panier, avis, connexion...)
├── Partie-Java/
│   └── V_EXEC/src/main/
│       ├── java/fr/iutblagnac/s3/      # Code source Java / JavaFX (configuration, logique...)
│       └── resources/fr/iutblagnac/s3/ # Vues FXML (ex. ConfigurationPane.fxml)
└── Partie-Python/
    ├── Code/
    │   ├── algorithmes/                # Politiques d'ordonnancement (fifo.py, round_robin.py...)
    │   ├── gestion_fichiers.py         # Lecture/écriture CSV et JSON
    │   └── main.py                     # Point d'entrée de la simulation Python
    ├── Inputs/                         # Jeux de tests en entrée (config.txt, energie.csv, processus.csv, ressources.json)
    └── Outputs/                        # Résultats générés par les tests
```

---

## Gestion de projet & Sprints

* **Product Backlog & Tableau Kanban :** [Lien vers GitHub Projects](https://github.com/users/ACSClaw/projects/2)
* **Issues & User Stories :** [Lien vers l'onglet Issues](https://github.com/ACSClaw/sae-devapp/tree/main/US)
* **Contrat d'équipe :** [Lien vers le contrat d'équipe](Document/Parti-COM/contrat_equipe.md)

---

## Documentation & Livrables

| Sem/Date(précise) | Nom | Lien | Retour Prof |
|---|---|---|---|
| Sem 47| CR Réunion || |
| Sem 47 | ODJ Réunion || |
| Sem 47| Backlog Produit en PDF |[Backlog Produit](Document/Parti-GPO/Backlogs_produit_PlantUs.pdf) | |
| Sem 48 | ODJ Réunion || |
| Sem 48| CR Réunion | | |
| Sem 48 | Sprint Review (Sprint 1) | | |
| 29/11/2026 | Conception BD | | | 
| Sem 48| Diagramme de classe |[Diagramme de classe]() | |
| Sem 48 | Schéma relationnelle BD |[Schéma relationnelle](Document/Parti-BD/schema-relationnel-G2A8.png) | |
| Sem 48| Dico des données |[Dictionnaire des données](Document/Parti-BD/bd.md) | |
| 29/11/2026 | Charte graphique Web + Schéma d'enchainement des pages |[SEP + Charte graphique]() | |
| Sem 49 | CR Réunion | | |
| Sem 49| ODJ Réunion | | |
| Sem 49 | Eval Github Sprint 1 | | |
| 6/12/26 | Script création BD | | |
| 6/12/26| Trace d'éxécution | | |
| Sem 49 | Insert demandé | | |
| Sem 49| Select sur table demandé | | |
| 6/12/26| Code et trace php | | |
| Sem 50| CR Réunion | | |
| Sem 50| ODJ Réunion | | |
| Sem 50| Sprint Review (Sprint 2)| | |
| 13/12/26| Code et test procédure stocké et trigger | | |
| Sem 50| Oral grp/indiv sur code SQL | | |
| 13/12/26 | Code et trace avec php | | |
| Sem 51| CR Réunion | | |
| Sem 51| ODJ Réunion | | |
| Sem 51| Eval Github Sprint 2 | | |
| 20/12/26| Cahier de recette PHP | | |
| 20/12/26| Code et trace d'éxécution PHP | | |
| Sem 51| Oral grp/indiv PHP | | |
| Sem 1| CR Réunion | | |
| Sem 1| ODJ Réunion | | |
| Sem 1| Recette site Web | | |
| Sem 1| Code zippé(PHP+SQL) | | |
| Sem 2| CR Réunion | | |
| Sem 2| ODJ Réunion | | |
| Sem 2| Evaluation final | | |
| Sem 2| ODJ Réunion || |

---

## Suivi et retours d'évaluation (EP)

### Sprint 1 *(Sem 47-48)*
* **Retours d'évaluation :** 

### Sprint 2 *(Sem 49-50)*
* **Retours d'évaluation :** 

### Sprint 3 — Final *(Sem 51 - Sem 1)*
* **Retours d'évaluation :** 
