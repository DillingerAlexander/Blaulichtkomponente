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

use Joomla\CMS\Http\HttpFactory;

/**
 * Stateless helper that parses MP-Feuer XML content into structured entry arrays
 * and provides geocoding support via Nominatim.
 */
final class FfagentParser
{
    private const NS = 'http://mpsoft4u.de/ns/2016/els-mpfeuer';

    /**
     * Parses a raw MP-Feuer XML string.
     *
     * @param string   $xml          Raw XML content.
     * @param string   $filename     Original filename (stored for display).
     * @param callable $autoMatch    fn(string $haystack, string $type): ?int
     * @param callable $matchVehicles fn(array $xmlFahrzeuge): array
     * @return array<int, array<string, mixed>>
     */
    public static function parse(
        string $xml,
        string $filename,
        callable $autoMatch,
        callable $matchVehicles
    ): array {
        $doc = new \DOMDocument();

        if (!@$doc->loadXML($xml, LIBXML_NONET)) {
            throw new \RuntimeException('XML konnte nicht geladen werden.');
        }

        $all = $doc->getElementsByTagNameNS(self::NS, 'Einsatz');

        if ($all->length === 0) {
            $all = $doc->getElementsByTagName('Einsatz');
        }

        $results = [];

        foreach ($all as $einsatz) {
            $kategorie  = self::nodeText($einsatz, 'Kategorie');
            $zeitVon    = self::nodeText($einsatz, 'Zeit_Von');
            $einsatzArt = self::nodeText($einsatz, 'Einsatz_Art');
            $strasseRaw = self::nodeText($einsatz, 'Strasse');
            $ort        = self::nodeText($einsatz, 'Ort');

            $strasse  = self::stripHausnummer($strasseRaw);
            $ortClean = (str_contains($ort, 'Default') || str_contains($ort, '---')) ? '' : $ort;
            $address  = implode(', ', array_filter([$strasse, $ortClean], fn($s) => trim($s) !== ''));

            $xmlFahrzeuge = [];

            foreach (self::nodeList($einsatz, 'Fahrzeug') as $f) {
                $fms = trim(self::nodeText($f, 'FMS_ID'));
                $bez = trim(self::nodeText($f, 'Bezeichnung'));

                if ($fms !== '' || $bez !== '') {
                    $xmlFahrzeuge[] = ['fms' => $fms, 'bez' => $bez];
                }
            }

            [$lat, $lng]  = self::geocode($strasse, $ortClean);
            $haystack     = $einsatzArt . ' ' . $kategorie;

            $results[] = [
                'titel'          => mb_substr($einsatzArt, 0, 255),
                'kurzbericht'    => $kategorie,
                'datum_alarm'    => self::toMysqlDt($zeitVon),
                'einsatzort'     => $address,
                'alarmstichwort' => $kategorie,
                'lat'            => $lat,
                'lng'            => $lng,
                'einsatzart_id'  => $autoMatch($haystack, 'einsatzart'),
                'kategorie_id'   => $autoMatch($haystack, 'kategorie'),
                'vehicles'       => $matchVehicles($xmlFahrzeuge),
                '_filename'      => $filename,
            ];
        }

        return $results;
    }

    /**
     * Geocodes a street + city combination via Nominatim.
     *
     * @return array{0: string, 1: string}  [lat, lng] as strings, empty on failure.
     */
    public static function geocode(string $strasse, string $ort): array
    {
        if ($strasse === '' && $ort === '') {
            return ['', ''];
        }

        $q   = trim($strasse . ($ort !== '' ? ', ' . $ort : ''));
        $url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' . urlencode($q);

        try {
            $http     = HttpFactory::getHttp();
            $response = $http->get($url, ['User-Agent' => 'com_blaulicht/1.0'], 5);

            if ($response->code !== 200) {
                return ['', ''];
            }

            $data = json_decode((string) $response->body, true);

            if (!empty($data[0]['lat'])) {
                return [
                    (string) round((float) $data[0]['lat'], 7),
                    (string) round((float) $data[0]['lon'], 7),
                ];
            }
        } catch (\Throwable) {
            // Geocoding failure is non-fatal.
        }

        return ['', ''];
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private static function nodeText(\DOMNode $parent, string $tag): string
    {
        $list = $parent->getElementsByTagNameNS(self::NS, $tag);

        if ($list->length > 0) {
            return trim((string) $list->item(0)->nodeValue);
        }

        $list = $parent->getElementsByTagName($tag);

        return $list->length > 0 ? trim((string) $list->item(0)->nodeValue) : '';
    }

    private static function nodeList(\DOMNode $parent, string $tag): \DOMNodeList
    {
        $list = $parent->getElementsByTagNameNS(self::NS, $tag);

        if ($list->length > 0) {
            return $list;
        }

        return $parent->getElementsByTagName($tag);
    }

    private static function stripHausnummer(string $s): string
    {
        return trim((string) preg_replace('/\s+\d[\d\w.\-\/]*\s*$/', '', trim($s)));
    }

    private static function toMysqlDt(string $iso): ?string
    {
        if ($iso === '') {
            return null;
        }

        $dt = \DateTime::createFromFormat('Y-m-d\TH:i:s', $iso);

        return $dt !== false ? $dt->format('Y-m-d H:i:s') : null;
    }
}
