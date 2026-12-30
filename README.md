# GREEN TUNISIA

Application web de gestion et de découverte d’initiatives environnementales en Tunisie, avec un espace public et un back-office réservé aux administrateurs.

## 1. Technologies

- **PHP 8.1+**, architecture MVC personnalisée, PDO et MariaDB.
- **HTML, CSS et JavaScript** pour l’interface ; composants **Bootstrap**.
- **Google Gemini** pour l’assistant environnemental GREEN AI.

## 2. Les cinq modules

1. **Bénévoles** — Inscription en ligne et profil lié au compte utilisateur. Côté administration : recherche, consultation, modification et suppression des profils.
2. **Campagnes et participations** — Consultation et recherche des campagnes, détails et places disponibles. Les bénévoles peuvent s’inscrire, modifier ou annuler leur participation ; l’administration gère les campagnes, statuts, capacités et participations, avec exports CSV/PDF et statistiques.
3. **Partenaires et conventions** — Consultation publique des partenaires et conventions ; gestion administrative des fiches et des dates de convention.
4. **Dons et donateurs** — Formulaire public pour enregistrer un don financier, matériel ou en nature ; gestion des donateurs et des dons, classement et badges selon les montants. Aucun paiement en ligne n’est intégré.
5. **Articles et communauté** — Articles classés par catégorie, recherche, filtres et tris ; vues, temps de lecture, notes et commentaires. L’administration gère articles, catégories et commentaires, avec téléversement d’images.

**Fonctions transversales :** authentification et rôles, gestion des utilisateurs, tableau de bord, statistiques générales et journal d’activité.

## 3. Installation

1. Installer **XAMPP** avec PHP **8.1 ou supérieur**. Vérifier que les extensions PHP `pdo_mysql`, `curl` et `mbstring` sont activées.
2. Cloner le dépôt dans le répertoire de travail, par exemple :
   ```text
   git clone <URL_DU_DEPOT> C:\xampp\htdocs\green-tunisia
   ```
3. Dans phpMyAdmin, créer une base **vide** nommée `green_tunisia`, puis la sélectionner.
4. Importer `green_tunisia.sql` dans cette base.

**Vérification du dump :** `green_tunisia.sql` contient les 16 tables de l’application et les colonnes requises par le code actuel, notamment les évaluations/commentaires, les champs avancés des campagnes et participations, le lien bénévole-utilisateur et les deux tables d’historique GREEN AI. Une installation neuve ne nécessite **aucune migration**.

La connexion utilise `config/database.php`. Si la configuration locale diffère, définir `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` et `DB_PASSWORD` dans l’environnement PHP.

## 4. Lancement local

Démarrer **MySQL** dans le panneau de contrôle XAMPP. Depuis la racine du projet, définir la clé Gemini dans le terminal qui lancera le serveur (remplacer le texte indicatif localement ; ne pas le commiter).

**PowerShell :**
```powershell
$env:GEMINI_API_KEY = "VOTRE_CLE_GEMINI"
& 'C:\xampp\php\php.exe' -S localhost:8000 -t public
```

**Git Bash :**
```bash
export GEMINI_API_KEY="VOTRE_CLE_GEMINI"
/c/xampp/php/php.exe -S localhost:8000 -t public
```

Ouvrir ensuite <http://localhost:8000/>. Apache n’est pas nécessaire avec ce serveur PHP intégré.

## 5. Routes

Les actions de formulaire sont envoyées en `POST` sur la même URL ; elles ne constituent pas des routes distinctes. Les pages d’administration exigent le rôle administrateur.

