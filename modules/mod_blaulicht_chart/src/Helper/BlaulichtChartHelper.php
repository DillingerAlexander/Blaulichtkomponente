<?php

/**
 * @package     Blaulicht.Module.BlaulichtChart
 * @subpackage  mod_blaulicht_chart
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Blaulicht\Module\BlaulichtChart\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

class BlaulichtChartHelper
{
    public function getData(object $params): object
    {
        $db         = Factory::getContainer()->get(DatabaseInterface::class);
        $offset     = max(0, min(5, (int) $params->get('jahr_offset', 0)));
        $jahr       = (int) date('Y') - $offset;
        $itemId     = (int) $params->get('link_itemid', 0);
        $state      = 1;

        $jahrStart = $jahr . '-01-01 00:00:00';
        $jahrEnde  = $jahr . '-12-31 23:59:59';

        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('a.id'),
                $db->quoteName('a.name'),
                $db->quoteName('a.farbe'),
                'COUNT(' . $db->quoteName('e.id') . ') AS ' . $db->quoteName('anzahl'),
            ])
            ->from($db->quoteName('#__blaulicht_einsaetze', 'e'))
            ->leftJoin(
                $db->quoteName('#__blaulicht_einsatzarten', 'a')
                . ' ON ' . $db->quoteName('a.id') . ' = ' . $db->quoteName('e.einsatzart_id')
            )
            ->where($db->quoteName('e.state') . ' = :state')
            ->where($db->quoteName('e.datum_alarm') . ' >= :start')
            ->where($db->quoteName('e.datum_alarm') . ' <= :ende')
            ->bind(':state', $state, ParameterType::INTEGER)
            ->bind(':start', $jahrStart)
            ->bind(':ende', $jahrEnde)
            ->group($db->quoteName('e.einsatzart_id'))
            ->group($db->quoteName('a.id'))
            ->group($db->quoteName('a.name'))
            ->group($db->quoteName('a.farbe'))
            ->order($db->quoteName('anzahl') . ' DESC');

        $rows = $db->setQuery($query)->loadObjectList() ?: [];

        $segmente = [];
        $gesamt   = 0;

        foreach ($rows as $row) {
            $anzahl  = (int) $row->anzahl;
            $gesamt += $anzahl;

            $segment          = new \stdClass();
            $segment->id      = (int) ($row->id ?? 0);
            $segment->name    = (string) ($row->name ?? 'Unbekannt');
            $segment->farbe   = (string) ($row->farbe ?: $this->fallbackFarbe($segment->name));
            $segment->anzahl  = $anzahl;
            $segment->url     = $this->buildUrl($segment->id, $jahr, $itemId);

            $segmente[] = $segment;
        }

        // Prozente berechnen
        foreach ($segmente as $s) {
            $s->prozent = $gesamt > 0 ? round(($s->anzahl / $gesamt) * 100, 1) : 0.0;
        }

        $data         = new \stdClass();
        $data->jahr   = $jahr;
        $data->gesamt = $gesamt;
        $data->segmente = $segmente;

        return $data;
    }

    private function buildUrl(int $artId, int $jahr, int $itemId): string
    {
        $url = 'index.php?option=com_blaulicht&view=einsaetze&year=' . $jahr;

        if ($artId > 0) {
            $url .= '&einsatzart_id=' . $artId;
        }

        if ($itemId > 0) {
            $url .= '&Itemid=' . $itemId;
        }

        return Route::_($url);
    }

    private function fallbackFarbe(string $name): string
    {
        $map = [
            'brand'         => '#e63946',
            'thl'           => '#f4a261',
            'rettungsdienst'=> '#2a9d8f',
            'abc'           => '#6a4c93',
        ];

        $key = strtolower(trim($name));

        foreach ($map as $pattern => $farbe) {
            if (str_contains($key, $pattern)) {
                return $farbe;
            }
        }

        // Deterministisch aus Name ableiten
        $hash = crc32($name);
        return sprintf('#%06x', abs($hash) % 0xFFFFFF);
    }
}
