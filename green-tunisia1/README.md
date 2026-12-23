# GREEN TUNISIA — Documentation technique

Projet universitaire de deuxième année en informatique : application web de
gestion et de découverte d’initiatives environnementales, complétée par GREEN
AI, un assistant conversationnel consacré aux questions environnementales et
adapté au contexte tunisien.

Cette documentation décrit les fonctionnalités effectivement présentes dans
le code. Les possibilités indiquées comme améliorations ne sont pas
implémentées.

## 1. Objectifs et fonctionnalités du projet

GREEN TUNISIA fournit :

- un espace public de découverte des partenaires (`/?page=partenaires`) et
  des conventions (`/?page=conventions`) ;
- des pages d’administration pour les partenaires, les conventions, les
  utilisateurs, les rôles et les statistiques ;
- une authentification avec mots de passe hachés ;
- GREEN AI, accessible sans connexion, avec historique des conversations
  conservé pour les visiteurs invités comme pour les utilisateurs connectés.

L’application existante de gestion et ses contrôles d’accès sont conservés.
Les pages d’administration restent réservées aux administrateurs.

## 2. Technologies et architecture

- **Serveur :** PHP 8.1 ou supérieur (syntaxe typée moderne, propriétés
  `readonly` et type de retour `never`).
- **Base de données :** MySQL/MariaDB. La configuration locale inspectée
  utilise MariaDB 10.11.20.
- **Accès aux données :** PDO, exceptions activées et requêtes préparées
  natives.
- **Interface :** HTML/PHP, CSS et JavaScript natif (`fetch`, sans rechargement
  pendant les opérations du chat). Les ressources Bootstrap et les composants
  du thème existant sont réutilisés.
- **Serveur web local :** Apache/XAMPP ou serveur de développement PHP.

L’application suit une organisation MVC :

```mermaid
flowchart LR
    Browser[Navigateur : HTML, CSS, JavaScript]
    Router[public/index.php : routes]
    ChatController[ChatbotController]
    Repository[ChatConversation]
    Database[(MySQL / MariaDB)]
    AIService[AIService]
    Gemini[Google Gemini Interactions API]

    Browser -->|GET chatbot| Router
    Browser -->|POST JSON + CSRF| Router
    Router --> ChatController
    ChatController --> Repository
    Repository --> Database
    ChatController --> AIService
    AIService -->|HTTPS + clé côté serveur| Gemini
    AIService --> ChatController
    ChatController -->|JSON| Browser
```

Les fichiers principaux sont :

| Rôle | Fichier |
| --- | --- |
| Routage web | `public/index.php` |
| Initialisation de session, PDO et composants | `config/bootstrap.php` |
| Configuration de la base | `config/database.php` |
| Contrôleur du chatbot | `controllers/ChatbotController.php` |
| Persistance des conversations | `models/ChatConversation.php` |
| Client Gemini et identité de l’assistant | `services/AIService.php` |
| Vue du chatbot | `views/chatbot/index.php` |
| JavaScript et styles dédiés | `public/assets/js/chatbot.js`, `public/assets/css/chatbot.css` |
| Migration de l’historique | `migrations/2026_12_22_create_chat_history.sql` |

## 3. Architecture et intégration de GREEN AI

Le navigateur envoie des requêtes JSON au serveur PHP. `ChatbotController`
valide la requête, détermine le propriétaire de la conversation, persiste le
message utilisateur, appelle `AIService`, puis sauvegarde et renvoie la réponse
de l’assistant.

`AIService` effectue une requête HTTPS `POST` à l’endpoint Google
`https://generativelanguage.googleapis.com/v1beta/interactions`. Le corps JSON
sépare les champs `model`, `system_instruction` et `input`. L’authentification
utilise l’en-tête `x-goog-api-key`; la clé est lue par PHP depuis
`GEMINI_API_KEY` et n’est jamais incluse dans le code du navigateur.

Le service analyse les étapes `model_output` de la réponse et assemble leurs
blocs textuels. Une réponse JSON invalide, une structure inattendue ou une
sortie textuelle vide est traitée comme une erreur, et non comme une réponse
valide.

**Limite de contexte conversationnel :** l’historique persiste dans MySQL et
peut être rouvert dans l’interface, mais le service envoie à Gemini uniquement
le nouveau message et l’instruction système. Les messages précédents ne sont
pas transmis dans la requête suivante ; le modèle ne dispose donc pas du
contexte des anciens tours.

## 4. Modèles, reprises et erreurs

Les modèles sont configurables dans l’environnement du serveur :

| Variable | Valeur par défaut |
| --- | --- |
| `GEMINI_PRIMARY_MODEL` | `gemini-4-hydrogen` |
| `GEMINI_FALLBACK_MODEL` | `gemini-3.8-flash` |

