USE green_tunisia;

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