| URL | Description | Accès |
|---|---|---|
| `/` | Accueil (partenaires ; tableau de bord pour un administrateur connecté) | Public |
| `/?page=login` | Connexion | Public |
| `/?page=logout` | Déconnexion | Public |
| `/?page=register` | Inscription bénévole | Public |
| `/?page=partenaires` | Liste publique des partenaires | Public |
| `/?page=conventions` | Liste publique des conventions | Public |
| `/?page=faire_don` | Enregistrer un don public | Public |
| `/?page=articles` | Liste et recherche d’articles | Public |
| `/?page=article&id={id}` | Lire, noter ou commenter un article | Public |
| `/?page=campagnes` | Liste et recherche de campagnes | Public |
| `/?page=campagne&id={id}` | Détail d’une campagne | Public |
| `/?page=chatbot` | Interface GREEN AI | Public |
| `/?page=chatbot_api` | API JSON GREEN AI (`POST`) | Public |
| `/?page=dashboard` | Tableau de bord | Admin |
| `/?page=users` | Liste et gestion des utilisateurs | Admin |
| `/?page=user_create` | Créer un utilisateur | Admin |
| `/?page=user_edit&id={id}` | Modifier un utilisateur | Admin |
| `/?page=user_show&id={id}` | Consulter un utilisateur | Admin |
| `/?page=roles` | Gérer les rôles | Admin |
| `/?page=statistics` | Statistiques générales | Admin |
| `/?page=statistiques_benevoles` | Statistiques bénévoles | Admin |
| `/?page=gestion_partenaires` | Gérer les partenaires | Admin |
| `/?page=gestion_conventions` | Gérer les conventions | Admin |
| `/?page=gestion_benevoles` | Gérer les bénévoles | Admin |
| `/?page=benevole_create` | Créer un bénévole | Admin |
| `/?page=benevole_edit&id={id}` | Modifier un bénévole | Admin |
| `/?page=gestion_participations` | Gérer les participations | Admin |
| `/?page=participation_create` | Ajouter une participation | Admin |
| `/?page=participation_edit&id={id}` | Modifier une participation | Admin |
| `/?page=export_participations_pdf` | Export PDF de l’historique de participations | Admin |
| `/?page=export_participations_csv` | Export CSV des participations | Admin |
| `/?page=gestion_campagnes` | Gérer les campagnes | Admin |
| `/?page=campagne_create` | Créer une campagne | Admin |
| `/?page=campagne_edit&id={id}` | Modifier une campagne | Admin |
| `/?page=gestion_donateurs` | Gérer les donateurs | Admin |
| `/?page=gestion_dons` | Gérer les dons | Admin |
| `/?page=gestion_articles` | Gérer les articles | Admin |
| `/?page=article_create` | Créer un article | Admin |
| `/?page=article_edit&id={id}` | Modifier un article | Admin |
| `/?page=gestion_categories` | Gérer les catégories | Admin |
| `/?page=gestion_commentaires` | Modérer les commentaires | Admin |
| `/?page=mes_participations` | Gérer ses inscriptions aux campagnes | Bénévole |
| `/?page=export_mes_participations_csv` | Exporter ses participations en CSV | Bénévole |
| `/?page=profil` | Consulter et modifier son profil | Connecté |

Les pages bénévoles requièrent un compte lié à un profil bénévole. Toute valeur `page` inconnue affiche la page 404.

## 6. Comptes et accès

- **Bénévole :** créer un compte depuis `/?page=register`, puis se connecter via `/?page=login`. L’inscription attribue le rôle bénévole, jamais le rôle administrateur.
- **Administrateur :** `/setup.php` permet de créer le premier compte admin uniquement si la table `utilisateur` est vide. Le dump contient des données de comptes ; après son import, utiliser un compte admin existant ou demander à un administrateur de créer/attribuer le rôle depuis la gestion des utilisateurs.

## 7. GREEN AI

GREEN AI répond sur les sujets environnementaux, en français, arabe ou anglais, avec une priorité au contexte tunisien. Il utilise `GEMINI_API_KEY`, configurée côté serveur.

- Délai cURL : connexion **10 s**, requête **120 s** ; limite d’exécution PHP relevée à **750 s** pour l’appel IA.
- Jusqu’à **2 reprises** sur les réponses HTTP 5xx, après 1 puis 2 secondes ; modèle de secours uniquement après un HTTP 503 du modèle principal.
- Message limité à **2 000 caractères** (requête JSON : **16 384 octets**).
- L’historique est conservé, mais les messages précédents ne sont pas transmis au modèle : chaque réponse est générée sans contexte des tours antérieurs. L’assistant ne garantit ni exactitude ni actualité et ne remplace pas une source officielle.

## 8. Équipe

- Étudiant·e 1 — **[Nom à compléter]** — Module : Bénévoles
- Étudiant·e 2 — **[Nom à compléter]** — Module : Campagnes et participations
- Étudiant·e 3 — **[Nom à compléter]** — Module : Partenaires et conventions
- Étudiant·e 4 — **[Nom à compléter]** — Module : Dons et donateurs
- Étudiant·e 5 — **[Nom à compléter]** — Module : Articles et communauté
