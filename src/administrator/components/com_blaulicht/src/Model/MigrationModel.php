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

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

/**
 * Migriert Daten von com_einsatzkomponente (#__eiko_*) nach com_blaulicht (#__blaulicht_*).
 * Tabellen werden dynamisch per *eiko* Pattern gesucht — Joomla-Präfix wird ignoriert.
 */
class MigrationModel extends BaseDatabaseModel
{
    public array $counts = [];
    public array $log    = [];

    private array $einsatzartMap    = [];
    private array $alarmierungMap   = [];
    private array $fahrzeugMap      = [];
    private array $einsatzMap       = [];
    private array $alarmstichwortMap = [];
    private array $kategorieMap      = [];
    private array $wacheMap          = [];

    /** @var array<string, string> Gefundene Tabellen: Kurzname → voller DB-Name */
    private array $tables = [];

    /**
     * Findet alle eiko-Tabellen dynamisch (unabhängig vom DB-Präfix).
     * Sucht nach Tabellen die "eiko" im Namen enthalten.
     */
    private function detectTables(): void
    {
        if (!empty($this->tables)) {
            return;
        }

        $db       = $this->getDatabase();
        $allTables = $db->getTableList();

        foreach ($allTables as $table) {
            if (str_contains(strtolower($table), 'eiko_')) {
                // Kurzname = alles ab "eiko_"
                $pos = strpos(strtolower($table), 'eiko_');
                $short = substr($table, $pos); // z.B. "eiko_einsatzberichte"
                $this->tables[$short] = $table;
            }
        }
    }

    private function hasTable(string $short): bool
    {
        $this->detectTables();
        return isset($this->tables[$short]);
    }

    private function tableName(string $short): string
    {
        return $this->tables[$short] ?? $short;
    }

    /**
     * Prüft welche eiko-Tabellen gefunden werden und gibt Zählungen zurück.
     */
    public function preflight(): array
    {
        $this->detectTables();
        $db = $this->getDatabase();

        // Welche Tabellen suchen wir?
        $needed = [
            'einsatzberichte'   => ['eiko_einsatzberichte'],
            'einsatzarten'      => ['eiko_tickerkat', 'eiko_einsatzarten'],
            'alarmierungsarten' => ['eiko_alarmierungsarten'],
            'fahrzeuge'         => ['eiko_fahrzeuge'],
            'organisationen'    => ['eiko_organisationen'],
            'bilder'            => ['eiko_images'],
        ];

        $result = ['ok' => true, 'tables' => []];

        foreach ($needed as $label => $candidates) {
            $found = false;
            $foundTable = '';
            foreach ($candidates as $candidate) {
                if ($this->hasTable($candidate)) {
                    $found = true;
                    $foundTable = $this->tableName($candidate);
                    break;
                }
            }

            $count = 0;
            if ($found) {
                $count = (int) $db->setQuery('SELECT COUNT(*) FROM `' . $foundTable . '`')->loadResult();
            } elseif (!in_array($label, ['alarmierungsarten', 'organisationen'], true)) {
                // Pflichtabellen fehlen
                $result['ok'] = false;
            }

            $result['tables'][$label] = [
                'exists'     => $found,
                'count'      => $count,
                'table_name' => $foundTable,
            ];
        }

        return $result;
    }

    public function run(): bool
    {
        @set_time_limit(300);
        @ini_set('memory_limit', '256M');

        try {
            $this->detectTables();
            $this->ensureSchema();
            $this->truncateTargetTables();
            $this->migrateWachen();
            $this->migrateEinsatzarten();
            $this->migrateAlarmierungsarten();
            $this->migrateFahrzeuge();
            $this->migrateEinsaetze();
            $this->migrateBilder();
            return true;
        } catch (\Throwable $e) {
            $this->log[] = '[FEHLER] ' . $e->getMessage();
            return false;
        }
    }

