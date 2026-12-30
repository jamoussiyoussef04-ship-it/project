# Green Tunisia - Module Gestion des bénévoles (Étudiant 3)

Application PHP en architecture MVC (sans framework), PDO + requêtes préparées, Bootstrap 5 pour le design.

Entités du module :
- **Bénévole** (`benevole`) : nom, prénom, e-mail, téléphone, mot de passe haché, rôle (`benevole` ou `admin`)
- **Participation** (`participation`) : lien entre un bénévole et une campagne (table `campagne` du module de l'étudiant 1)

## Installation sous XAMPP

1. Copier le dossier `green_tunisia` dans `C:\xampp\htdocs\` (le chemin final est `C:\xampp\htdocs\green_tunisia\index.php`).
2. Ouvrir le panneau XAMPP et démarrer **Apache** et **MySQL**.
3. Aller sur http://localhost/phpmyadmin, onglet **Importer**, choisir `database.sql`, puis cliquer sur **Importer** (ou copier le contenu du fichier dans l'onglet **SQL** et cliquer sur **Exécuter**).
   - Le script crée la base `green_tunisia`, les tables `benevole` et `participation`, et la table `campagne` si elle n'existe pas encore.
   - Le script peut être réimporté : il supprime et recrée seulement les tables `benevole` et `participation`.
4. Ouvrir http://localhost/green_tunisia/
5. Si votre MySQL a un mot de passe pour `root`, le modifier dans `config/Database.php`.

**Important avant la démonstration :** les dates des campagnes de test sont calculées le jour de l'import (campagnes 1, 2 et 4 à venir, campagne 3 passée). La table `campagne` n'est pas recréée si elle existe déjà. Si vous aviez importé le script un autre jour, supprimez d'abord la base `green_tunisia` dans phpMyAdmin (onglet Opérations > Supprimer la base de données), puis réimportez `database.sql` le jour de la présentation.

PHP 7.4 ou plus récent est nécessaire (les versions actuelles de XAMPP utilisent PHP 8).

## Comptes de test

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur (back office) | admin@greentunisia.tn | Admin1234 |
| Bénévole | sami.trabelsi@mail.tn | Benevole123 |
| Bénévole | ines.mansouri@mail.tn | Benevole123 |

La même page de connexion sert aux deux rôles : l'administrateur est redirigé vers le back office, le bénévole vers « Mes participations ».

## Pages (routes)

Toutes les pages passent par `index.php?controller=...&action=...`.

| Espace | Route | Rôle |
|---|---|---|
| Front | `benevole/inscription` | Créer un compte bénévole |
| Front | `benevole/connexion`, `benevole/deconnexion` | Connexion / déconnexion |
| Front | `benevole/profil` | Voir et modifier son profil |
| Front | `participation/mesParticipations` | Mes participations + campagnes ouvertes |
| Front | `participation/inscrire` (POST) | S'inscrire à une campagne |
| Front | `participation/modifier&id=X` | Changer la campagne d'une de ses participations |
| Front | `participation/annuler` (POST) | Annuler une de ses participations |
| Back | `statistique/index` | Statistiques (chiffres clés + graphique Chart.js) |
| Back | `benevole/liste` | Liste + recherche des bénévoles |
| Back | `benevole/ajouter`, `benevole/modifier&id=X`, `benevole/supprimer` (POST) | CRUD bénévole |
| Back | `participation/historique` | Historique (jointure) filtrable par bénévole |
| Back | `participation/exporterPdf` | Export PDF de l'historique (garde le filtre par bénévole) |
| Back | `participation/ajouter`, `participation/editer&id=X`, `participation/supprimer` (POST) | CRUD participation |

Les pages Back sont réservées à l'administrateur. Les pages Front « Mes participations » et « Mon profil » sont réservées au bénévole connecté.

## Structure MVC

```
green_tunisia/
├── index.php                  Routeur (point d'entrée unique)
├── database.sql               Script de la base de données
├── config/
│   ├── Database.php           Connexion PDO (singleton)
│   └── helpers.php            Fonctions utilitaires : e(), url(), estAdmin(), dateFr()
├── models/
│   ├── Benevole.php           Requêtes SQL + validation PHP du bénévole
│   ├── Participation.php      Requêtes SQL (jointures) + règles métiers
│   └── Statistique.php        Requêtes COUNT / JOIN / GROUP BY des statistiques
├── controllers/
│   ├── Controller.php         Classe mère : render, redirect, flash, contrôle des droits
│   ├── BenevoleController.php
│   ├── ParticipationController.php   (dont exporterPdf)
│   └── StatistiqueController.php
├── views/
│   ├── layout/                header.php et footer.php (front et back)
│   ├── partials/              champs_benevole.php (champs communs aux formulaires)
│   ├── front/                 pages du bénévole
│   └── back/                  pages de l'administrateur
├── libs/fpdf/                 Librairie FPDF 1.9 (PDF en PHP pur, aucune installation)
└── assets/
    ├── css, libs, images      Template Bootstrap (inchangé)
    ├── libs/chartjs/          Chart.js 4.6.3 (fichier local, fonctionne sans Internet)
    ├── js/validation.js       Validation JavaScript des formulaires
    └── js/statistiques.js     Création du graphique Chart.js
```

## Fonctionnalités avancées

- **Statistiques** (menu « Statistiques » du back office) : total des bénévoles, total des participations, bénévoles actifs (inscrits à au moins une campagne) et graphique Chart.js du nombre de participations par campagne.
- **Export PDF** (bouton « Exporter en PDF » de l'historique) : tableau bénévole / campagne / date d'inscription, généré avec FPDF. Si un bénévole est choisi dans le filtre, seul son historique est exporté.

Les deux dépendances sont fournies dans le projet : rien à installer, pas de Composer. Les extensions PHP utilisées (`pdo_mysql`, `iconv`) sont activées par défaut dans XAMPP.

## Règles de validation (JavaScript et PHP)

- Nom et prénom : obligatoires, 2 à 50 lettres (accents, espaces, tirets, apostrophes acceptés)
- E-mail : obligatoire, format valide, unique (vérifié en PHP et par la contrainte UNIQUE en base)
- Téléphone : 8 chiffres, ne commence pas par 0 ou 1 (ex : 20123456)
- Mot de passe : au moins 8 caractères dont une lettre et un chiffre, confirmation identique
- En modification, le mot de passe n'est vérifié et changé que s'il est rempli

## Intégration avec l'équipe

- La table `campagne` du script est une version minimale pour tester. Si la table de l'étudiant 1 existe déjà, elle n'est pas modifiée (`CREATE TABLE IF NOT EXISTS`). Le module utilise seulement les colonnes `id_campagne`, `titre`, `date` et `lieu`.
- L'administrateur est un compte de la table `benevole` avec `role = 'admin'`. Si l'équipe a un module Utilisateur commun, il suffit d'adapter la fonction `estAdmin()` dans `config/helpers.php`.
