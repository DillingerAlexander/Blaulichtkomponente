<?php

declare(strict_types=1);

namespace Blaulicht\Module\BlaulichtLast\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

class BlaulichtLastHelper
{
    public function getItems(Registry $params): array
    {
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $anzahl = max(1, (int) $params->get('anzahl', 5));
        $artId  = (int) $params->get('einsatzart_id', 0);
        $state  = 1;

        $query = $db->getQuery(true)
            ->select($db->quoteName(['e.id', 'e.titel', 'e.datum_alarm', 'e.einsatzort']))
            ->select($db->quoteName('a.name',  'einsatzart_name'))
            ->select($db->quoteName('a.farbe', 'einsatzart_farbe'))
            ->select($db->quoteName('k.name',  'kategorie_name'))
            ->from($db->quoteName('#__blaulicht_einsaetze', 'e'))
            ->leftJoin(
                $db->quoteName('#__blaulicht_einsatzarten', 'a')
                . ' ON ' . $db->quoteName('a.id') . ' = ' . $db->quoteName('e.einsatzart_id')
            )
            ->leftJoin(
                $db->quoteName('#__blaulicht_kategorien', 'k')
                . ' ON ' . $db->quoteName('k.id') . ' = ' . $db->quoteName('e.kategorie_id')
            )
            ->where($db->quoteName('e.state') . ' = :state')
            ->bind(':state', $state, ParameterType::INTEGER)
            ->order($db->quoteName('e.datum_alarm') . ' DESC')
            ->setLimit($anzahl);

        if ($artId > 0) {
            $query->where($db->quoteName('e.einsatzart_id') . ' = :artid')
                  ->bind(':artid', $artId, ParameterType::INTEGER);
        }

        return $db->setQuery($query)->loadObjectList() ?: [];
    }
}
