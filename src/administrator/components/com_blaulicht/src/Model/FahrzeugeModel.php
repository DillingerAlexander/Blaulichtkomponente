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

class FahrzeugeModel extends ListModel
{
    public function __construct($config = [])
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['id', 'name', 'kurzname', 'funkrufname', 'state', 'ordering'];
        }

        parent::__construct($config);
    }

    protected function getListQuery()
    {
        $db    = $this->getDatabase();
        $state = (int) $this->getState('filter.state', -1);

        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'name', 'kurzname', 'funkrufname', 'baujahr', 'ordering', 'state']))
            ->from($db->quoteName('#__blaulicht_fahrzeuge'));

        if ($state >= 0) {
            $query->where($db->quoteName('state') . ' = :state')
                  ->bind(':state', $state, ParameterType::INTEGER);
        }

        $orderCol = $this->getState('list.ordering', 'ordering');
        $orderDir = $this->getState('list.direction', 'ASC');
        $query->order($db->quoteName($orderCol) . ' ' . $orderDir);

        return $query;
    }

    protected function populateState($ordering = 'ordering', $direction = 'ASC'): void
    {
        parent::populateState($ordering, $direction);
    }
}
