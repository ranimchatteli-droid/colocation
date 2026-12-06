-- ============================================================
-- PartaColoc : création de la base et des tables (MySQL)
-- ============================================================

CREATE DATABASE IF NOT EXISTS partacoloc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE partacoloc;

DROP TABLE IF EXISTS remboursements;
DROP TABLE IF EXISTS depenses;
DROP TABLE IF EXISTS membres;
DROP TABLE IF EXISTS groupes;
DROP TABLE IF EXISTS users;

-- Les utilisateurs (colocataires)
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(60)  NOT NULL,
    email         VARCHAR(120) NOT NULL UNIQUE,
    mot_de_passe  VARCHAR(255) NOT NULL,          -- hash produit par password_hash()
    cree_le       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Les groupes (une colocation, un voyage, une sortie...)
CREATE TABLE groupes (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(80) NOT NULL,
    createur_id   INT         NOT NULL,
    cree_le       DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (createur_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table de liaison : qui fait partie de quel groupe (relation N-N)
CREATE TABLE membres (
    groupe_id     INT NOT NULL,
    user_id       INT NOT NULL,
    PRIMARY KEY (groupe_id, user_id),               -- empêche les doublons
    FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- Les dépenses : payées par un membre, partagées à parts égales dans le groupe
CREATE TABLE depenses (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    groupe_id     INT            NOT NULL,
    payeur_id     INT            NOT NULL,
    description   VARCHAR(120)   NOT NULL,
    montant       DECIMAL(10,3)  NOT NULL,          -- en dinars, 3 décimales (millimes)
    date_depense  DATE           NOT NULL,
    cree_le       DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE CASCADE,
    FOREIGN KEY (payeur_id) REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- Les remboursements déjà effectués : "de" a donné "montant" à "a"
CREATE TABLE remboursements (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    groupe_id     INT            NOT NULL,
    de_id         INT            NOT NULL,
    a_id          INT            NOT NULL,
    montant       DECIMAL(10,3)  NOT NULL,
    cree_le       DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE CASCADE,
    FOREIGN KEY (de_id)     REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (a_id)      REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB;
