-- com_blaulicht 1.0.4 — Bildbeschreibungen ohne Längenbegrenzung (#23)
-- Kommentare aus der Einsatzkomponente sind teils länger als 255 Zeichen.
ALTER TABLE `#__blaulicht_einsatz_bilder` MODIFY `beschreibung` TEXT DEFAULT NULL;
