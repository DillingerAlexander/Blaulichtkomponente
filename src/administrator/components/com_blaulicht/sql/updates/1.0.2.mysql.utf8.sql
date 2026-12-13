CREATE TABLE IF NOT EXISTS `#__blaulicht_ffagent_mapping` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `fms_id`      VARCHAR(50)  NOT NULL,
    `fahrzeug_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_fms` (`fms_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
