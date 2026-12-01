# SAE S3 — The StarLand Company Site E-Commerce (Groupe 2A8)

Projet réalisé dans le cadre de la **SAE S3 (2026-2027)** en 2ème année de BUT Informatique.  
Ce dépôt regroupe l'ensemble du code source, de la documentation de conception, des tests et du suivi Agile du projet.

> — Évaluatrice des dépôts GitHub : **E. Pendaries (EP)**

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

---

## Technologies utilisées

* **Site Web E-Commerce :** PHP , HTML5 / CSS3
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

---

## Documentation & Livrables

* [Contrat d'équipe](docs/contrat_equipe.md)
* [Documentation de conception (UC, Classes métiers, DSS)](docs/conception.md)
* [Base de données (Dictionnaire de données & Schéma relationnel)](https://github.com/ACSClaw/sae-devapp/blob/main/Docs/bd.md)
* [Charte graphique & SEP](docs/web.md)
* [Documentation utilisateur](docs/utilisateur.md)
* [Cahier de recette (PHP)](tests/cahier_recette.md)
* [Rapport d'Audit e-commerce (fin Sprint 3)](docs/audit.pdf)

---

## Suivi et retours d'évaluation (EP)

![](https://docs.google.com/spreadsheets/d/e/2PACX-1vTc3HJJ9iSI4aa2I9a567wX1AUEmgGrQsPl7tHGSAJ_Z-lzWXwYhlhcVIhh5vCJxoxHXYKjSLetP6NS/pubchart?oid=881427875&format=image)

### Sprint 1 *(Sem 47-48)*
* **Retours d'évaluation :** 

### Sprint 2 *(Sem 49-50)*
* **Retours d'évaluation :** 

### Sprint 3 — Final *(Sem 51 - Sem 1)*
* **Retours d'évaluation :** 
