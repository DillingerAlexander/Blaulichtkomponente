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

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

class EinsatzModel extends BaseDatabaseModel
{
    public function getItem(int $id = 0): ?object
    {
        if ($id === 0) {
            $app = Factory::getApplication();
            $id  = $app->getInput()->getInt('id', 0);

            // Fallback: ID aus aktiven Menüeintrag-Params lesen
            if ($id === 0) {
                $menu = $app->getMenu()->getActive();
                if ($menu !== null) {
                    $id = (int) $menu->getParams()->get('id', 0);
                }
            }
        }

        if ($id === 0) {
            return null;
        }

        $db    = $this->getDatabase();
        $state = 1;

        $subNr = '(SELECT COUNT(*) FROM ' . $db->quoteName('#__blaulicht_einsaetze', 'nr')
            . ' WHERE ' . $db->quoteName('nr.state') . ' = 1'
            . ' AND YEAR(' . $db->quoteName('nr.datum_alarm') . ') = YEAR(' . $db->quoteName('e.datum_alarm') . ')'
            . ' AND (' . $db->quoteName('nr.datum_alarm') . ' < ' . $db->quoteName('e.datum_alarm')
            . ' OR (' . $db->quoteName('nr.datum_alarm') . ' = ' . $db->quoteName('e.datum_alarm')
            . ' AND ' . $db->quoteName('nr.id') . ' <= ' . $db->quoteName('e.id') . ')))';

        $query = $db->getQuery(true)
            ->select($db->quoteName([
                'e.id', 'e.titel', 'e.beschreibung',
                'e.datum_alarm', 'e.datum_ende',
                'e.einsatzort', 'e.lat', 'e.lng',
                'e.einsatzleiter', 'e.aufrufe',
            ]))
            ->select($subNr . ' AS ' . $db->quoteName('einsatz_nr'))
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
            ->where($db->quoteName('e.id') . ' = :id')
            ->where($db->quoteName('e.state') . ' = :state')
            ->bind(':id',    $id,    ParameterType::INTEGER)
            ->bind(':state', $state, ParameterType::INTEGER);

        $item = $db->setQuery($query)->loadObject();

        if (!$item) {
            return null;
        }

        // Aufrufe inkrementieren
        $upd = $db->getQuery(true)
            ->update($db->quoteName('#__blaulicht_einsaetze'))
            ->set($db->quoteName('aufrufe') . ' = ' . $db->quoteName('aufrufe') . ' + 1')
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($upd)->execute();
        $item->aufrufe = ($item->aufrufe ?? 0) + 1;

        $item->fahrzeuge = $this->getFahrzeuge($id);
        $item->wachen    = $this->getWachen($id);
        $item->bilder    = $this->getBilder($id);
        $item->prev_id   = $this->getAdjacentId($id, 'next');
        $item->next_id   = $this->getAdjacentId($id, 'prev');

        return $item;
    }

    private function getAdjacentId(int $currentId, string $direction): int
    {
        $db    = $this->getDatabase();
        $state = 1;

        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__blaulicht_einsaetze'))
            ->where($db->quoteName('state') . ' = :state')
            ->bind(':state', $state, ParameterType::INTEGER);

        if ($direction === 'next') {
            $query->where($db->quoteName('datum_alarm') . ' > (SELECT ' . $db->quoteName('datum_alarm') . ' FROM ' . $db->quoteName('#__blaulicht_einsaetze') . ' WHERE ' . $db->quoteName('id') . ' = :cid)')
                  ->order($db->quoteName('datum_alarm') . ' ASC');
        } else {
            $query->where($db->quoteName('datum_alarm') . ' < (SELECT ' . $db->quoteName('datum_alarm') . ' FROM ' . $db->quoteName('#__blaulicht_einsaetze') . ' WHERE ' . $db->quoteName('id') . ' = :cid)')
                  ->order($db->quoteName('datum_alarm') . ' DESC');
        }

        $query->bind(':cid', $currentId, ParameterType::INTEGER)
              ->setLimit(1);

        return (int) ($db->setQuery($query)->loadResult() ?? 0);
    }

    private function getFahrzeuge(int $einsatzId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['f.id', 'f.name', 'f.kurzname', 'f.funkrufname', 'f.url']))
            ->from($db->quoteName('#__blaulicht_einsatz_fahrzeuge', 'ef'))
            ->innerJoin(
                $db->quoteName('#__blaulicht_fahrzeuge', 'f')
                . ' ON ' . $db->quoteName('f.id') . ' = ' . $db->quoteName('ef.fahrzeug_id')
            )
            ->where($db->quoteName('ef.einsatz_id') . ' = :eid')
            ->bind(':eid', $einsatzId, ParameterType::INTEGER)
            ->order($db->quoteName('f.ordering') . ' ASC');

        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    private function getWachen(int $einsatzId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['w.id', 'w.name', 'w.kurzname']))
            ->from($db->quoteName('#__blaulicht_einsatz_wachen', 'ew'))
            ->innerJoin(
                $db->quoteName('#__blaulicht_wachen', 'w')
                . ' ON ' . $db->quoteName('w.id') . ' = ' . $db->quoteName('ew.wache_id')
            )
            ->where($db->quoteName('ew.einsatz_id') . ' = :eid')
            ->bind(':eid', $einsatzId, ParameterType::INTEGER)
            ->order($db->quoteName('w.ordering') . ' ASC');

        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    private function getBilder(int $einsatzId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'dateiname', 'beschreibung', 'ordering']))
            ->from($db->quoteName('#__blaulicht_einsatz_bilder'))
            ->where($db->quoteName('einsatz_id') . ' = :eid')
            ->bind(':eid', $einsatzId, ParameterType::INTEGER)
            ->order($db->quoteName('ordering') . ' ASC');

        return $db->setQuery($query)->loadObjectList() ?: [];
    }
}