Le service retente au maximum **deux fois** une réponse HTTP 5xx, après des
attentes exponentielles de 1 puis 2 secondes. Le modèle de secours est tenté
uniquement si, après ces reprises, le modèle principal retourne HTTP 503. Il
utilise la même politique de reprise. Les réponses HTTP 4xx, dont les erreurs
d’authentification, de requête et de quota, ne déclenchent pas ces reprises.

La connexion cURL a un délai maximal de connexion de 10 secondes et un délai
maximal de 60 secondes par requête. Les diagnostics Gemini consignés sont
limités au nom du modèle, au statut HTTP, au numéro d’erreur cURL et à la
durée ; ni clé ni en-tête sensible ne sont consignés.

Le contrôleur renvoie notamment :

- **200** avec `conversation_id` et `reply` si la réponse est obtenue et
  sauvegardée ;
- **429** lorsque le service identifie une limite de débit ou un quota épuisé ;
- **503** pour les indisponibilités du service ou les erreurs d’exécution
  cURL/PHP ;
- **400**, **403**, **413** ou **415** pour les erreurs de validation, de
  CSRF, de taille ou de type de contenu.

Les messages présentés à l’utilisateur sont volontairement génériques.
L’interface n’affiche pas le détail interne des erreurs du fournisseur.

## 5. Identité environnementale et langues

L’instruction système est définie dans `AIService` et envoyée séparément de la
saisie. Elle demande à GREEN AI de :

- se concentrer sur le climat, l’eau, la biodiversité, la pollution, les
  déchets, l’énergie et les pratiques durables ;
- prioriser la Tunisie lorsque c’est pertinent ;
- répondre dans la langue de l’utilisateur en **français, arabe ou anglais** ;
- proposer des conseils pratiques et reconnaître les incertitudes ;
- ne pas inventer des statistiques, lois, références ou informations
  d’actualité ;
- rediriger poliment les demandes sans rapport avec l’environnement.

L’instruction oriente les réponses, mais ne garantit pas l’absence d’erreurs.
L’interface rappelle à l’utilisateur de vérifier les informations
importantes.

## 6. Routes et responsabilités

`public/index.php` déclare `chatbot` et `chatbot_api` comme routes publiques,
sans retirer les protections des autres pages.

| Route | Méthode / rôle |
| --- | --- |
| `/?page=chatbot` | `GET` : affiche la page, crée ou récupère le jeton CSRF. |
| `/?page=chatbot_api` | `POST` JSON : point d’entrée des opérations du chat. |

Les actions prises en charge par l’API sont `send`, `list`, `load` et
`delete`. L’interface utilise `fetch()` avec les cookies de session et le
jeton CSRF ; elle crée des bulles distinctes pour l’utilisateur et
l’assistant, affiche un indicateur de chargement et permet de démarrer une
nouvelle conversation.

- **`ChatbotController`** : validation et CSRF, sélection de l’identité
  propriétaire, orchestration du service et de la persistance, codes HTTP et
  réponses JSON.
- **`ChatConversation`** : création, ajout, liste, lecture et suppression
  d’éléments de conversation, toujours filtrés par propriétaire.
- **`AIService`** : configuration des modèles, instruction système, cURL,
  reprises, secours, journalisation minimale et extraction de texte.

## 7. Schéma de l’historique

La migration ajoute uniquement `chat_conversations` et `chat_messages`.
L’inspection du schéma local MariaDB confirme les définitions suivantes :

### `chat_conversations`

| Colonne | Type / règle |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, clé primaire, auto-incrémentée |
| `user_id` | `INT`, nullable ; référence `utilisateur.id_user` |
| `session_id_hash` | `CHAR(64)` ASCII avec collation binaire, nullable |
| `title` | `VARCHAR(160)`, obligatoire |
| `created_at` | `DATETIME`, valeur par défaut courante |
| `updated_at` | `DATETIME`, actualisé automatiquement |

Un contrôle `CHECK` impose un seul propriétaire : soit `user_id`, soit
`session_id_hash`. Les index `idx_chat_conversations_user_updated` et
`idx_chat_conversations_session_updated` accélèrent la liste par propriétaire.
La suppression d’un utilisateur supprime ses conversations via
`ON DELETE CASCADE`.

### `chat_messages`

| Colonne | Type / règle |
| --- | --- |
| `id` | `BIGINT UNSIGNED`, clé primaire, auto-incrémentée |
| `conversation_id` | `BIGINT UNSIGNED`, référence à la conversation |
| `sender_role` | `ENUM('user', 'assistant')` |
| `content` | `MEDIUMTEXT`, obligatoire |
| `created_at` | `DATETIME`, valeur par défaut courante |

L’index `idx_chat_messages_conversation_created` facilite la lecture ordonnée.
La clé étrangère `fk_chat_messages_conversation` supprime les messages en
cascade lorsque la conversation est supprimée.

