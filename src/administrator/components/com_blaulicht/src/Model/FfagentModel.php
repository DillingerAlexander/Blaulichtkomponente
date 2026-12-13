<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Blaulicht\Component\Blaulicht\Administrator\Model;

defined('_JEXEC') or die;

use Blaulicht\Component\Blaulicht\Administrator\Helper\FfagentParser;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

/**
 * Model for the FF-Agent XML import.
 * Coordinates parsing (via FfagentParser), auto-matching and DB insertion.
 */
class FfagentModel extends BaseDatabaseModel
{
    /**
     * Parses a raw MP-Feuer XML string into structured entry arrays.
     *
     * @param string $xml      Raw XML content.
     * @param string $filename Original filename (for display purposes).
     * @return array<int, array<string, mixed>>
     */
    public function parseXml(string $xml, string $filename): array
    {
        return FfagentParser::parse(
            $xml,
            $filename,
            fn(string $h, string $t) => $this->autoMatch($h, $t),
            fn(array $f) => $this->matchVehicles($f)
        );
    }

    /**
     * Finds the best matching ID from einsatzarten or kategorien by substring.
     *
     * @param string $haystack  Combined text (einsatzart + kategorie from XML).
     * @param string $type      'einsatzart' or 'kategorie'
     */
    public function autoMatch(string $haystack, string $type): ?int
    {
        $rows  = $type === 'einsatzart' ? $this->getEinsatzarten() : $this->getKategorien();
        $lower = strtolower($haystack);

        if (empty($rows)) {
            return null;
        }

        foreach ($rows as $row) {
            if (str_contains($lower, strtolower((string) $row['name']))) {
                return (int) $row['id'];
            }
        }

        return (int) $rows[0]['id'];
    }

