<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\Database\DatabaseInterface;

/**
 * Übernimmt Einsatzbilder aus der Einsatzkomponente: kopiert die Datei nach
 * images/com_blaulicht/einsatz_{id}/, erzeugt das Thumbnail und legt den
 * Datensatz in #__blaulicht_einsatz_bilder an. Originaldateien bleiben erhalten.
 */
final class MigrationBilder
{
    private const ERLAUBT = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public int $kopiert   = 0;
    public int $fehlend   = 0;

    /** @var string[] Pfade nicht gefundener Bilder (für das Protokoll) */
    public array $fehlendListe = [];

    /** @var array<int, array<string, true>> Bereits übernommene Dateinamen je Einsatz */
    private array $vorhanden = [];

    private string $root;

    public function __construct(private readonly DatabaseInterface $db)
    {
        $this->root = rtrim(str_replace('\\', '/', JPATH_ROOT), '/');
    }

    /**
     * Übernimmt ein Bild. Wird die Datei nicht gefunden, wird der Datensatz
     * trotzdem angelegt, damit sie manuell nachkopiert werden kann.
     */
    public function uebernehmen(int $einsatzId, int $alteId, string $pfad, string $kommentar, int $ordering): void
    {
        $name = $this->dateiname($pfad);

        if ($name === '' || isset($this->vorhanden[$einsatzId][$name])) {
            return;
        }

        $this->vorhanden[$einsatzId][$name] = true;

        $quelle = $this->findeQuelle($pfad, $alteId);

        if ($quelle !== null && $this->kopiere($quelle, $einsatzId, $name)) {
            $this->kopiert++;
        } else {
            $this->fehlend++;
            $this->fehlendListe[] = $pfad;
        }

        $row = (object) [
            'einsatz_id'   => $einsatzId,
            'dateiname'    => $name,
            'beschreibung' => trim(strip_tags($kommentar)),
            'ordering'     => $ordering,
        ];

        $this->db->insertObject('#__blaulicht_einsatz_bilder', $row);
    }

    /**
     * Sicherer Dateiname (gleiche Regel wie beim Upload im Backend).
     */
    private function dateiname(string $pfad): string
    {
        $basis = basename(str_replace('\\', '/', rawurldecode((string) parse_url($pfad, PHP_URL_PATH))));
        $ext   = strtolower(pathinfo($basis, PATHINFO_EXTENSION));

        if (!in_array($ext, self::ERLAUBT, true)) {
            return '';
        }

        return (string) preg_replace('/[^a-z0-9._-]/', '_', strtolower($basis));
    }

    /**
     * Sucht die Originaldatei an den von der Einsatzkomponente genutzten Orten.
     */
    private function findeQuelle(string $pfad, int $alteId): ?string
    {
        $relativ = ltrim(str_replace('\\', '/', rawurldecode((string) parse_url($pfad, PHP_URL_PATH))), '/');
        $basis   = basename($relativ);

        $kandidaten = [
            $relativ,
            'images/com_einsatzkomponente/einsatzbilder/' . $basis,
            'images/com_einsatzkomponente/einsatzbilder/' . $alteId . '/' . $basis,
            'media/com_einsatzkomponente/einsatzbilder/' . $alteId . '/' . $basis,
            'media/com_einsatzkomponente/einsatzbilder/' . $basis,
        ];

        foreach ($kandidaten as $kandidat) {
            $voll = realpath($this->root . '/' . $kandidat);

            // Nur Dateien innerhalb der Joomla-Installation zulassen
            if ($voll !== false && is_file($voll) && str_starts_with(str_replace('\\', '/', $voll), $this->root . '/')) {
                return $voll;
            }
        }

        return null;
    }

    private function kopiere(string $quelle, int $einsatzId, string $name): bool
    {
        $dir      = $this->root . '/images/com_blaulicht/einsatz_' . $einsatzId;
        $thumbDir = $dir . '/thumbs';

        foreach ([$dir, $thumbDir] as $d) {
            if (!is_dir($d) && !mkdir($d, 0755, true) && !is_dir($d)) {
                return false;
            }
        }

        $ziel = $dir . '/' . $name;

        if (!is_file($ziel) && !copy($quelle, $ziel)) {
            return false;
        }

        if (!is_file($thumbDir . '/' . $name)) {
            $p = ComponentHelper::getParams('com_blaulicht');

            try {
                BildHelper::verarbeiten(
                    $ziel,
                    $thumbDir . '/' . $name,
                    max(100, (int) $p->get('bild_thumb_breite', 600)),
                    max(100, (int) $p->get('bild_thumb_hoehe', 450)),
                    min(100, max(40, (int) $p->get('bild_jpeg_qualitaet', 82)))
                );
            } catch (\Throwable) {
                // Ohne Thumbnail zeigt das Frontend automatisch das Originalbild
            }
        }

        return true;
    }
}
