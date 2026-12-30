# Green Tunisia (étape 1)

## Installation (XAMPP, PHP 8.1 ou plus)
1. Copier le dossier dans `htdocs/`.
2. Démarrer Apache et MySQL.
3. Importer `database/green_tunisia.sql` dans phpMyAdmin, de préférence sans base `green_tunisia` existante (sinon sauvegarder avant).
4. Ouvrir http://localhost/Green_Tunisia_Complete/

## Comptes
Ouvrir le site puis « Créer un compte ». Le premier compte créé est l'administrateur (si aucun utilisateur n'existe déjà). Un seul compte sert pour tout le site.
Chatbot : définir `GEMINI_API_KEY`.

## Fonctionnalités regroupées
Articles, avis et commentaires ; campagnes, participations et export CSV ; bénévoles, statistiques et export PDF ;
dons et donateurs ; partenaires, conventions, utilisateurs, rôles, tableau de bord et chatbot.

## Ce qui reste à faire
- Fusion du code en double (bénévoles, participations, partenaires, conventions, articles).
- Design et menu communs sur toutes les pages.
- Protection CSRF des modules dons, campagnes et bénévoles. Usage local uniquement.
- Données de l'ancienne base `grp2` non migrées.