    /**
     * Stellt sicher dass alle benötigten Tabellen/Spalten vorhanden sind.
     * Wird vor der Migration ausgeführt, damit ältere DB-Schemata funktionieren.
     */
    private function ensureSchema(): void
    {
        $db     = $this->getDatabase();
        $prefix = $db->getPrefix();

        // aufrufe-Spalte in blaulicht_einsaetze
        $hasAufrufe = (bool) $db->setQuery(
            "SHOW COLUMNS FROM `{$prefix}blaulicht_einsaetze` LIKE 'aufrufe'"
        )->loadResult();
        if (!$hasAufrufe) {
            $db->setQuery(
                "ALTER TABLE `{$prefix}blaulicht_einsaetze` ADD COLUMN `aufrufe` INT UNSIGNED NOT NULL DEFAULT 0"
            )->execute();
            $this->log[] = 'Schema: Spalte aufrufe in blaulicht_einsaetze angelegt.';
        }

        // blaulicht_einsatz_wachen
        $hasWachenTable = (bool) $db->setQuery(
            "SHOW TABLES LIKE '{$prefix}blaulicht_einsatz_wachen'"
        )->loadResult();
        if (!$hasWachenTable) {
            $db->setQuery(
                "CREATE TABLE IF NOT EXISTS `{$prefix}blaulicht_einsatz_wachen` (
                    `einsatz_id` INT UNSIGNED NOT NULL,
                    `wache_id`   INT UNSIGNED NOT NULL,
                    PRIMARY KEY (`einsatz_id`, `wache_id`),
                    KEY `idx_wache` (`wache_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            )->execute();
            $this->log[] = 'Schema: Tabelle blaulicht_einsatz_wachen angelegt.';
        }
    }

    private function truncateTargetTables(): void
    {
        $db = $this->getDatabase();
        $tables = [
            '#__blaulicht_einsatz_bilder',
            '#__blaulicht_einsatz_fahrzeuge',
            '#__blaulicht_einsatz_wachen',
            '#__blaulicht_einsaetze',
            '#__blaulicht_kategorien',
            '#__blaulicht_fahrzeuge',
            '#__blaulicht_alarmierungsarten',
            '#__blaulicht_einsatzarten',
        ];
        foreach ($tables as $table) {
            try {
                $db->setQuery('DELETE FROM ' . $db->quoteName($table))->execute();
            } catch (\Throwable) {
                $this->log[] = "Hinweis: Tabelle {$table} nicht gefunden, übersprungen.";
            }
        }
        $this->log[] = 'Zieldaten geleert (saubere Migration).';
    }

    private function migrateEinsatzarten(): void
    {
        $db = $this->getDatabase();

        $source = $this->hasTable('eiko_tickerkat') ? 'eiko_tickerkat' : 'eiko_einsatzarten';
        if (!$this->hasTable($source)) {
            $this->log[] = 'Einsatzarten: Keine Quelltabelle gefunden, übersprungen.';
            return;
        }

        $rows = $db->setQuery('SELECT * FROM `' . $this->tableName($source) . '`')->loadObjectList();

        // Deduplizierte Einsatzarten: Name → neue ID
        // Deduplizierte Kategorien: "einsatzartId:stichwort" → neue kategorie_id
        $nameToId    = [];
        $katKeyToId  = [];
        $count       = 0;
        $countKat    = 0;

        foreach ($rows as $row) {
            $full  = (string) ($row->title ?? '');
            $parts = array_map('trim', explode('>', $full, 2));
            $einsatzartName   = $parts[0];
            $alarmstichwort   = $parts[1] ?? '';

            // Alarmstichwort als Text für späteren Einsatz-Import merken
            $this->alarmstichwortMap[(int) $row->id] = $alarmstichwort;

            // Einsatzart nur einmal anlegen
            if (!isset($nameToId[$einsatzartName])) {
                $q = $db->getQuery(true)
                    ->insert($db->quoteName('#__blaulicht_einsatzarten'))
                    ->columns([$db->quoteName('name'), $db->quoteName('farbe'), $db->quoteName('icon'), $db->quoteName('ordering'), $db->quoteName('state')])
                    ->values(implode(',', [
                        $db->quote($einsatzartName),
                        $db->quote('#cc0000'),
                        $db->quote(''),
                        (int) ($row->ordering ?? 0),
                        1,
                    ]));
                $db->setQuery($q)->execute();
                $nameToId[$einsatzartName] = (int) $db->insertid();
                $count++;
            }

            $einsatzartId = $nameToId[$einsatzartName];
            $this->einsatzartMap[(int) $row->id] = $einsatzartId;

            // Alarmstichwort als Kategorie anlegen (dedupliziert pro Einsatzart)
            if ($alarmstichwort !== '') {
                $katKey = $einsatzartId . ':' . $alarmstichwort;
                if (!isset($katKeyToId[$katKey])) {
                    $kq = $db->getQuery(true)
                        ->insert($db->quoteName('#__blaulicht_kategorien'))
                        ->columns([
                            $db->quoteName('name'),
                            $db->quoteName('einsatzart_id'),
                            $db->quoteName('ordering'),
                            $db->quoteName('state'),
                        ])
                        ->values(implode(',', [
                            $db->quote($alarmstichwort),
                            $einsatzartId,
                            (int) ($row->ordering ?? 0),
                            1,
                        ]));
                    $db->setQuery($kq)->execute();
                    $katKeyToId[$katKey] = (int) $db->insertid();
                    $countKat++;
                }
                $this->kategorieMap[(int) $row->id] = $katKeyToId[$katKey];
            }
        }

        $this->counts['einsatzarten'] = $count;
        $this->counts['kategorien']   = $countKat;
        $this->log[] = "Einsatzarten: {$count} eindeutige angelegt aus " . count($rows) . " tickerkat-Einträgen (aus {$source}).";
        $this->log[] = "Kategorien (Alarmstichwörter): {$countKat} eindeutige angelegt.";
    }

    private function migrateAlarmierungsarten(): void
    {
        if (!$this->hasTable('eiko_alarmierungsarten')) {
            $this->log[] = 'Alarmierungsarten: Tabelle nicht vorhanden, übersprungen.';
            return;
        }

        $db   = $this->getDatabase();
        $rows = $db->setQuery('SELECT * FROM `' . $this->tableName('eiko_alarmierungsarten') . '`')->loadObjectList();
        $count = 0;

        foreach ($rows as $row) {
            $q = $db->getQuery(true)
                ->insert($db->quoteName('#__blaulicht_alarmierungsarten'))
                ->columns([$db->quoteName('name'), $db->quoteName('ordering'), $db->quoteName('state')])
                ->values(implode(',', [
                    $db->quote((string) ($row->title ?? '')),
                    (int) ($row->ordering ?? 0),
                    (int) ($row->state ?? 1),
                ]));
            $db->setQuery($q)->execute();
            $this->alarmierungMap[(int) $row->id] = (int) $db->insertid();
            $count++;
        }

        $this->counts['alarmierungsarten'] = $count;
        $this->log[] = "Alarmierungsarten: {$count} migriert.";
    }

    private function migrateFahrzeuge(): void
    {
        if (!$this->hasTable('eiko_fahrzeuge')) {
            $this->log[] = 'Fahrzeuge: Tabelle nicht vorhanden, übersprungen.';
            return;
        }

        $db   = $this->getDatabase();
        $rows = $db->setQuery('SELECT * FROM `' . $this->tableName('eiko_fahrzeuge') . '`')->loadObjectList();
        $count = 0;

        foreach ($rows as $row) {
            $q = $db->getQuery(true)
                ->insert($db->quoteName('#__blaulicht_fahrzeuge'))
                ->columns([$db->quoteName('name'), $db->quoteName('kurzname'), $db->quoteName('ordering'), $db->quoteName('state')])
                ->values(implode(',', [
                    $db->quote((string) ($row->name ?? '')),
                    $db->quote((string) ($row->kurzname ?? $row->shortname ?? '')),
                    (int) ($row->ordering ?? 0),
                    (int) ($row->state ?? 1),
                ]));
            $db->setQuery($q)->execute();
            $this->fahrzeugMap[(int) $row->id] = (int) $db->insertid();
            $count++;
        }

        $this->counts['fahrzeuge'] = $count;
        $this->log[] = "Fahrzeuge: {$count} migriert.";
    }

    private function migrateEinsaetze(): void
    {
        if (!$this->hasTable('eiko_einsatzberichte')) {
            $this->log[] = '[FEHLER] eiko_einsatzberichte nicht gefunden.';
            return;
        }

        $db   = $this->getDatabase();
        $rows = $db->setQuery('SELECT * FROM `' . $this->tableName('eiko_einsatzberichte') . '`')->loadObjectList();
        $count = 0;

        foreach ($rows as $row) {
            $tickerkatId    = (int) ($row->tickerkat ?? 0);
            $einsatzartId   = $this->einsatzartMap[$tickerkatId] ?? null;
            $kategorieId    = $this->kategorieMap[$tickerkatId] ?? null;
            // Alarmierungsart: Feld heißt "alerting" in eiko_einsatzberichte
            $alertingId     = (int) ($row->alerting ?? $row->alarmierungsart_id ?? 0);
            $alarmierungId  = $this->alarmierungMap[$alertingId] ?? null;
            $alarmstichwort = $this->alarmstichwortMap[$tickerkatId] ?? '';
            // Titel: summary bevorzugen, Fallback auf Alarmstichwort, dann data1
            $rawSummary = trim(strip_tags((string) ($row->summary ?? '')));
            $titel = $rawSummary !== ''
                ? mb_substr($rawSummary, 0, 255)
                : ($alarmstichwort !== '' ? $alarmstichwort : mb_substr(strip_tags((string) ($row->data1 ?? '')), 0, 255));
            $datumAlarm    = $this->parseDate((string) ($row->date1 ?? ''), true);
            $datumEnde     = $this->parseDate((string) ($row->date3 ?? ''));

            $q = $db->getQuery(true)
                ->insert($db->quoteName('#__blaulicht_einsaetze'))
                ->columns([
                    $db->quoteName('titel'), $db->quoteName('kurzbericht'), $db->quoteName('beschreibung'),
                    $db->quoteName('datum_alarm'), $db->quoteName('datum_ende'),
                    $db->quoteName('einsatzart_id'), $db->quoteName('kategorie_id'), $db->quoteName('alarmierungsart_id'),
                    $db->quoteName('alarmstichwort'),
                    $db->quoteName('einsatzort'), $db->quoteName('lat'), $db->quoteName('lng'),
                    $db->quoteName('einsatzleiter'), $db->quoteName('state'),
                    $db->quoteName('aufrufe'),
                    $db->quoteName('created'), $db->quoteName('created_by'),
                ])
                ->values(implode(',', [
                    $db->quote($titel),
                    $db->quote((string) ($row->desc ?? '')),
                    $db->quote(''),
                    $db->quote($datumAlarm),
                    $datumEnde ? $db->quote($datumEnde) : 'NULL',
                    $einsatzartId ?? 'NULL',
                    $kategorieId ?? 'NULL',
                    $alarmierungId ?? 'NULL',
                    $db->quote($alarmstichwort),
                    $db->quote((string) ($row->address ?? '')),
                    isset($row->gmap_report_latitude) && $row->gmap_report_latitude !== '' ? (float) $row->gmap_report_latitude : 'NULL',
                    isset($row->gmap_report_longitude) && $row->gmap_report_longitude !== '' ? (float) $row->gmap_report_longitude : 'NULL',
                    $db->quote((string) ($row->boss ?? '')),
                    (int) ($row->state ?? 0),
                    max(0, (int) ($row->counter ?? $row->aufrufe ?? 0)),
                    $db->quote((string) ($row->createdate ?? date('Y-m-d H:i:s'))),
                    (int) ($row->created_by ?? 0),
                ]));
            $db->setQuery($q)->execute();
            $newId = (int) $db->insertid();
            $this->einsatzMap[(int) $row->id] = $newId;
            $this->linkFahrzeuge($newId, (string) ($row->vehicles ?? ''));
            $this->linkWachen($newId, (string) ($row->auswahl_orga ?? ''));
            $count++;
        }

        $this->counts['einsaetze'] = $count;
        $this->log[] = "Einsätze: {$count} migriert.";
    }

    private function linkFahrzeuge(int $newEinsatzId, string $vehiclesCsv): void
    {
        if (trim($vehiclesCsv) === '') {
            return;
        }

        $db  = $this->getDatabase();
        $ids = array_filter(array_map('intval', explode(',', $vehiclesCsv)));

        foreach ($ids as $oldId) {
            $newId = $this->fahrzeugMap[$oldId] ?? null;
            if ($newId === null) continue;

            try {
                $db->setQuery(
                    $db->getQuery(true)
                        ->insert($db->quoteName('#__blaulicht_einsatz_fahrzeuge'))
                        ->columns([$db->quoteName('einsatz_id'), $db->quoteName('fahrzeug_id'), $db->quoteName('besatzung')])
                        ->values("{$newEinsatzId}, {$newId}, 0")
                )->execute();
            } catch (\Throwable) {}
        }
    }

    private function linkWachen(int $newEinsatzId, string $orgaCsv): void
    {
        if (trim($orgaCsv) === '') {
            return;
        }

        $db  = $this->getDatabase();
        $ids = array_filter(array_map('intval', explode(',', $orgaCsv)));

        foreach ($ids as $oldId) {
            $newId = $this->wacheMap[$oldId] ?? null;
            if ($newId === null) {
                continue;
            }

            try {
                $db->setQuery(
                    $db->getQuery(true)
                        ->insert($db->quoteName('#__blaulicht_einsatz_wachen'))
                        ->columns([$db->quoteName('einsatz_id'), $db->quoteName('wache_id')])
                        ->values("{$newEinsatzId}, {$newId}")
                )->execute();
            } catch (\Throwable) {}
        }
    }

    private function migrateWachen(): void
    {
        if (!$this->hasTable('eiko_organisationen')) {
            $this->log[] = 'Wachen: Tabelle eiko_organisationen nicht vorhanden, übersprungen.';
            return;
        }

        $db   = $this->getDatabase();
        $rows = $db->setQuery('SELECT * FROM `' . $this->tableName('eiko_organisationen') . '`')->loadObjectList();
        $count = 0;

        // Wachen vorher löschen (Teil von truncateTargetTables fehlt für wachen — hier nachholen)
        $db->setQuery('DELETE FROM ' . $db->quoteName('#__blaulicht_wachen'))->execute();

        foreach ($rows as $row) {
            $name     = (string) ($row->name ?? $row->title ?? '');
            $kurzname = (string) ($row->kurzname ?? $row->shortname ?? $row->short ?? '');
            $lat      = isset($row->lat) && $row->lat !== '' ? (float) $row->lat : null;
            $lng      = isset($row->lng) && $row->lng !== ''
                ? (float) $row->lng
                : (isset($row->lon) && $row->lon !== '' ? (float) $row->lon : null);

            $q = $db->getQuery(true)
                ->insert($db->quoteName('#__blaulicht_wachen'))
                ->columns([
                    $db->quoteName('name'),
                    $db->quoteName('kurzname'),
                    $db->quoteName('lat'),
                    $db->quoteName('lng'),
                    $db->quoteName('ordering'),
                    $db->quoteName('state'),
                ])
                ->values(implode(',', [
                    $db->quote($name),
                    $db->quote($kurzname),
                    $lat !== null ? $lat : 'NULL',
                    $lng !== null ? $lng : 'NULL',
                    (int) ($row->ordering ?? 0),
                    (int) ($row->state ?? 1),
                ]));
            $db->setQuery($q)->execute();
            $this->wacheMap[(int) $row->id] = (int) $db->insertid();
            $count++;
        }

        $this->counts['wachen'] = $count;
        $this->log[] = "Wachen: {$count} migriert.";
    }

    private function migrateBilder(): void
    {
        if (!$this->hasTable('eiko_images')) {
            $this->log[] = 'Bilder: Tabelle nicht vorhanden, übersprungen.';
            return;
        }

        $db   = $this->getDatabase();
        $rows = $db->setQuery('SELECT * FROM `' . $this->tableName('eiko_images') . '` ORDER BY report_id, ordering')->loadObjectList();
        $count = 0;

        foreach ($rows as $row) {
            $newEinsatzId = $this->einsatzMap[(int) ($row->report_id ?? 0)] ?? null;
            if ($newEinsatzId === null) continue;

            $dateiname = basename((string) ($row->image ?? ''));
            if ($dateiname === '') continue;

            $db->setQuery(
                $db->getQuery(true)
                    ->insert($db->quoteName('#__blaulicht_einsatz_bilder'))
                    ->columns([$db->quoteName('einsatz_id'), $db->quoteName('dateiname'), $db->quoteName('beschreibung'), $db->quoteName('ordering')])
                    ->values(implode(',', [
                        $newEinsatzId,
                        $db->quote($dateiname),
                        $db->quote((string) ($row->comment ?? '')),
                        (int) ($row->ordering ?? 0),
                    ]))
            )->execute();
            $count++;
        }

        $this->counts['bilder'] = $count;
        $this->log[] = "Bilder: {$count} migriert. Dateien bitte manuell per FTP kopieren.";
    }

    private function parseDate(string $date, bool $required = false): string
    {
        if (empty($date) || $date === '0000-00-00 00:00:00' || $date === '0000-00-00') {
            return $required ? date('Y-m-d H:i:s') : '';
        }
        $ts = strtotime($date);
        return $ts !== false ? date('Y-m-d H:i:s', $ts) : ($required ? date('Y-m-d H:i:s') : '');
    }
}
