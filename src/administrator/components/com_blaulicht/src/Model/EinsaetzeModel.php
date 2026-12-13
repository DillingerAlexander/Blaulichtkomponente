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

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\DatabaseQuery;
use Joomla\Database\ParameterType;

/**
 * Listen-Modell für Einsätze.
 *
 * Liefert die gefilterte, paginierte Einsatzliste für das Backend.
 */
class EinsaetzeModel extends ListModel
{
    /**
     * Konstruktor.
     *
     * @param   array<string, mixed>  $config  Konfigurationsarray.
     */
    public function __construct(array $config = [])
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id',
                'a.titel',
                'a.datum_alarm',
                'a.datum_ende',
                'a.state',
                'a.einsatzart_id',
            ];
        }

        parent::__construct($config);
    }

    /**
     * Erstellt die Datenbankabfrage für die Einsatzliste.
     *
     * @return  DatabaseQuery
     */
    protected function getListQuery(): DatabaseQuery
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true);

        $query->select(
            $db->quoteName(
                [
                    'a.id',
                    'a.titel',
                    'a.datum_alarm',
                    'a.datum_ende',
                    'a.einsatzort',
                    'a.state',
                    'a.einsatzleiter',
                    'a.aufrufe',
                ],
            )
        );

        // Laufende Nummer pro Jahr (nur veröffentlichte Einsätze zählen)
        $subNr = '(SELECT COUNT(*) FROM ' . $db->quoteName('#__blaulicht_einsaetze', 'nr')
            . ' WHERE ' . $db->quoteName('nr.state') . ' = 1'
            . ' AND YEAR(' . $db->quoteName('nr.datum_alarm') . ') = YEAR(' . $db->quoteName('a.datum_alarm') . ')'
            . ' AND (' . $db->quoteName('nr.datum_alarm') . ' < ' . $db->quoteName('a.datum_alarm')
            . ' OR (' . $db->quoteName('nr.datum_alarm') . ' = ' . $db->quoteName('a.datum_alarm')
            . ' AND ' . $db->quoteName('nr.id') . ' <= ' . $db->quoteName('a.id') . ')))';
        $query->select($subNr . ' AS ' . $db->quoteName('einsatz_nr'));

        $query->select(
            $db->quoteName(['ea.name', 'ea.farbe'], ['einsatzart_name', 'einsatzart_farbe'])
        );

        $query->from($db->quoteName('#__blaulicht_einsaetze', 'a'));

        $query->leftJoin(
            $db->quoteName('#__blaulicht_einsatzarten', 'ea')
            . ' ON ' . $db->quoteName('ea.id') . ' = ' . $db->quoteName('a.einsatzart_id')
        );

        // Filter: state (Standard: alle anzeigen im Backend)
        $state = $this->getState('filter.state', '');

        if ($state !== '' && $state !== null && $state !== '*') {
            $stateInt = (int) $state;
            $query->where($db->quoteName('a.state') . ' = :state')
                ->bind(':state', $stateInt, ParameterType::INTEGER);
        }

        // Filter: Suche (LIKE auf titel)
        $search = $this->getState('filter.search');

        if (!empty($search)) {
            $searchVal = '%' . $db->escape($search, true) . '%';
            $query->where($db->quoteName('a.titel') . ' LIKE :search')
                ->bind(':search', $searchVal, ParameterType::STRING);
        }

        // Filter: Einsatzart
        $einsatzartId = $this->getState('filter.einsatzart_id');

        if (!empty($einsatzartId)) {
            $einsatzartIdInt = (int) $einsatzartId;
            $query->where($db->quoteName('a.einsatzart_id') . ' = :einsatzart_id')
                ->bind(':einsatzart_id', $einsatzartIdInt, ParameterType::INTEGER);
        }

        // Sortierung
        $ordering  = $this->getState('list.ordering', 'a.datum_alarm');
        $direction = $this->getState('list.direction', 'DESC');

        // Whitelist gegen SQL-Injection bei ORDER BY
        $allowedOrdering = [
            'a.id',
            'a.titel',
            'a.datum_alarm',
            'a.datum_ende',
            'a.state',
            'a.einsatzart_id',
        ];

        if (!\in_array($ordering, $allowedOrdering, true)) {
            $ordering = 'a.datum_alarm';
        }

        $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        $query->order($db->quoteName($ordering) . ' ' . $direction);

        return $query;
    }

    /**
     * Initialisiert den State — Joomla 6 ListModel übernimmt die Filter automatisch.
     *
     * @param   string|null  $ordering   Standard-Sortierfeld.
     * @param   string|null  $direction  Standard-Sortierrichtung.
     *
     * @return  void
     */
    protected function populateState($ordering = 'a.datum_alarm', $direction = 'DESC'): void
    {
        parent::populateState($ordering, $direction);
    }
}
