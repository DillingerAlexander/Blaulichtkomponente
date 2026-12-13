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
use Joomla\Database\ParameterType;

class KategorienModel extends ListModel
{
    public function __construct($config = [])
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['id', 'k.name', 'k.state', 'k.ordering', 'k.einsatzart_id'];
        }

        parent::__construct($config);
    }

    protected function getListQuery()
    {
        $db     = $this->getDatabase();
        $prefix = $db->getPrefix();

        // Prüfen ob einsatzart_id-Spalte existiert (Migration evtl. noch nicht gelaufen)
        try {
            $hasCol = (bool) $db->setQuery(
                "SHOW COLUMNS FROM `{$prefix}blaulicht_kategorien` LIKE 'einsatzart_id'"
            )->loadResult();
        } catch (\Exception $e) {
            $hasCol = false;
        }

        $baseSelect = ['k.id', 'k.name', 'k.ordering', 'k.state'];
        if ($hasCol) {
            $baseSelect[] = 'k.einsatzart_id';
        }

        $query = $db->getQuery(true)
            ->select($db->quoteName($baseSelect))
            ->from($db->quoteName('#__blaulicht_kategorien', 'k'));

        if ($hasCol) {
            $query->select($db->quoteName('ea.name', 'einsatzart_name'))
                  ->leftJoin(
                      $db->quoteName('#__blaulicht_einsatzarten', 'ea')
                      . ' ON ' . $db->quoteName('ea.id') . ' = ' . $db->quoteName('k.einsatzart_id')
                  );
        }

        // Filter: state
        $state = $this->getState('filter.state', '');
        if ($state !== '' && $state !== null && $state !== '*') {
            $stateInt = (int) $state;
            $query->where($db->quoteName('k.state') . ' = :state')
                  ->bind(':state', $stateInt, ParameterType::INTEGER);
        }

        // Filter: Einsatzart (nur wenn Spalte existiert)
        $einsatzartId = (int) $this->getState('filter.einsatzart_id', 0);
        if ($hasCol && $einsatzartId > 0) {
            $query->where($db->quoteName('k.einsatzart_id') . ' = :eaid')
                  ->bind(':eaid', $einsatzartId, ParameterType::INTEGER);
        }

        // Filter: Suche
        $search = $this->getState('filter.search');
        if (!empty($search)) {
            $like = '%' . $db->escape($search, true) . '%';
            $query->where($db->quoteName('k.name') . ' LIKE :search')
                  ->bind(':search', $like, ParameterType::STRING);
        }

        $orderCol = $this->getState('list.ordering', 'k.ordering');
        $orderDir = strtoupper($this->getState('list.direction', 'ASC')) === 'ASC' ? 'ASC' : 'DESC';
        $query->order($db->quoteName($orderCol) . ' ' . $orderDir);

        return $query;
    }

    protected function populateState($ordering = 'k.ordering', $direction = 'ASC'): void
    {
        parent::populateState($ordering, $direction);
    }
}
