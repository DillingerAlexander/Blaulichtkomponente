<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Site\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

class EinsaetzeModel extends ListModel
{
    public function __construct($config = [])
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['id', 'datum_alarm', 'titel', 'einsatzart_id'];
        }

        parent::__construct($config);
    }

    protected function getListQuery()
    {
        $db    = $this->getDatabase();
        $state = 1;

        $query = $db->getQuery(true)
            ->select($db->quoteName([
                'e.id', 'e.titel', 'e.datum_alarm', 'e.datum_ende',
                'e.einsatzort', 'e.lat', 'e.lng', 'e.einsatzart_id',
                'e.alarmierungsart_id', 'e.kategorie_id',
            ]));

        // Laufende Jahres-Nummer (state=1, keine Lücken bei Löschungen)
        $subNr = '(SELECT COUNT(*) FROM ' . $db->quoteName('#__blaulicht_einsaetze', 'nr')
            . ' WHERE ' . $db->quoteName('nr.state') . ' = 1'
            . ' AND YEAR(' . $db->quoteName('nr.datum_alarm') . ') = YEAR(' . $db->quoteName('e.datum_alarm') . ')'
            . ' AND (' . $db->quoteName('nr.datum_alarm') . ' < ' . $db->quoteName('e.datum_alarm')
            . ' OR (' . $db->quoteName('nr.datum_alarm') . ' = ' . $db->quoteName('e.datum_alarm')
            . ' AND ' . $db->quoteName('nr.id') . ' <= ' . $db->quoteName('e.id') . ')))';
        $query->select($subNr . ' AS ' . $db->quoteName('einsatz_nr'));

        // Vorschaubild: erstes Bild des Einsatzes
        $subBild = '(SELECT ' . $db->quoteName('dateiname')
            . ' FROM ' . $db->quoteName('#__blaulicht_einsatz_bilder', 'bi')
            . ' WHERE ' . $db->quoteName('bi.einsatz_id') . ' = ' . $db->quoteName('e.id')
            . ' ORDER BY ' . $db->quoteName('bi.ordering') . ' ASC LIMIT 1)';
        $query->select($subBild . ' AS ' . $db->quoteName('vorschau_bild'));

        $query
            ->select($db->quoteName('a.name',  'einsatzart_name'))
            ->select($db->quoteName('a.farbe', 'einsatzart_farbe'))
            ->select($db->quoteName('a.icon',  'einsatzart_icon'))
            ->select($db->quoteName('al.name', 'alarmierungsart_name'))
            ->select($db->quoteName('k.name',  'kategorie_name'))
            ->from($db->quoteName('#__blaulicht_einsaetze', 'e'))
            ->leftJoin(
                $db->quoteName('#__blaulicht_einsatzarten', 'a')
                . ' ON ' . $db->quoteName('a.id') . ' = ' . $db->quoteName('e.einsatzart_id')
            )
            ->leftJoin(
                $db->quoteName('#__blaulicht_alarmierungsarten', 'al')
                . ' ON ' . $db->quoteName('al.id') . ' = ' . $db->quoteName('e.alarmierungsart_id')
            )
            ->leftJoin(
                $db->quoteName('#__blaulicht_kategorien', 'k')
                . ' ON ' . $db->quoteName('k.id') . ' = ' . $db->quoteName('e.kategorie_id')
            )
            ->where($db->quoteName('e.state') . ' = :state')
            ->bind(':state', $state, ParameterType::INTEGER);

        // Jahresfilter
        $year = (int) $this->getState('filter.year', 0);
        if ($year > 0) {
            $query->where('YEAR(' . $db->quoteName('e.datum_alarm') . ') = :year')
                  ->bind(':year', $year, ParameterType::INTEGER);
        }

        // Einsatzart-Filter
        $artId = (int) $this->getState('filter.einsatzart_id', 0);
        if ($artId > 0) {
            $query->where($db->quoteName('e.einsatzart_id') . ' = :artid')
                  ->bind(':artid', $artId, ParameterType::INTEGER);
        }

        $query->order($db->quoteName('e.datum_alarm') . ' DESC');

        return $query;
    }

    protected function populateState($ordering = 'datum_alarm', $direction = 'DESC'): void
    {
        $app   = \Joomla\CMS\Factory::getApplication();
        $input = $app->getInput();

        $year  = $input->getInt('year', 0);
        $artId = $input->getInt('einsatzart_id', 0);

        // Standardjahr aus Menüeintrag-Params als Fallback
        if ($year === 0) {
            $menu = $app->getMenu()->getActive();
            if ($menu !== null) {
                $year = (int) $menu->getParams()->get('default_year', 0);
            }
        }

        $this->setState('filter.year', $year);
        $this->setState('filter.einsatzart_id', $artId);

        parent::populateState($ordering, $direction);
    }

    public function getAvailableYears(): array
    {
        $db    = $this->getDatabase();
        $state = 1;

        $query = $db->getQuery(true)
            ->select('DISTINCT YEAR(' . $db->quoteName('datum_alarm') . ') AS jahr')
            ->from($db->quoteName('#__blaulicht_einsaetze'))
            ->where($db->quoteName('state') . ' = :state')
            ->bind(':state', $state, ParameterType::INTEGER)
            ->order('jahr DESC');

        return $db->setQuery($query)->loadColumn() ?: [];
    }

    public function getEinsatzarten(): array
    {
        $db    = $this->getDatabase();
        $state = 1;

        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'name', 'farbe']))
            ->from($db->quoteName('#__blaulicht_einsatzarten'))
            ->where($db->quoteName('state') . ' = :state')
            ->bind(':state', $state, ParameterType::INTEGER)
            ->order($db->quoteName('name') . ' ASC');

        return $db->setQuery($query)->loadObjectList() ?: [];
    }
}
