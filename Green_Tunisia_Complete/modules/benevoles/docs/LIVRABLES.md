# Livrables - Module Gestion des bénévoles (Étudiant 3)

Ce document accompagne le projet final. Il contient (section 8 : fonctionnalités avancées) : l'analyse des deux versions, la liste des fichiers ajoutés et modifiés, le tableau de conformité, les scénarios de test, une proposition de commits Git, les tâches GitHub Projects et une explication du module pour la présentation.

---

## 1. Analyse des deux versions reçues

| Élément | `green_tunisia_benevoles.zip` | `etudiant3.zip` | Version finale |
|---|---|---|---|
| Design | CSS simple (`assets/style.css`) | Template Bootstrap 5 (sidebar admin, navbar verte) | Template Bootstrap de `etudiant3` |
| `models/Participation.php` | Présent | **Absent** : le contrôleur Participation plantait (classe introuvable) | Récupéré puis complété (UPDATE, règles métiers) |
| `database.sql` | Présent | **Absent** | Récupéré puis complété (rôle admin, comptes de test) |
| `README.md` | Présent | Absent | Réécrit |
| Page historique (back) | Ancien style | Ancien style (non migrée vers Bootstrap) | Migrée vers Bootstrap + actions CRUD |
| Contrôleurs, modèle Benevole | Identiques (seuls des commentaires différaient) | Identiques | Complétés |
| UPDATE d'une participation | Absent | Absent | Ajouté (front et back) |
| CRUD participation en back office | Lecture seule | Lecture seule | Complet |
| Ajout d'un bénévole en back office | Absent | Absent | Ajouté |
| Validation JavaScript | Absente | Absente | `assets/js/validation.js` |
| Protection du back office | Aucune (README : « non protégé ») | Aucune | Rôle admin + contrôle dans chaque action |
| Annulation d'une participation passée | Bloquée seulement dans la vue (bouton caché) | Idem | Bloquée aussi côté serveur |

## 2. Fichiers ajoutés et modifiés (par rapport à `etudiant3.zip`)

