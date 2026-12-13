-- Blaulicht Komponente — Install Script
-- Version 1.0.0 (vollständiges Schema)

CREATE TABLE IF NOT EXISTS `#__blaulicht_einsaetze` (
    `id`                  INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `titel`               VARCHAR(255)     NOT NULL DEFAULT '',
    `kurzbericht`         TEXT             DEFAULT NULL,
    `beschreibung`        MEDIUMTEXT,
    `datum_alarm`         DATETIME         NOT NULL,
    `datum_ende`          DATETIME         DEFAULT NULL,
    `einsatzart_id`       INT UNSIGNED     DEFAULT NULL,
    `kategorie_id`        INT UNSIGNED     DEFAULT NULL,
    `alarmierungsart_id`  INT UNSIGNED     DEFAULT NULL,
    `einsatzort`          VARCHAR(255)     DEFAULT NULL,
    `alarmstichwort`      VARCHAR(100)     DEFAULT NULL,
    `lat`                 DECIMAL(10,7)    DEFAULT NULL,
    `lng`                 DECIMAL(10,7)    DEFAULT NULL,
    `einsatzleiter`       VARCHAR(100)     DEFAULT NULL,
    `state`               TINYINT          NOT NULL DEFAULT 0,
    `created`             DATETIME         DEFAULT NULL,
    `created_by`          INT UNSIGNED     NOT NULL DEFAULT 0,
    `modified`            DATETIME         DEFAULT NULL,
    `modified_by`         INT UNSIGNED     NOT NULL DEFAULT 0,
    `aufrufe`             INT UNSIGNED     NOT NULL DEFAULT 0,
    `checked_out`         INT UNSIGNED     NOT NULL DEFAULT 0,
    `checked_out_time`    DATETIME         DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_state` (`state`),
    KEY `idx_datum_alarm` (`datum_alarm`),
    KEY `idx_einsatzart` (`einsatzart_id`),
    KEY `idx_kategorie` (`kategorie_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__blaulicht_einsatzarten` (
    `id`       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `name`     VARCHAR(100)  NOT NULL DEFAULT '',
    `farbe`    CHAR(7)       NOT NULL DEFAULT '#cc0000',
    `icon`     VARCHAR(50)   DEFAULT NULL,
    `ordering` INT           NOT NULL DEFAULT 0,
    `state`    TINYINT       NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `idx_state` (`state`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__blaulicht_alarmierungsarten` (
    `id`       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `name`     VARCHAR(100)  NOT NULL DEFAULT '',
    `ordering` INT           NOT NULL DEFAULT 0,
    `state`    TINYINT       NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `idx_state` (`state`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__blaulicht_kategorien` (
    `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `name`         VARCHAR(100)  NOT NULL DEFAULT '',
    `einsatzart_id` INT(11)      NULL DEFAULT NULL,
    `beschreibung` TEXT          DEFAULT NULL,
    `parent_id`    INT UNSIGNED  NOT NULL DEFAULT 0,
    `ordering`     INT           NOT NULL DEFAULT 0,
    `state`        TINYINT       NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `idx_parent` (`parent_id`),
    KEY `idx_state` (`state`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__blaulicht_fahrzeuge` (
    `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100)  NOT NULL DEFAULT '',
    `kurzname`    VARCHAR(20)   DEFAULT NULL,
    `funkrufname` VARCHAR(50)   DEFAULT NULL,
    `baujahr`     YEAR          DEFAULT NULL,
    `bild`        VARCHAR(255)  DEFAULT NULL,
    `url`         VARCHAR(255)  NULL DEFAULT NULL,
    `ordering`    INT           NOT NULL DEFAULT 0,
    `state`       TINYINT       NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `idx_state` (`state`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__blaulicht_einsatz_fahrzeuge` (
    `einsatz_id`  INT UNSIGNED  NOT NULL,
    `fahrzeug_id` INT UNSIGNED  NOT NULL,
    `besatzung`   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`einsatz_id`, `fahrzeug_id`),
    KEY `idx_fahrzeug` (`fahrzeug_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__blaulicht_wachen` (
    `id`       INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `name`     VARCHAR(100)   NOT NULL DEFAULT '',
    `kurzname` VARCHAR(20)    DEFAULT NULL,
    `lat`      DECIMAL(10,7)  DEFAULT NULL,
    `lng`      DECIMAL(10,7)  DEFAULT NULL,
    `ordering` INT            NOT NULL DEFAULT 0,
    `state`    TINYINT        NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `idx_state` (`state`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__blaulicht_einsatz_wachen` (
    `einsatz_id` INT UNSIGNED NOT NULL,
    `wache_id`   INT UNSIGNED NOT NULL,
    PRIMARY KEY (`einsatz_id`, `wache_id`),
    KEY `idx_wache` (`wache_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__blaulicht_einsatz_bilder` (
    `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `einsatz_id`   INT UNSIGNED  NOT NULL,
    `dateiname`    VARCHAR(255)  NOT NULL DEFAULT '',
    `beschreibung` VARCHAR(255)  DEFAULT NULL,
    `ordering`     INT           NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_einsatz` (`einsatz_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
