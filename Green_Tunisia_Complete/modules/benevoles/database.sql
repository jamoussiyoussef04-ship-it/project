-- =====================================================================
-- Green Tunisia Association - Module Gestion des benevoles (Etudiant 3)
-- Script compatible XAMPP / phpMyAdmin (MySQL 5.7+ ou MariaDB 10.x)
-- Import : phpMyAdmin > onglet "Importer" (ou "SQL") > executer ce fichier
-- =====================================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS green_tunisia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE green_tunisia;

-- On supprime seulement les tables de ce module (pas celles des autres etudiants).
-- participation est supprimee en premier car elle depend de benevole.
DROP TABLE IF EXISTS participation;
DROP TABLE IF EXISTS benevole;

-- ---------------------------------------------------------------------
-- Table campagne (module de l'etudiant 1)
-- Version minimale pour pouvoir tester le module benevoles.
-- Si la table de l'etudiant 1 existe deja, elle n'est pas modifiee.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS campagne (
  id_campagne INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(150) NOT NULL,
  description TEXT,
  `date` DATE NOT NULL,
  lieu VARCHAR(150),
  objectif VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Entite 1 : benevole
-- role = 'benevole' (front office) ou 'admin' (back office)
-- ---------------------------------------------------------------------
CREATE TABLE benevole (
  id_benevole INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(50) NOT NULL,
  prenom VARCHAR(50) NOT NULL,
  email VARCHAR(150) NOT NULL,
  telephone VARCHAR(8) NOT NULL,
  mot_de_passe VARCHAR(255) NOT NULL,
  role ENUM('benevole', 'admin') NOT NULL DEFAULT 'benevole',
  CONSTRAINT uq_benevole_email UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Entite 2 : participation (lien entre un benevole et une campagne)
-- ---------------------------------------------------------------------
CREATE TABLE participation (
  id_participation INT AUTO_INCREMENT PRIMARY KEY,
  id_benevole INT NOT NULL,
  id_campagne INT NOT NULL,
  date_inscription DATE NOT NULL,
  -- un benevole ne peut pas etre inscrit deux fois a la meme campagne
  CONSTRAINT uq_benevole_campagne UNIQUE (id_benevole, id_campagne),
  -- si un benevole ou une campagne est supprime, ses participations le sont aussi
  CONSTRAINT fk_part_benevole FOREIGN KEY (id_benevole) REFERENCES benevole(id_benevole) ON DELETE CASCADE,
  CONSTRAINT fk_part_campagne FOREIGN KEY (id_campagne) REFERENCES campagne(id_campagne) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Donnees de test
-- ---------------------------------------------------------------------

-- Campagnes de test (ignorees si les identifiants existent deja)
INSERT IGNORE INTO campagne (id_campagne, titre, description, `date`, lieu, objectif) VALUES
(1, 'Nettoyage de la plage de La Marsa', 'Ramassage des déchets sur le littoral.', DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'La Marsa', '500 kg de déchets collectés'),
(2, 'Plantation d''arbres à Ain Draham', 'Reboisement de la forêt.', DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'Ain Draham', '1000 arbres plantés'),
(3, 'Sensibilisation au tri sélectif', 'Atelier dans les écoles.', DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'Tunis', '10 écoles visitées'),
(4, 'Nettoyage du lac de Bizerte', 'Ramassage des déchets autour du lac.', DATE_ADD(CURDATE(), INTERVAL 45 DAY), 'Bizerte', '300 kg de déchets collectés');

-- Comptes de test
--   Administrateur : admin@greentunisia.tn / Admin1234
--   Benevoles      : sami.trabelsi@mail.tn et ines.mansouri@mail.tn / Benevole123
INSERT INTO benevole (id_benevole, nom, prenom, email, telephone, mot_de_passe, role) VALUES
(1, 'Admin', 'Green', 'admin@greentunisia.tn', '71000000', '$2y$10$6hMbeMEJx.q64GJ3VfNG..6Mg2uR.eQ4vanwK/Z/TdLu6zxGDj8NC', 'admin'),
(2, 'Trabelsi', 'Sami', 'sami.trabelsi@mail.tn', '22123456', '$2y$10$AztuNth.elUPt6s0KvcD/.K8KysbbgfggOFsU64MNJcoQzv61s8le', 'benevole'),
(3, 'Mansouri', 'Ines', 'ines.mansouri@mail.tn', '98765432', '$2y$10$AztuNth.elUPt6s0KvcD/.K8KysbbgfggOFsU64MNJcoQzv61s8le', 'benevole');

-- Participations de test
-- La participation a la campagne 3 (passee) sert a tester la regle
-- "impossible d'annuler ou de modifier une participation passee".
INSERT INTO participation (id_benevole, id_campagne, date_inscription) VALUES
(2, 1, CURDATE()),
(2, 3, DATE_SUB(CURDATE(), INTERVAL 20 DAY)),
(3, 2, CURDATE());