```mermaid
erDiagram
    UTILISATEUR o|--o{ CHAT_CONVERSATIONS : "possède si connecté"
    CHAT_CONVERSATIONS ||--o{ CHAT_MESSAGES : contient
    CHAT_CONVERSATIONS {
        bigint id PK
        int user_id FK "nullable"
        char session_id_hash "nullable, SHA-256"
        varchar title
        datetime created_at
        datetime updated_at
    }
    CHAT_MESSAGES {
        bigint id PK
        bigint conversation_id FK
        enum sender_role
        mediumtext content
        datetime created_at
    }
```

Un visiteur invité est identifié par le SHA-256 de son identifiant de session
PHP ; l’identifiant brut n’est pas stocké dans la table. Un utilisateur
connecté est identifié par son `user_id`, et la colonne de session est alors
nulle. Les requêtes du modèle limitent lecture, écriture et suppression à
l’identité courante. L’historique invité n’est pas transféré automatiquement
lors d’une connexion, notamment parce que l’identifiant de session est
régénéré par l’authentification.

Le titre est dérivé du premier message utilisateur : espaces normalisés,
limite de 160 caractères. Lorsqu’une erreur IA survient, le message utilisateur
peut rester enregistré sans réponse ; il est alors visible dans l’historique.

## 8. Sécurité et validation

- La clé Gemini est une variable d’environnement côté serveur ; elle ne doit
  être ni commitée, ni placée dans une vue ou un fichier accessible au
  navigateur.
- La page génère un jeton CSRF aléatoire associé à la session. Les requêtes API
  le transmettent dans `X-CSRF-Token` ; le serveur le compare avec
  `hash_equals()`.
- Le corps doit être du JSON et ne peut dépasser **16 384 octets**. Un message
  non vide, encodé en UTF-8, est limité à **2 000 caractères**.
- Les opérations SQL de l’historique utilisent PDO et des requêtes préparées.
- Le HTML de l’historique est rendu avec `textContent` côté navigateur ; le
  contenu d’une conversation n’est pas interprété comme du HTML.
- Les journaux de diagnostic Gemini ne contiennent ni clé API, ni en-tête
  d’authentification, ni corps de requête.

La variable doit être accessible au **processus PHP web**, pas seulement à un
terminal CLI. Après l’ajout ou la modification des variables d’environnement
Windows, redémarrer Apache (ou fermer puis relancer le serveur PHP depuis un
terminal qui hérite des variables). La présence de la clé dans PHP CLI ne
prouve pas sa présence dans le processus du serveur web.

## 9. Installation sur un autre ordinateur

### Prérequis

1. Installer XAMPP ou PHP 8.1+ avec les extensions PDO MySQL et cURL activées,
   ainsi qu’un serveur MySQL/MariaDB compatible.
2. Utiliser un serveur web dont le processus PHP peut accéder aux variables
   d’environnement requises.
3. Configurer la clé Gemini auprès de Google AI Studio ; ne pas l’écrire dans
   le dépôt.

### Mise en place

1. Copier le projet dans le répertoire web, par exemple
   `C:\xampp\htdocs\green-tunisia1`.
2. Créer la base `green_tunisia` et y importer le schéma de base historique de
   l’application. **Ce dépôt ne contient pas de dump complet de ce schéma** :
   il faut obtenir l’export SQL de la base de départ auprès du responsable du
   projet ou depuis une installation existante. La migration fournie concerne
   uniquement l’historique GREEN AI et ne remplace pas ce schéma de base.
3. Configurer la base si les paramètres locaux par défaut ne conviennent pas :
   `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` et `DB_PASSWORD`. Les valeurs
   par défaut sont `127.0.0.1`, `3306`, `green_tunisia`, `root` et un mot de
   passe vide ; utiliser un compte protégé hors environnement local.
4. Dans phpMyAdmin, sélectionner `green_tunisia`, importer
   `migrations/2026_12_22_create_chat_history.sql`, puis vérifier que
   `chat_conversations` et `chat_messages` existent. **Ne pas réimporter la
   migration si les tables existent déjà.**
5. Définir `GEMINI_API_KEY` dans l’environnement Windows du serveur. Les
   variables facultatives `GEMINI_PRIMARY_MODEL` et
   `GEMINI_FALLBACK_MODEL` permettent de modifier les modèles.
6. Redémarrer le serveur web pour qu’il hérite des variables.
7. Pour créer le premier administrateur, ouvrir `/setup.php`. Cette page est
   utilisable uniquement lorsque la table des utilisateurs est vide ; le mot
   de passe est haché par `password_hash()`. Une fois l’initialisation faite,
   utiliser `/?page=login`.
8. Ouvrir `/?page=chatbot` pour accéder à GREEN AI, y compris sans connexion.

