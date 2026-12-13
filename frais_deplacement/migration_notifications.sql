-- =====================================================================
-- Migration : notifications de décision (validation / refus / remboursement)
-- À importer dans phpMyAdmin (base frais_deplacement) SANS réimporter database.sql
-- =====================================================================
USE frais_deplacement;

CREATE TABLE IF NOT EXISTS notifications (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_utilisateur INT UNSIGNED NOT NULL,              -- destinataire (l'employé)
    id_frais       INT UNSIGNED NULL,                  -- frais concerné
    type           ENUM('en_attente', 'valide', 'refuse', 'rembourse') NOT NULL,
    message        VARCHAR(1000) NOT NULL,
    lue            TINYINT(1) NOT NULL DEFAULT 0,
    date_creation  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notifications_user (id_utilisateur, lue, date_creation),
    CONSTRAINT fk_notifications_utilisateur FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateurs (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_notifications_frais FOREIGN KEY (id_frais)
        REFERENCES frais (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