### Fichiers ajoutés
| Fichier | Rôle |
|---|---|
| `database.sql` | Script complet de la base (repris de l'autre version et complété) |
| `README.md` | Installation XAMPP, comptes, routes, structure |
| `docs/LIVRABLES.md` | Ce document |
| `models/Participation.php` | Modèle Participation (repris de l'autre version et complété) |
| `assets/js/validation.js` | Validation JavaScript des formulaires |
| `views/back/benevole/ajouter.php` | Formulaire d'ajout d'un bénévole (admin) |
| `views/back/participation/form.php` | Formulaire ajout / modification d'une participation (admin) |
| `views/front/participation/modifier.php` | Formulaire de modification de sa participation (bénévole) |

### Fichiers modifiés
| Fichier | Modification |
|---|---|
| `index.php` | Fuseau horaire Africa/Tunis, refus des méthodes `__...`, commentaires |
| `config/helpers.php` | Ajout de `estAdmin()` et `dateFr()` |
| `controllers/Controller.php` | Ajout de `exigerAdmin()` ; `exigerConnexion()` renvoie l'admin vers le back office |
| `controllers/BenevoleController.php` | Rôle en session, validation de la connexion, action `ajouter`, protection admin |
| `controllers/ParticipationController.php` | Actions `modifier`, `ajouter`, `editer`, `supprimer`, messages d'erreur, protection admin |
| `models/Benevole.php` | Validation renforcée (nom, téléphone, mot de passe), rôle, suppression limitée aux bénévoles |
| `views/layout/header.php` | Liens admin (ajout bénévole/participation, déconnexion), lien « Administration » |
| `views/layout/footer.php` | Inclusion de `validation.js` |
| `views/partials/champs_benevole.php` | Texte d'aide du mot de passe |
| `views/front/benevole/connexion.php` | Messages d'erreur par champ, validation JS |
| `views/front/benevole/inscription.php`, `profil.php` | Branchement de la validation JS |
| `views/front/benevole/mes_participations.php` | Bouton « Modifier », format des dates |
| `views/back/benevole/liste.php` | Bouton « Ajouter » |
| `views/back/benevole/edit.php` | Branchement de la validation JS |
| `views/back/participation/historique.php` | Design Bootstrap, colonnes lieu/e-mail, boutons Ajouter / Modifier / Supprimer |

### Fichiers non modifiés
`config/Database.php`, tout le dossier `assets/css`, `assets/libs`, `assets/images`, `assets/js/auth.js`, `assets/js/dashboard.js`. Aucun fichier d'un autre étudiant n'est présent ou modifié ; la table `campagne` (étudiant 1) n'est créée que si elle n'existe pas.

## 3. Tableau de conformité

> L'e-mail de l'enseignante n'était pas joint : ce tableau reprend les exigences listées dans la demande.

| # | Exigence | Statut | Où |
|---|---|---|---|
| 1.1 | Fusion : design de `etudiant3`, fonctionnalités manquantes récupérées | Conforme | Voir section 1 |
| 2.1 | CRUD Bénévole - Create | Conforme | Front `benevole/inscription`, Back `benevole/ajouter` |
| 2.2 | CRUD Bénévole - Read | Conforme | Front `benevole/profil`, Back `benevole/liste` (+ recherche) |
| 2.3 | CRUD Bénévole - Update | Conforme | Front `benevole/profil`, Back `benevole/modifier` |
| 2.4 | CRUD Bénévole - Delete | Conforme | Back `benevole/supprimer` (POST + confirmation, cascade) |
| 2.5 | CRUD Participation - Create | Conforme | Front `participation/inscrire`, Back `participation/ajouter` |
| 2.6 | CRUD Participation - Read | Conforme | Front `participation/mesParticipations`, Back `participation/historique` |
| 2.7 | CRUD Participation - Update | Conforme | Front `participation/modifier`, Back `participation/editer` |
| 2.8 | CRUD Participation - Delete | Conforme | Front `participation/annuler`, Back `participation/supprimer` |
| 2.9 | Jointure SQL entre les entités | Conforme | `Participation::historique()` (3 tables), `parBenevole()`, `trouverParId()`, `Benevole::tous()` (LEFT JOIN + COUNT) |
| 2.10 | Front et Back avec droits des utilisateurs | Conforme | `exigerConnexion()`, `exigerAdmin()` |
| 3.1 | Validation JavaScript | Conforme | `assets/js/validation.js` |
| 3.2 | Validation PHP | Conforme | `Benevole::valider()`, `BenevoleController::connexion()`, `Participation::verifierInscription()` |
| 3.3 | Champs obligatoires | Conforme | JS + PHP |
| 3.4 | Format et unicité de l'e-mail | Conforme | Format JS + PHP ; unicité PHP (`emailExiste`) + contrainte UNIQUE |
| 3.5 | Téléphone | Conforme | 8 chiffres, 1er chiffre 2 à 9 (JS + PHP) |
| 3.6 | Mot de passe | Conforme | 8 caractères min., une lettre, un chiffre, confirmation (JS + PHP) |
| 3.7 | Erreurs dans les templates existants | Conforme | Classes Bootstrap `is-invalid` / `invalid-feedback` |
| 3.8 | Pas uniquement HTML natif | Conforme | Formulaires en `novalidate`, aucun attribut `required` utilisé |
| 4.1 | Pas d'inscription multiple | Conforme | `verifierInscription()` + contrainte `uq_benevole_campagne` |
| 4.2 | Pas d'inscription à une campagne passée | Conforme | `verifierInscription()` |
| 4.3 | Pas d'annulation d'une participation passée | Conforme | `verifierModifiable()` (serveur) + bouton masqué (vue) |
| 4.4 | Un bénévole n'agit que sur ses participations | Conforme | `verifierModifiable()` avec `$idProprietaire` |
| 4.5 | Fonctionnalités admin protégées | Conforme | `exigerAdmin()` au début de chaque action back ; suppressions en POST |
| 4.6 | Cohérence des données | Conforme | Clés étrangères + CASCADE, vérification de l'existence du bénévole et de la campagne, admin exclu des participations |
| 5.1 | MVC strict | Conforme | SQL uniquement dans `models/`, HTML uniquement dans `views/` |
| 5.2 | POO | Conforme | Classes `Database`, `Benevole`, `Participation`, `Controller` (abstraite) et héritage |
| 5.3 | PDO + requêtes préparées | Conforme | Toutes les requêtes utilisent `prepare()` + paramètres nommés |
| 5.4 | `password_hash` / `password_verify` | Conforme | `Benevole::creer()`, `modifier()`, `BenevoleController::connexion()` |
| 5.5 | `database.sql` XAMPP / phpMyAdmin | Conforme | Testé par import dans MariaDB 10.11 (XAMPP utilise aussi MariaDB) |
| 5.6 | Routes, chemins, imports | Conforme | Toutes les routes testées (section 4) |
| 6 | Design conservé, code simple, commentaires FR sans emojis, pas de framework | Conforme | |

## 4. Scénarios de test

Préparation : importer `database.sql`, puis utiliser les comptes du README. Les dates des campagnes sont calculées par rapport au jour de l'import (campagnes 1, 2, 4 à venir ; campagne 3 passée).

### 4.1 CRUD Bénévole
| # | Scénario | Résultat attendu |
|---|---|---|
| B1 | Inscription avec tous les champs vides | 5 messages « obligatoire » sous les champs (JS, rien n'est envoyé) |
| B2 | Prénom « A », e-mail « abc », téléphone « 0123 », mot de passe « abc » | Messages de format sous chaque champ |
| B3 | Mot de passe et confirmation différents | « Les deux mots de passe ne correspondent pas. » |
| B4 | E-mail `SAMI.TRABELSI@mail.tn` (déjà utilisé, majuscules) | « Cette adresse e-mail est déjà utilisée. » (PHP), champs conservés |
| B5 | Inscription valide | Compte créé, connecté, redirigé vers « Mes participations » ; dans phpMyAdmin le mot de passe commence par `$2y$` |
| B6 | Profil : changer le téléphone sans mot de passe | « Votre profil a été mis à jour. », ancien mot de passe toujours valide |
| B7 | Profil : mettre l'e-mail d'un autre bénévole | Erreur d'unicité |
| B8 | Admin : Ajouter un bénévole | Il apparaît dans la liste |
| B9 | Admin : Modifier avec un nouveau mot de passe | Le bénévole peut se connecter avec le nouveau mot de passe |
| B10 | Admin : Rechercher « mans » | Seule Ines Mansouri apparaît |
| B11 | Admin : Supprimer un bénévole qui a des participations | Confirmation, puis le bénévole et ses participations disparaissent |

### 4.2 CRUD Participation
| # | Scénario | Résultat attendu |
|---|---|---|
| P1 | Sami : « S'inscrire » à « Nettoyage du lac de Bizerte » | La campagne passe dans « Mes participations » |
| P2 | Sami : « Modifier » sa participation de La Marsa vers Ain Draham | « Votre participation a été modifiée. » |
| P3 | Sami : « Annuler » une participation à venir | « Votre participation est annulée. » |
| P4 | Admin : historique | Toutes les participations avec nom du bénévole, e-mail, campagne, lieu, dates |
| P5 | Admin : filtrer par bénévole | Seules ses participations |
| P6 | Admin : Ajouter une participation sans rien choisir | Messages JS « Veuillez choisir... » |
| P7 | Admin : Ajouter / Modifier / Supprimer une participation à venir | Messages de succès, historique mis à jour |

### 4.3 Règles métiers
| # | Scénario | Résultat attendu |
|---|---|---|
| R1 | S'inscrire deux fois à la même campagne (renvoyer le formulaire, ou admin) | « ... déjà inscrit à cette campagne. » |
| R2 | Inscription à la campagne 3 (passée) | « Cette campagne est déjà passée : inscription impossible. » |
| R3 | Annuler / modifier la participation de Sami à la campagne 3 | Bouton remplacé par « Terminée » ; si on force la requête : refus « déjà passée » |
| R4 | Connecté en Sami, ouvrir `participation/modifier&id=<id d'une participation d'Ines>` | « Vous ne pouvez agir que sur vos propres participations. » |
| R5 | Ouvrir `benevole/liste` sans être connecté, puis connecté en bénévole | Redirection vers la connexion, « Accès réservé à l'administrateur » |
| R6 | Admin : inscrire le compte admin (id 1) à une campagne | Refusé (« Ce bénévole n'existe pas. ») |
| R7 | Admin : `benevole/modifier&id=1` ou supprimer l'id 1 | « Bénévole introuvable. » |
| R8 | Ouvrir l'URL de suppression en GET | Rien n'est supprimé (POST obligatoire) |

### 4.4 Tests réellement exécutés
Les scénarios ci-dessus ont été automatisés et exécutés sur PHP 8.3 + MariaDB 10.11 (serveur PHP intégré, pas XAMPP) : **56 vérifications côté serveur réussies sur 56**. La validation JavaScript a été testée dans Chromium (inscription, connexion, participation) : les formulaires invalides ne sont pas envoyés et les messages s'affichent sous les champs. Les tests n'ont pas été exécutés sous Windows / XAMPP.

## 5. Proposition de commits Git

Ces commits sont une proposition pour enregistrer le travail par étapes ; ils ne correspondent pas à un historique existant.

```bash
git add database.sql models/Participation.php
git commit -m "feat(participation): ajout du modele Participation et du script database.sql manquants"

git add models/Benevole.php
git commit -m "feat(benevole): validation PHP renforcee (nom, telephone, mot de passe) et role"

git add config/helpers.php controllers/Controller.php index.php
git commit -m "feat(securite): protection du back office par role administrateur"

git add controllers/BenevoleController.php views/back/benevole/ajouter.php views/back/benevole/liste.php views/front/benevole/connexion.php
git commit -m "feat(benevole): ajout d'un benevole en back office et validation de la connexion"

git add controllers/ParticipationController.php views/front/participation/ views/front/benevole/mes_participations.php
git commit -m "feat(participation): modification et annulation de ses participations avec regles metiers"

git add views/back/participation/
git commit -m "feat(participation): CRUD complet en back office et historique au design Bootstrap"

git add assets/js/validation.js views/layout/ views/partials/ views/front/benevole/inscription.php views/front/benevole/profil.php views/back/benevole/edit.php
git commit -m "feat(validation): validation JavaScript des formulaires avec messages Bootstrap"

git add README.md docs/
git commit -m "docs: README d'installation XAMPP et livrables du module"
```

## 6. Tâches pour GitHub Projects

| Tâche | Colonne |
|---|---|
| Fusionner les deux versions du module (design etudiant3 + fichiers manquants) | Done |
| Créer le script `database.sql` (benevole, participation, données de test) | Done |
| CRUD Bénévole - Front office (inscription, profil) | Done |
| CRUD Bénévole - Back office (liste, ajout, modification, suppression) | Done |
| CRUD Participation - Front office (inscrire, modifier, annuler) | Done |
| CRUD Participation - Back office (historique, ajout, modification, suppression) | Done |
| Jointures SQL participation / bénévole / campagne | Done |
| Validation JavaScript des formulaires | Done |
| Validation PHP et unicité de l'e-mail | Done |
| Règles métiers (doublon, campagne passée, propriétaire) | Done |
| Protection du back office (rôle administrateur) | Done |
| README et documentation | Done |
| Tester l'installation sous XAMPP (Windows) | To do |
| Intégrer la vraie table `campagne` de l'étudiant 1 | To do |
| Harmoniser la connexion admin avec le module Utilisateur de l'équipe (si existant) | To do |

## 7. Explication du module (pour la présentation)

### Architecture MVC
- **Routeur `index.php`** : toutes les requêtes arrivent ici. Il lit `controller` et `action` dans l'URL, crée le bon contrôleur et appelle la méthode. Exemple : `index.php?controller=participation&action=historique` appelle `ParticipationController::historique()`.
- **Modèles (`models/`)** : seuls endroits où il y a du SQL. Ils utilisent PDO avec des requêtes préparées (`prepare` + `execute`), ce qui empêche les injections SQL. Le modèle `Participation` contient aussi les règles métiers.
- **Contrôleurs (`controllers/`)** : ils reçoivent la requête, vérifient les droits, appellent le modèle, puis choisissent la vue. Ils héritent de `Controller` qui fournit `render()`, `redirect()`, `flash()`, `exigerConnexion()` et `exigerAdmin()`.
- **Vues (`views/`)** : uniquement du HTML avec un peu de PHP d'affichage. Toutes les valeurs passent par `e()` (htmlspecialchars) contre le XSS.

Exemple complet : le bénévole clique sur « S'inscrire » → formulaire POST vers `participation/inscrire` → le contrôleur vérifie qu'il est connecté → le modèle vérifie les règles puis fait l'INSERT → le contrôleur met un message flash et redirige vers « Mes participations ».

### Les deux entités et leur relation
- Un bénévole peut avoir plusieurs participations ; une participation concerne un seul bénévole et une seule campagne. `participation` est donc la table d'association entre `benevole` et `campagne` (relation plusieurs-à-plusieurs).
- Clés étrangères avec `ON DELETE CASCADE` : supprimer un bénévole supprime ses participations.
- Contrainte `UNIQUE (id_benevole, id_campagne)` : la base refuse elle-même un doublon.

### Les jointures
- `Participation::historique()` : `participation INNER JOIN benevole INNER JOIN campagne` pour afficher dans une seule ligne le nom du bénévole, le titre de la campagne et les dates.
- `Participation::parBenevole()` : `participation INNER JOIN campagne` filtré sur le bénévole connecté.
- `Benevole::tous()` : `benevole LEFT JOIN participation` + `COUNT` + `GROUP BY` pour compter les participations de chaque bénévole. On utilise LEFT JOIN pour garder aussi les bénévoles qui n'ont aucune participation (compteur à 0) ; un INNER JOIN les ferait disparaître.

### Les règles métiers
Elles sont dans le modèle `Participation`, dans deux méthodes privées réutilisées par le front et le back :
- `verifierInscription()` : le bénévole existe, la campagne existe, la campagne n'est pas passée, pas de doublon.
- `verifierModifiable()` : la participation existe, elle appartient au bénévole connecté (sauf pour l'admin), sa campagne n'est pas passée.
Elles sont vérifiées côté serveur même si le bouton est caché dans la vue, car un utilisateur peut envoyer une requête à la main.

### Sécurité
- Mots de passe : `password_hash()` à l'enregistrement, `password_verify()` à la connexion ; on ne stocke jamais le mot de passe en clair.
- Session : `session_regenerate_id(true)` après la connexion ; le rôle est stocké dans `$_SESSION['role']`.
- Droits : `exigerAdmin()` au début de chaque action du back office, `exigerConnexion()` pour l'espace bénévole.
- Suppressions uniquement en POST, avec confirmation JavaScript.

### Double validation
La validation JavaScript améliore le confort (erreurs affichées immédiatement, pas de rechargement). La validation PHP est la vraie protection, car le JavaScript peut être désactivé. L'unicité de l'e-mail ne peut être vérifiée qu'en PHP, car elle demande d'interroger la base.

### Questions probables et réponses courtes
- *Pourquoi le rôle admin dans la table benevole ?* Pour rester simple : une seule table de comptes et une seule page de connexion ; le rôle décide de l'espace accessible.
- *Pourquoi refuser l'annulation d'une campagne passée ?* La participation fait partie de l'historique de l'association ; elle doit être conservée.
- *Que se passe-t-il si deux requêtes inscrivent le même bénévole en même temps ?* La contrainte UNIQUE en base refuse la deuxième insertion.
- *Où est la jointure ?* Dans `models/Participation.php`, méthode `historique()`, affichée dans le back office « Historique participations ».

---

## 8. Fonctionnalités avancées : statistiques et export PDF

La structure de la base n'a pas été modifiée. Tous les CRUD et règles métiers existants sont conservés (56 tests de non-régression réussis).

### Fichiers ajoutés
| Fichier | Rôle |
|---|---|
| `models/Statistique.php` | Requêtes COUNT, JOIN, GROUP BY |
| `controllers/StatistiqueController.php` | Action `index` (admin uniquement) |
| `views/back/statistique/index.php` | Cartes des chiffres + canvas du graphique |
| `assets/js/statistiques.js` | Création du graphique Chart.js |
| `assets/libs/chartjs/chart.umd.min.js` + `LICENSE.md` | Chart.js 4.6.3 (licence MIT) |
| `views/back/participation/historique_pdf.php` | Construction du PDF avec FPDF |
| `libs/fpdf/` (`fpdf.php`, `font/`, `license.txt`) | FPDF 1.9 (licence libre) |

### Fichiers modifiés
| Fichier | Modification |
|---|---|
| `index.php` | Ajout du contrôleur `statistique` dans la liste des routes |
| `controllers/ParticipationController.php` | Ajout de l'action `exporterPdf()` |
| `views/back/participation/historique.php` | Bouton « Exporter en PDF » |
| `views/layout/header.php` | Lien « Statistiques » dans la sidebar admin |
| `README.md` | Routes, structure, dépendances |

### Statistiques : fonctionnement
1. `StatistiqueController::index()` vérifie que l'utilisateur est admin, puis appelle le modèle.
2. `Statistique` exécute 4 requêtes préparées :
   - `COUNT(*)` des bénévoles (`role = 'benevole'`) ;
   - `COUNT(*)` des participations ;
   - bénévoles actifs : `COUNT(DISTINCT p.id_benevole)` sur `participation INNER JOIN benevole`. Le `DISTINCT` compte une seule fois un bénévole qui a plusieurs participations ;
   - participations par campagne : `campagne LEFT JOIN participation` + `GROUP BY` campagne + `COUNT(p.id_participation)`. Le `LEFT JOIN` garde les campagnes sans participant (valeur 0).
3. Le contrôleur sépare les titres et les nombres en deux tableaux PHP.
4. La vue les écrit en JSON dans les attributs `data-titres` et `data-valeurs` du `<canvas>` (avec `json_encode` puis `e()`).
5. `statistiques.js` lit ces attributs et crée un diagramme en barres avec `new Chart(...)`.

Définition retenue : un bénévole **actif** est un bénévole inscrit à au moins une campagne.

### Export PDF : fonctionnement
1. Le bouton de l'historique appelle `participation/exporterPdf` (avec `id_benevole` si un filtre est choisi).
2. `ParticipationController::exporterPdf()` vérifie le rôle admin et réutilise `Participation::historique()` : c'est la même jointure que la page HTML, donc pas de code SQL en double.
3. Le contrôleur charge `libs/fpdf/fpdf.php` puis la vue `historique_pdf.php`.
4. La vue crée un objet `FPDF`, écrit un titre, puis une ligne `Cell()` par participation (bénévole, campagne, date d'inscription), et le total.
5. FPDF ne gère pas l'UTF-8 : le texte est converti avec `iconv('UTF-8', 'windows-1252//TRANSLIT', ...)` pour garder les accents.
6. `Output('D', ...)` envoie le fichier en téléchargement, nommé `historique_participations_AAAA-MM-JJ.pdf`.

Pourquoi FPDF : un seul fichier PHP, aucune installation ni Composer, compatible avec toutes les versions de XAMPP.

### Scénarios de test
| # | Scénario | Résultat attendu |
|---|---|---|
| S1 | Ouvrir `statistique/index` sans être connecté, puis connecté en bénévole | Redirection vers la connexion |
| S2 | Admin : menu « Statistiques » avec les données de test | 2 bénévoles, 3 participations, 2 actifs ; barres 1, 1, 1, 0 |
| S3 | Créer un bénévole sans participation | Total +1, actifs inchangés |
| S4 | Ce bénévole s'inscrit à une campagne | Participations +1, actifs +1, barre de la campagne +1 |
| E1 | Ouvrir `participation/exporterPdf` sans être admin | Pas de PDF, redirection vers la connexion |
| E2 | Admin : « Exporter en PDF » dans l'historique | Téléchargement d'un PDF avec toutes les participations et le total |
| E3 | Filtrer sur Sami Trabelsi puis exporter | Le PDF ne contient que Sami |
| E4 | Vérifier les accents dans le PDF | « Bénévole », « tri sélectif », « à Ain Draham » corrects |

### Tests réellement exécutés
Exécutés sur PHP 8.3 + MariaDB 10.11 (serveur PHP intégré, pas XAMPP sous Windows) :
- 19 vérifications automatiques sur les nouvelles fonctionnalités, toutes réussies. Les chiffres des cartes et du graphique ont été comparés à des requêtes SQL écrites séparément, et le texte du PDF a été extrait avec `pdftotext` ;
- 56 tests de non-régression (CRUD et règles métiers), tous réussis ;
- dans Chromium : le graphique se crée sans erreur JavaScript ; le rendu de la page et du PDF a été vérifié par capture d'écran.

### Commits proposés
```bash
git add models/Statistique.php controllers/StatistiqueController.php views/back/statistique/ assets/js/statistiques.js assets/libs/chartjs/ index.php views/layout/header.php
git commit -m "feat(statistiques): tableau de bord admin avec Chart.js (COUNT, JOIN, GROUP BY)"

git add libs/fpdf/ views/back/participation/historique_pdf.php views/back/participation/historique.php controllers/ParticipationController.php
git commit -m "feat(participation): export PDF de l'historique avec FPDF"

git add README.md docs/LIVRABLES.md
git commit -m "docs: documentation des statistiques et de l'export PDF"
```

### Tâches GitHub Projects
| Tâche | Colonne |
|---|---|
| Statistiques back office (cartes + graphique Chart.js) | Done |
| Export PDF de l'historique des participations (FPDF) | Done |
| Tester les statistiques et l'export PDF sous XAMPP (Windows) | To do |