Le serveur PHP de développement peut être démarré depuis la racine du projet
avec :

```powershell
& 'C:\xampp\php\php.exe' -S localhost:8080 -t public
```

L’URL locale correspondante est `http://localhost:8080/?page=chatbot`. Pour
Apache, vérifier que la réécriture définie dans `.htaccess` est activée et que
le document root ou la configuration Apache expose correctement le routeur
`public/index.php`.

## 10. Tests et résultats vérifiés

Depuis PowerShell, à la racine du projet :

```powershell
& 'C:\xampp\php\php.exe' .\tests\chat_history.php
& 'C:\xampp\php\php.exe' .\tests\chatbot_controller.php
& 'C:\xampp\php\php.exe' .\tests\ai_service_identity.php
& 'C:\xampp\php\php.exe' .\tests\ai_service_retries.php
```

- `chat_history.php` utilise la vraie base configurée : création, messages,
  lecture, isolation utilisateur/session, suppression et cascade. Il requiert
  la migration et au moins un compte existant.
- `chatbot_controller.php` utilise la base réelle et un transport IA simulé ;
  il vérifie le contrôleur, les validations, l’accès propriétaire et le cas
  d’indisponibilité Gemini.
- `ai_service_identity.php` et `ai_service_retries.php` sont des tests
  simulés ; ils vérifient l’instruction système dans les trois langues,
  l’orientation hors sujet, les reprises, les délais et le secours.
- Ces quatre scripts ont été exécutés avec succès lors des vérifications du
  projet. Des essais navigateur avec IA simulée ont également vérifié
  l’envoi, plusieurs conversations, les titres, le rechargement, la
  réouverture, la suppression, l’isolation et l’affichage mobile. Les données
  temporaires de ces essais ont été nettoyées.

Un essai réel facultatif appelle Google, peut consommer quota et dépend de la
disponibilité du fournisseur :

```powershell
& 'C:\xampp\php\php.exe' .\tests\gemini_interactions.php
```

Le script est destiné au terminal et affiche la réponse ou une erreur sûre.
Ne pas exécuter ce test comme substitut aux tests simulés lors de chaque
validation.

### Résultats réels de l’intégration Gemini

Lors d’un essai réel contrôlé daté du **22 décembre 2026**, l’API a fini par
répondre avec `gemini-3.8-flash`, après des HTTP 503 du modèle principal
`gemini-4-hydrogen` et un 503 initial du modèle de secours. La réponse finale
était HTTP 200 ; la durée totale observée était d’environ **63,7 secondes**.
Cela confirme un succès réel ponctuel, pas une disponibilité garantie.

Lors d’un diagnostic web ultérieur le même jour, une requête vers l’API
chatbot a échoué en **14 ms** avec HTTP 503. Le processus de serveur PHP
inspecté était `cli-server` et ne pouvait pas lire `GEMINI_API_KEY`, alors que
PHP CLI le pouvait. La requête n’a donc jamais atteint Gemini. Avant une
démonstration, vérifier que la variable est disponible au processus web et
prévoir une réponse lente ou une indisponibilité du fournisseur.

## 11. Limites et améliorations futures

### Limites actuelles

- La disponibilité et la latence de Gemini dépendent du fournisseur et du
  modèle : des HTTP 503 et une réponse dépassant une minute ont été observés.
- Le secours est déclenché par HTTP 503 après les reprises du modèle principal,
  pas par toute erreur de transport ou tout statut 5xx.
- Le contexte des messages précédents n’est pas envoyé à Gemini, même si
  l’historique est persisté et affichable.
- Les conversations invitées appartiennent à une session PHP et ne sont pas
  migrées vers un compte lors de la connexion.
- Les tests d’intégration nécessitent une base locale et un compte utilisateur
  déjà présent ; le jeu de comptes de la machine de développement n’en
  contenait qu’un lors des tests.
- Un test Gemini réel valide le fournisseur à un instant donné uniquement.

### Non implémenté — pistes d’évolution

- Transmettre un contexte conversationnel sélectionné au modèle.
- Ajouter une recherche documentaire/RAG, qui n’est pas présente.
- Transférer de manière contrôlée l’historique invité après connexion.
- Améliorer l’observabilité et la stratégie de délai pour les réponses lentes.

Ces pistes ne font pas partie des fonctionnalités actuellement garanties.

## 12. Documentation Google Gemini

- [Interactions API — guide](https://ai.google.dev/gemini-api/docs/interactions)
- [Interactions API — référence de création](https://aistudio.google.com/api-reference/interactions-api/create-interaction)
- [Catalogue des modèles Gemini](https://ai.google.dev/gemini-api/docs/models)
- [Gestion des clés API Gemini](https://ai.google.dev/gemini-api/docs/api-key)