    /**
     * Matches XML vehicle list against the FMS mapping table.
     *
     * @param  array<int, array{fms: string, bez: string}> $xmlFahrzeuge
     * @return array<int, array{fms: string, bez: string, fahrzeug_id: int|null, matched: bool}>
     */
    public function matchVehicles(array $xmlFahrzeuge): array
    {
        if (empty($xmlFahrzeuge)) {
            return [];
        }

        // Build a kurzname → id lookup from blaulicht_fahrzeuge (lowercase for case-insensitive match)
        $kurznameMap = [];

        try {
            $db    = $this->getDatabase();
            $state = 1;
            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'kurzname']))
                ->from($db->quoteName('#__blaulicht_fahrzeuge'))
                ->where($db->quoteName('state') . ' = :state')
                ->bind(':state', $state, ParameterType::INTEGER);

            foreach ($db->setQuery($query)->loadAssocList() ?: [] as $row) {
                $key = strtolower(trim((string) $row['kurzname']));
                if ($key !== '') {
                    $kurznameMap[$key] = (int) $row['id'];
                }
            }
        } catch (\Throwable) {}

        return array_map(function (array $f) use ($kurznameMap): array {
            // Match FMS_ID first, fall back to Bezeichnung
            $fmsKey     = strtolower(trim((string) ($f['fms'] ?? '')));
            $bezKey     = strtolower(trim((string) ($f['bez'] ?? '')));
            $fahrzeugId = $kurznameMap[$fmsKey] ?? $kurznameMap[$bezKey] ?? null;

            return [
                'fms'         => $f['fms'],
                'bez'         => $f['bez'],
                'fahrzeug_id' => $fahrzeugId,
                'matched'     => $fahrzeugId !== null,
            ];
        }, $xmlFahrzeuge);
    }

    /** @return array<int, array{id: int, name: string}> */
    public function getEinsatzarten(): array
    {
        return $this->loadLookup('#__blaulicht_einsatzarten');
    }

    /** @return array<int, array{id: int, name: string}> */
    public function getKategorien(): array
    {
        return $this->loadLookup('#__blaulicht_kategorien');
    }

    /** @return array<int, array{id: int, name: string, kurzname: string}> */
    public function getAllFahrzeuge(): array
    {
        $db    = $this->getDatabase();
        $state = 1;

        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'name', 'kurzname']))
            ->from($db->quoteName('#__blaulicht_fahrzeuge'))
            ->where($db->quoteName('state') . ' = :state')
            ->bind(':state', $state, ParameterType::INTEGER)
            ->order($db->quoteName('ordering'));

        $db->setQuery($query);

        return $db->loadAssocList() ?: [];
    }

    /**
     * Inserts one parsed entry into #__blaulicht_einsaetze and its vehicle relations.
     *
     * @param array<string, mixed> $entry
     * @param int[]                $fahrzeugIds
     */
    public function insertEinsatz(
        array $entry,
        int $einsatzartId,
        int $kategorieId,
        array $fahrzeugIds,
        string $beschreibung
    ): int {
        $db  = $this->getDatabase();
        $now = (new \DateTimeImmutable())->format('Y-m-d H:i:s');

        $db->setQuery($this->buildInsertQuery($entry, $einsatzartId, $kategorieId, $beschreibung, $now));
        $db->execute();
        $newId = (int) $db->insertid();

        $this->insertFahrzeugRelations($newId, $fahrzeugIds);

        return $newId;
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /** Builds the INSERT query for #__blaulicht_einsaetze. */
    private function buildInsertQuery(
        array $entry,
        int $einsatzartId,
        int $kategorieId,
        string $beschreibung,
        string $now
    ): \Joomla\Database\DatabaseQuery {
        $db          = $this->getDatabase();
        $titel       = mb_substr((string) ($entry['titel'] ?? ''), 0, 255);
        $kurzbericht = (string) ($entry['kurzbericht'] ?? '');
        $datumAlarm  = (string) ($entry['datum_alarm'] ?? $now);
        $einsatzort  = (string) ($entry['einsatzort'] ?? '');
        $lat         = (string) ($entry['lat'] ?? '');
        $lng         = (string) ($entry['lng'] ?? '');
        $state       = 1;

        return $db->getQuery(true)
            ->insert($db->quoteName('#__blaulicht_einsaetze'))
            ->columns($db->quoteName([
                'titel', 'kurzbericht', 'beschreibung', 'datum_alarm',
                'einsatzort', 'lat', 'lng',
                'einsatzart_id', 'kategorie_id', 'state', 'created', 'modified',
            ]))
            ->values(':titel,:kurzbericht,:beschreibung,:datum_alarm,:einsatzort,:lat,:lng,:einsatzart_id,:kategorie_id,:state,:created,:modified')
            ->bind(':titel',        $titel)
            ->bind(':kurzbericht',  $kurzbericht)
            ->bind(':beschreibung', $beschreibung)
            ->bind(':datum_alarm',  $datumAlarm)
            ->bind(':einsatzort',   $einsatzort)
            ->bind(':lat',          $lat)
            ->bind(':lng',          $lng)
            ->bind(':einsatzart_id', $einsatzartId, ParameterType::INTEGER)
            ->bind(':kategorie_id',  $kategorieId,  ParameterType::INTEGER)
            ->bind(':state',         $state,         ParameterType::INTEGER)
            ->bind(':created',       $now)
            ->bind(':modified',      $now);
    }

    /** Inserts vehicle relation rows for a newly created Einsatz. */
    private function insertFahrzeugRelations(int $einsatzId, array $fahrzeugIds): void
    {
        $db = $this->getDatabase();

        foreach ($fahrzeugIds as $fid) {
            $fid = (int) $fid;

            if ($fid <= 0) {
                continue;
            }

            $qv = $db->getQuery(true)
                ->insert($db->quoteName('#__blaulicht_einsatz_fahrzeuge'))
                ->columns($db->quoteName(['einsatz_id', 'fahrzeug_id']))
                ->values(':eid, :fid')
                ->bind(':eid', $einsatzId, ParameterType::INTEGER)
                ->bind(':fid', $fid,       ParameterType::INTEGER);

            $db->setQuery($qv);
            $db->execute();
        }
    }

    /** @return array<int, array{id: int, name: string}> */
    private function loadLookup(string $table): array
    {
        $db    = $this->getDatabase();
        $state = 1;

        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'name']))
            ->from($db->quoteName($table))
            ->where($db->quoteName('state') . ' = :state')
            ->bind(':state', $state, ParameterType::INTEGER)
            ->order($db->quoteName('ordering'));

        $db->setQuery($query);

        return $db->loadAssocList() ?: [];
    }
}
