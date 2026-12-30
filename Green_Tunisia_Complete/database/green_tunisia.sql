CREATE DATABASE IF NOT EXISTS green_tunisia CHARACTER SET utf8mb4;
USE green_tunisia;
-- =====================================================================
-- Green Tunisia : schéma commun aux 4 modules (base unique `green_tunisia`)
-- À importer dans phpMyAdmin (onglet Importer). Sans danger : les tables
-- existantes (article, categorie...) et leurs données ne sont PAS touchées.
-- Syntaxe compatible MariaDB (XAMPP).
-- =====================================================================
CREATE DATABASE IF NOT EXISTS green_tunisia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE green_tunisia;

-- ---------- Étudiant 1 : Articles / Catégories ----------
CREATE TABLE IF NOT EXISTS categorie (
    id_categorie INT AUTO_INCREMENT PRIMARY KEY,
    nom          VARCHAR(100) NOT NULL,
    description  TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS article (
    id_article       INT AUTO_INCREMENT PRIMARY KEY,
    titre            VARCHAR(255) NOT NULL,
    contenu          TEXT NOT NULL,
    date_publication DATE NOT NULL,
    image            VARCHAR(255) NULL,
    id_categorie     INT NOT NULL,
    FOREIGN KEY (id_categorie) REFERENCES categorie(id_categorie)
) ENGINE=InnoDB;

-- ---------- Étudiant 1 : avis, commentaires, vues ----------
ALTER TABLE article ADD COLUMN IF NOT EXISTS vues INT NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS avis (
    id_avis    INT AUTO_INCREMENT PRIMARY KEY,
    id_article INT NOT NULL,
    visiteur   CHAR(32) NOT NULL,
    note       TINYINT NOT NULL CHECK (note BETWEEN 1 AND 5),
    UNIQUE KEY uq_avis (id_article, visiteur),
    FOREIGN KEY (id_article) REFERENCES article(id_article) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commentaire (
    id_commentaire   INT AUTO_INCREMENT PRIMARY KEY,
    id_article       INT NOT NULL,
    auteur           VARCHAR(60) NOT NULL,
    contenu          VARCHAR(1000) NOT NULL,
    date_commentaire DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_article) REFERENCES article(id_article) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Étudiants 2 et 3 : Bénévoles / Campagnes / Participations ----------
CREATE TABLE IF NOT EXISTS benevole (
    id_benevole  INT AUTO_INCREMENT PRIMARY KEY,
    nom          VARCHAR(100) NOT NULL,
    prenom       VARCHAR(100) NOT NULL,
    email        VARCHAR(150) NOT NULL UNIQUE,
    telephone    VARCHAR(20) NULL,
    mot_de_passe VARCHAR(255) NULL
) ENGINE=InnoDB;
-- Si la table existait déjà : le mot de passe doit être facultatif
-- (les bénévoles créés par le module Campagnes n'en ont pas).
ALTER TABLE benevole ADD COLUMN IF NOT EXISTS mot_de_passe VARCHAR(255) NULL;
ALTER TABLE benevole MODIFY mot_de_passe VARCHAR(255) NULL;
ALTER TABLE benevole MODIFY telephone VARCHAR(20) NULL;

CREATE TABLE IF NOT EXISTS campagne (
    id_campagne   INT AUTO_INCREMENT PRIMARY KEY,
    titre         VARCHAR(255) NOT NULL,
    description   TEXT NOT NULL,
    `date`        DATE NOT NULL,
    lieu          VARCHAR(255) NOT NULL,
    objectif      VARCHAR(255) NOT NULL,
    type_campagne ENUM('Nettoyage','Plantation','Sensibilisation') NOT NULL DEFAULT 'Nettoyage',
    capacite_max  INT NOT NULL DEFAULT 30,
    statut        ENUM('Planifiee','En cours','Terminee','Annulee') NOT NULL DEFAULT 'Planifiee'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS participation (
    id_participation INT AUTO_INCREMENT PRIMARY KEY,
    id_campagne      INT NOT NULL,
    id_benevole      INT NOT NULL,
    date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut           ENUM('En attente','Confirmee','Annulee') NOT NULL DEFAULT 'Confirmee',
    commentaire      TEXT NULL,
    UNIQUE KEY uq_campagne_benevole (id_campagne, id_benevole),
    FOREIGN KEY (id_campagne) REFERENCES campagne(id_campagne) ON DELETE CASCADE,
    FOREIGN KEY (id_benevole) REFERENCES benevole(id_benevole) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Étudiant 4 : Dons / Donateurs / Partenaires / Conventions ----------
CREATE TABLE IF NOT EXISTS donateur (
    id_donateur INT AUTO_INCREMENT PRIMARY KEY,
    nom         VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    telephone   VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS partenaire (
    id_partenaire INT AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL,
    telephone     VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS don (
    id_don      INT AUTO_INCREMENT PRIMARY KEY,
    montant     DECIMAL(10,2) NOT NULL,
    date_don    DATE NOT NULL,
    type_don    VARCHAR(30) NOT NULL,          -- Financier / Matériel / Nature
    id_donateur INT NOT NULL,
    FOREIGN KEY (id_donateur) REFERENCES donateur(id_donateur)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS convention (
    id_convention INT AUTO_INCREMENT PRIMARY KEY,
    date_debut    DATE NOT NULL,
    date_fin      DATE NOT NULL,
    description   TEXT NOT NULL,
    id_partenaire INT NOT NULL,
    FOREIGN KEY (id_partenaire) REFERENCES partenaire(id_partenaire)
) ENGINE=InnoDB;


-- Mise a niveau des anciennes tables (les donnees sont conservees)
ALTER TABLE campagne
  ADD COLUMN IF NOT EXISTS type_campagne ENUM('Nettoyage','Plantation','Sensibilisation') NOT NULL DEFAULT 'Nettoyage',
  ADD COLUMN IF NOT EXISTS capacite_max INT NOT NULL DEFAULT 30,
  ADD COLUMN IF NOT EXISTS statut ENUM('Planifiee','En cours','Terminee','Annulee') NOT NULL DEFAULT 'Planifiee',
  ADD COLUMN IF NOT EXISTS created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE participation
  ADD COLUMN IF NOT EXISTS statut ENUM('En attente','Confirmee','Annulee') NOT NULL DEFAULT 'Confirmee',
  ADD COLUMN IF NOT EXISTS commentaire TEXT NULL;
ALTER TABLE benevole ADD COLUMN IF NOT EXISTS role ENUM('benevole','admin') NOT NULL DEFAULT 'benevole';
ALTER TABLE partenaire MODIFY email VARCHAR(150) NULL, MODIFY telephone VARCHAR(20) NULL;
ALTER TABLE convention MODIFY date_fin DATE NULL, MODIFY description TEXT NULL;
CREATE TABLE IF NOT EXISTS Role (
  id_role INT AUTO_INCREMENT PRIMARY KEY,
  nom_role VARCHAR(60) NOT NULL UNIQUE,
  description TEXT NULL) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS Utilisateur (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  id_role INT NOT NULL,
  FOREIGN KEY (id_role) REFERENCES Role(id_role)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS Activite (
  id_activite INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL,
  action VARCHAR(255) NOT NULL,
  date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_user) REFERENCES Utilisateur(id_user) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS chat_conversations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT NULL,
    session_id_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    title VARCHAR(160) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_chat_conversations_user_updated (user_id, updated_at),
    KEY idx_chat_conversations_session_updated (session_id_hash, updated_at),
    CONSTRAINT chk_chat_conversations_owner CHECK (
        (user_id IS NOT NULL AND session_id_hash IS NULL)
        OR (user_id IS NULL AND session_id_hash IS NOT NULL)
    ),
    CONSTRAINT fk_chat_conversations_user
        FOREIGN KEY (user_id) REFERENCES Utilisateur (id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id BIGINT UNSIGNED NOT NULL,
    sender_role ENUM('user', 'assistant') NOT NULL,
    content MEDIUMTEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_chat_messages_conversation_created (conversation_id, created_at, id),
    CONSTRAINT fk_chat_messages_conversation
        FOREIGN KEY (conversation_id) REFERENCES chat_conversations (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE campagne ADD COLUMN IF NOT EXISTS created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
