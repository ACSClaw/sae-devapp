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

L'oral de PHP du vendredi 18/12 ayant été fait le vendredi 11/12, MM. Hanine nous a autorisés à télétravailler.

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

Prendre en compte que les rendus de PHP se font le mercredi, cela a été dit par MM. Hanine.

| Sem/Date(précise) | Nom | Lien | Retour Prof |
|---|---|---|---|
| Sem 47| CR Réunion || |
| Sem 47 | ODJ Réunion || |
| Sem 47| Backlog Produit en PDF |[Backlog Produit](Document/Parti-GPO/US) | |
| Sem 48 | ODJ Réunion || |
| Sem 48| CR Réunion | | |
| Sem 48 | Sprint Review (Sprint 1) | | |
| 29/11/2026 | Conception BD | | | 
| Sem 48| Diagramme de classe |[Diagramme de classe](Document/Parti-BD/Diagramme-des-classes-G2A8.drawio.svg) | |
| Sem 48 | Schéma relationnelle BD |[Schéma relationnelle](Document/Parti-BD/schema-relationnel-G2A8.png) | |
| Sem 48| Dico des données |[Dictionnaire des données](Document/Parti-BD/bd.md#3-dictionnaire-de-donnees-complet) | |
| 29/11/2026 | Charte graphique Web + Schéma d'enchainement des pages |[SEP + Charte graphique](Document/Parti-PHP/SEP%20SAE.svg)| |
| Sem 49 | CR Réunion | | |
| Sem 49| ODJ Réunion | | |
| Sem 49 | Eval Github Sprint 1 | | |
| 6/12/26 | Script création BD |[Script de création de bd](Document/Parti-BD/Compte_Rendu_Sem_49_BD_G2A8.md#script-de-creation-de-la-base-de-donnees)| |
| 6/12/26| Trace d'éxécution ||Li| |
| Sem 49 | Insert demandé |[Script d'insertion de la bd](Document/Parti-BD/Compte_Rendu_Sem_49_BD_G2A8.md#script-dinsertion)| |
| Sem 49| Select sur table demandé |[Select et trace d'éxécution](Document/Parti-BD/Compte_Rendu_Sem_49_BD_G2A8.md#4-sélection-des-données)| |
| 6/12/26| Code et trace php | | |
| Sem 50| CR Réunion | | |
| Sem 50| ODJ Réunion | | |
| Sem 50| Sprint Review (Sprint 2)| | |
| 13/12/26| Code et test procédure stocké et trigger |[Script trigger + procédure](Document/Parti-BD/Compte_Rendu_Sem_50_BD_G2A8.md)| |
| Sem 50| Oral grp/indiv sur code SQL |Annulée,Arret maladie de MM. NONNE | |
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
* Sprint1        (rappel) 2        2        0        0        0        0.8        EP        "US:  J'ai trouvé votre backlog produit en MD ok. Mais des issues US doivent être créées, un label US ne suffit pas, de plus des tâches (sous issues) doivent être rattachées à ces US. A revoir. De même je dois avoir uniquement les issues US dans le backlog sur le board du projet.
  TASK : Vos tâches doivent être rattachées à des US, j'ai juste une seule tâche close alors que le sprint 1 est terminé. Pas de tâches assignées, pas de milestone ...
  TESTS : Pas de cahier de recette, pas de tâches de tests !
  DOC : Pas de documentation au moins intialisée ...
  RELEASE : Pas de release sprint 1... qu'allez vous présenter au client ? Revoir la méthode Agile non comprise. README / Le readme est très incomplet (cf. SAE S2) : il manque contexte, liens vers les backlogs, doc, tests, ... Je ne dois pas aller dans l'arborescence !"

### Sprint 2 *(Sem 49-50)*
* **Retours d'évaluation :** 
* Sprint2        2        2        1        0        2        1.4        EP        "US: Même remarques pour vos US que sprint 1 ... pas de prise en compte des retours c'est dommage. J'ai une seule US close bien rédigée.
  TASK :  mêmes remarques. Le board du projet est au point mort depuis début novembre ... on ne sait pas sur quoi vous travaillez, ni où en est le projet !
  TESTS : Le lien ne marche pas. Je n'ai pas de label test sur les tâches, très peu de US avec des critères.
  DOC : Les liens vers les docs ne marchent pas
  RELEASE : Pas de release Sprint 1, pas d'info sur date release sprint 2. Readme complet."

### Sprint 3 — Final *(Sem 51 - Sem 1)*
* **Retours d'évaluation :** 
