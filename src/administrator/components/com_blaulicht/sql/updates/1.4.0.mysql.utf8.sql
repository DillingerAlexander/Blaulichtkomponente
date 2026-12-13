-- com_blaulicht 1.4.0 — aufrufe-Counter und Einsatz-Wachen-Verknüpfung

ALTER TABLE `#__blaulicht_einsaetze`
    ADD COLUMN IF NOT EXISTS `aufrufe` INT UNSIGNED NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS `#__blaulicht_einsatz_wachen` (
    `einsatz_id` INT UNSIGNED NOT NULL,
    `wache_id`   INT UNSIGNED NOT NULL,
    PRIMARY KEY (`einsatz_id`, `wache_id`),
    KEY `idx_wache` (`wache_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
