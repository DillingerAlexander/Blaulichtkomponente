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

/**
 * Übersetzt Feldwerte der Einsatzkomponente (#__eiko_*) in das Format von
 * com_blaulicht. Reine Funktionen ohne Datenbankzugriff (unit-testbar).
 */
final class EikoFeldMapper
{
    /** Maximale Länge des automatisch erzeugten Kurzberichts (Zeichen) */
    public const KURZBERICHT_LAENGE = 300;

    /**
     * Wandelt HTML in einzeiligen Klartext um.
     */
    public static function klartext(string $html): string
    {
        $text = html_entity_decode(strip_tags(str_replace(['<br', '</p>'], [' <br', ' </p>'], $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Kürzt Text an einer Wortgrenze und hängt "…" an.
     */
    public static function kuerzen(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }

        $teil  = mb_substr($text, 0, $max - 1);
        $leer  = mb_strrpos($teil, ' ');

        if ($leer !== false && $leer > $max * 0.6) {
            $teil = mb_substr($teil, 0, $leer);
        }

        return rtrim($teil, " ,.;:-") . '…';
    }

    /**
     * Titel: summary (Kurzbericht der Einsatzkomponente), sonst Alarmstichwort,
     * sonst Einsatzart, sonst "Einsatz".
     */
    public static function titel(string $summary, string $alarmstichwort, string $einsatzart): string
    {
        foreach ([self::klartext($summary), $alarmstichwort, $einsatzart] as $kandidat) {
            if (trim($kandidat) !== '') {
                return mb_substr(trim($kandidat), 0, 255);
            }
        }

        return 'Einsatz';
    }

    /**
     * Kurzbericht für Listen: gekürzter Klartext des ausführlichen Berichts.
     */
    public static function kurzbericht(string $desc): string
    {
        return self::kuerzen(self::klartext($desc), self::KURZBERICHT_LAENGE);
    }

    /**
     * Alarmstichwort aus einem Kategorie-Titel. Die Einsatzkomponente erlaubt
     * Titel wie "Brand > BMA"; dann ist der Teil nach ">" das Stichwort.
     *
     * @return array{0: string, 1: string} [Oberbegriff, Stichwort]
     */
    public static function teileKategorie(string $titel): array
    {
        $teile = array_map('trim', explode('>', $titel, 2));

        return [$teile[0], $teile[1] ?? $teile[0]];
    }

    /**
     * Gültige vierstellige Jahreszahl für eine MySQL-YEAR-Spalte, sonst null.
     */
    public static function baujahr(string $wert): ?int
    {
        if (!preg_match('/\b(19|20)\d{2}\b/', $wert, $treffer)) {
            return null;
        }

        $jahr = (int) $treffer[0];

        return ($jahr >= 1901 && $jahr <= 2155) ? $jahr : null;
    }

    /**
     * Farbwert als #RRGGBB, sonst Standardrot.
     */
    public static function farbe(string $wert): string
    {
        $wert = trim($wert);

        if (preg_match('/^#?([0-9a-f]{6})$/i', $wert, $m)) {
            return '#' . strtolower($m[1]);
        }

        return '#cc0000';
    }

    /**
     * Ordnet die frei beschrifteten Detailfelder eines Fahrzeugs zu.
     * Ist zu detailN eine Beschriftung (detailN_label) vorhanden, entscheidet
     * diese; sonst gilt die Standardbelegung detail3 = Funkrufname,
     * detail4 = Baujahr.
     *
     * @return array{funkrufname: string, baujahr: ?int, url: string, bild: string}
     */
    public static function fahrzeugDetails(object $row): array
    {
        $funk = null;
        $jahr = null;

        for ($i = 1; $i <= 7; $i++) {
            $label = mb_strtolower(trim((string) ($row->{'detail' . $i . '_label'} ?? '')));
            $wert  = trim((string) ($row->{'detail' . $i} ?? ''));

            if ($label === '' || $wert === '') {
                continue;
            }

            if ($funk === null && str_contains($label, 'funk')) {
                $funk = $wert;
            } elseif ($jahr === null && (str_contains($label, 'baujahr') || $label === 'bj')) {
                $jahr = $wert;
            }
        }

        $funk ??= trim((string) ($row->detail3 ?? ''));
        $jahr ??= trim((string) ($row->detail4 ?? ''));

        return [
            'funkrufname' => mb_substr($funk, 0, 50),
            'baujahr'     => self::baujahr($jahr),
            'url'         => mb_substr(trim((string) ($row->link ?? '')), 0, 255),
            'bild'        => mb_substr(trim((string) ($row->image ?? '')), 0, 255),
        ];
    }
}
