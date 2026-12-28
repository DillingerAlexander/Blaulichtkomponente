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

use Blaulicht\Component\Blaulicht\Administrator\Helper\EikoFeldMapper;
use Blaulicht\Component\Blaulicht\Administrator\Helper\MigrationBilder;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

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

    /** true: Einsatzarten aus eiko_einsatzarten (Feld data1), false: Altmodus aus tickerkat */
    private bool $einsatzartenTabelle = false;

    /** @var array<int, string> eiko_tickerkat: alte ID → Titel */
    private array $tickerkatTitel = [];

    /** @var array<int, string> neue Einsatzart-ID → Name */
    private array $einsatzartNamen = [];

    /** @var array<string, int> Einsatzart-Name (klein) → neue ID */
    private array $einsatzartNachName = [];

    /** @var array<string, int> "einsatzartId:stichwort" → neue Kategorie-ID */
    private array $kategorieNachSchluessel = [];

    /** @var array<int, array{0: int, 1: string}> neue Einsatz-ID → [alte ID, Titelbild-Pfad] */
    private array $titelbilder = [];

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
            'einsatzarten'      => ['eiko_einsatzarten', 'eiko_tickerkat'],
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

    /**
     * Einsatzarten: In der Einsatzkomponente ist die Einsatzart (Feld data1)
     * eine eigene Tabelle eiko_einsatzarten; eiko_tickerkat enthält die
     * Einsatzkategorien (Alarmstichworte). Nur wenn eiko_einsatzarten fehlt,
     * wird der Altmodus genutzt ("Einsatzart > Stichwort" aus tickerkat).
     */
    private function migrateEinsatzarten(): void
    {
        if ($this->hasTable('eiko_tickerkat')) {
            $rows = $this->getDatabase()->setQuery('SELECT * FROM `' . $this->tableName('eiko_tickerkat') . '`')->loadObjectList();
            foreach ($rows as $row) {
                $this->tickerkatTitel[(int) $row->id] = trim((string) ($row->title ?? ''));
            }
        }

        if (!$this->hasTable('eiko_einsatzarten')) {
            $this->migrateEinsatzartenAusTickerkat();
            return;
        }

        $this->einsatzartenTabelle = true;
        $rows = $this->getDatabase()->setQuery('SELECT * FROM `' . $this->tableName('eiko_einsatzarten') . '`')->loadObjectList();

        foreach ($rows as $row) {
            $neu = $this->legeEinsatzartAn(
                (string) ($row->title ?? ''),
                EikoFeldMapper::farbe((string) ($row->marker ?? '')),
                (int) ($row->ordering ?? 0),
                (int) ($row->state ?? 1)
            );
            $this->einsatzartMap[(int) $row->id] = $neu;
        }

        $this->counts['einsatzarten'] = count($this->einsatzartNamen);
        $this->log[] = 'Einsatzarten: ' . count($this->einsatzartNamen) . ' aus eiko_einsatzarten übernommen.';
    }

    private function legeEinsatzartAn(string $name, string $farbe = '#cc0000', int $ordering = 0, int $state = 1): int
    {
        $name     = mb_substr(trim($name) !== '' ? trim($name) : 'Ohne Einsatzart', 0, 100);
        $schluessel = mb_strtolower($name);

        if (isset($this->einsatzartNachName[$schluessel])) {
            return $this->einsatzartNachName[$schluessel];
        }

        $row = (object) ['name' => $name, 'farbe' => $farbe, 'icon' => '', 'ordering' => $ordering, 'state' => $state];
        $this->getDatabase()->insertObject('#__blaulicht_einsatzarten', $row, 'id');

        $id = (int) $row->id;
        $this->einsatzartNachName[$schluessel] = $id;
        $this->einsatzartNamen[$id]            = $name;

        return $id;
    }

    /**
     * Kategorie (Alarmstichwort) je Einsatzart anlegen, dedupliziert.
     */
    private function legeKategorieAn(int $einsatzartId, string $stichwort): ?int
    {
        $stichwort = mb_substr(trim($stichwort), 0, 100);

        if ($stichwort === '') {
            return null;
        }

        $schluessel = $einsatzartId . ':' . mb_strtolower($stichwort);

        if (!isset($this->kategorieNachSchluessel[$schluessel])) {
            $row = (object) ['name' => $stichwort, 'einsatzart_id' => $einsatzartId, 'ordering' => 0, 'state' => 1];
            $this->getDatabase()->insertObject('#__blaulicht_kategorien', $row, 'id');
            $this->kategorieNachSchluessel[$schluessel] = (int) $row->id;
        }

        return $this->kategorieNachSchluessel[$schluessel];
    }

    /**
     * Altmodus für Installationen ohne eiko_einsatzarten.
     */
    private function migrateEinsatzartenAusTickerkat(): void
    {
        $db = $this->getDatabase();

        $source = 'eiko_tickerkat';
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
                $this->einsatzartNamen[$nameToId[$einsatzartName]] = $einsatzartName;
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
            $details = EikoFeldMapper::fahrzeugDetails($row);

            $neu = (object) [
                'name'        => mb_substr((string) ($row->name ?? ''), 0, 100),
                'kurzname'    => mb_substr((string) ($row->kurzname ?? $row->shortname ?? ''), 0, 20),
                'funkrufname' => $details['funkrufname'] !== '' ? $details['funkrufname'] : null,
                'baujahr'     => $details['baujahr'],
                'bild'        => $details['bild'] !== '' ? $details['bild'] : null,
                'url'         => $details['url'] !== '' ? $details['url'] : null,
                'ordering'    => (int) ($row->ordering ?? 0),
                'state'       => (int) ($row->state ?? 1),
            ];
            $db->insertObject('#__blaulicht_fahrzeuge', $neu, 'id');
            $this->fahrzeugMap[(int) $row->id] = (int) $neu->id;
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

        $fehler = 0;

        foreach ($rows as $row) {
            $alteId = (int) $row->id;

            try {
                [$einsatzartId, $kategorieId, $alarmstichwort] = $this->zuordnung($row);

                // Alarmierungsart: Feld heißt "alerting" in eiko_einsatzberichte
                $alertingId = (int) ($row->alerting ?? $row->alarmierungsart_id ?? 0);
                $datumEnde  = $this->parseDate((string) ($row->date3 ?? ''));
                $desc       = (string) ($row->desc ?? '');

                $neu = (object) [
                    // Alte ID behalten: Bildordner, Links und Lesezeichen passen weiter (#3)
                    'id'                 => $alteId,
                    'titel'              => EikoFeldMapper::titel(
                        (string) ($row->summary ?? ''),
                        $alarmstichwort,
                        $this->einsatzartNamen[$einsatzartId] ?? ''
                    ),
                    'kurzbericht'        => EikoFeldMapper::kurzbericht($desc),
                    'beschreibung'       => $desc,
                    'datum_alarm'        => $this->parseDate((string) ($row->date1 ?? ''), true),
                    'datum_ende'         => $datumEnde !== '' ? $datumEnde : null,
                    'einsatzart_id'      => $einsatzartId,
                    'kategorie_id'       => $kategorieId,
                    'alarmierungsart_id' => $this->alarmierungMap[$alertingId] ?? null,
                    'alarmstichwort'     => mb_substr($alarmstichwort, 0, 100),
                    'einsatzort'         => mb_substr((string) ($row->address ?? ''), 0, 255),
                    'lat'                => $this->koordinate($row->gmap_report_latitude ?? null),
                    'lng'                => $this->koordinate($row->gmap_report_longitude ?? null),
                    'einsatzleiter'      => mb_substr((string) ($row->boss ?? ''), 0, 100),
                    'state'              => (int) ($row->state ?? 0),
                    'aufrufe'            => max(0, (int) ($row->counter ?? $row->aufrufe ?? 0)),
                    'created'            => $this->parseDate((string) ($row->createdate ?? ''), true),
                    'created_by'         => max(0, (int) ($row->created_by ?? 0)),
                ];

                $db->insertObject('#__blaulicht_einsaetze', $neu);
            } catch (\Throwable $e) {
                $fehler++;
                $this->log[] = "[FEHLER] Einsatz ID {$alteId} übersprungen: " . $e->getMessage();
                continue;
            }

            $this->einsatzMap[$alteId] = $alteId;

            $titelbild = trim((string) ($row->image ?? ''));
            if ($titelbild !== '') {
                $this->titelbilder[$alteId] = [$alteId, $titelbild];
            }

            $this->linkFahrzeuge($alteId, (string) ($row->vehicles ?? ''));
            $this->linkWachen($alteId, (string) ($row->auswahl_orga ?? ''));
            $count++;
        }

        $this->counts['einsaetze'] = $count;
        $this->log[] = "Einsätze: {$count} migriert (IDs aus der Einsatzkomponente übernommen)"
            . ($fehler > 0 ? ", {$fehler} mit Fehler übersprungen." : '.');
    }

    /**
     * Ermittelt Einsatzart, Kategorie und Alarmstichwort eines Einsatzes.
     *
     * @return array{0: ?int, 1: ?int, 2: string}
     */
    private function zuordnung(object $row): array
    {
        $tickerkatId = (int) ($row->tickerkat ?? 0);

        if (!$this->einsatzartenTabelle) {
            return [
                $this->einsatzartMap[$tickerkatId] ?? null,
                $this->kategorieMap[$tickerkatId] ?? null,
                $this->alarmstichwortMap[$tickerkatId] ?? '',
            ];
        }

        // data1 ist die ID aus eiko_einsatzarten; ältere Daten enthalten teils den Namen
        $data1        = trim((string) ($row->data1 ?? ''));
        $einsatzartId = ctype_digit($data1)
            ? ($this->einsatzartMap[(int) $data1] ?? null)
            : ($data1 !== '' ? $this->legeEinsatzartAn(strip_tags($data1)) : null);

        $stichwort = EikoFeldMapper::teileKategorie($this->tickerkatTitel[$tickerkatId] ?? '')[1];

        $kategorieId = ($einsatzartId !== null && $stichwort !== '')
            ? $this->legeKategorieAn($einsatzartId, $stichwort)
            : null;

        return [$einsatzartId, $kategorieId, $stichwort];
    }

    private function koordinate(mixed $wert): ?float
    {
        if ($wert === null || trim((string) $wert) === '' || !is_numeric($wert) || (float) $wert === 0.0) {
            return null;
        }

        return (float) $wert;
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
        @set_time_limit(0);

        $bilder = new MigrationBilder($this->getDatabase());

        // Titelbild (eiko_einsatzberichte.image) als erstes Bild (#24)
        foreach ($this->titelbilder as $einsatzId => [$alteId, $pfad]) {
            $bilder->uebernehmen($einsatzId, $alteId, $pfad, '', 0);
        }

        if ($this->hasTable('eiko_images')) {
            $rows = $this->getDatabase()
                ->setQuery('SELECT * FROM `' . $this->tableName('eiko_images') . '` ORDER BY report_id, ordering')
                ->loadObjectList();

            foreach ($rows as $row) {
                $alteId    = (int) ($row->report_id ?? 0);
                $einsatzId = $this->einsatzMap[$alteId] ?? null;

                if ($einsatzId === null) {
                    continue;
                }

                // +1, damit das Titelbild vorne bleibt; doppelte Dateien werden übersprungen
                $bilder->uebernehmen($einsatzId, $alteId, (string) ($row->image ?? ''), (string) ($row->comment ?? ''), (int) ($row->ordering ?? 0) + 1);
            }
        }

        $this->counts['bilder'] = $bilder->kopiert + $bilder->fehlend;
        $this->log[] = "Bilder: {$bilder->kopiert} kopiert (Originale bleiben erhalten).";

        if ($bilder->fehlend > 0) {
            $this->log[] = "[HINWEIS] {$bilder->fehlend} Bilddateien nicht gefunden. Bitte manuell nach images/com_blaulicht/einsatz_{ID}/ kopieren, z. B.: "
                . implode(', ', array_slice($bilder->fehlendListe, 0, 10))
                . ($bilder->fehlend > 10 ? ' …' : '');
        }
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
