<?php

declare(strict_types=1);

namespace Blaulicht\Module\BlaulichtStatistik\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

class BlaulichtStatistikHelper
{
    public function getStatistik(object $params): object
    {
        $db             = Factory::getContainer()->get(DatabaseInterface::class);
        $zeitraum       = (string) $params->get('zeitraum', 'jahr');
        $maxArten       = max(1, min(20, (int) $params->get('max_einsatzarten', 5)));
        $artIdFilter    = (int) $params->get('einsatzart_id', 0);
        $aktuellesJahr  = (int) date('Y');
        $vergleichJahre = max(0, min(10, (int) $params->get('vergleich_jahre', 1)));
        $state          = 1;

        $stats                  = new \stdClass();
        $stats->zeitraum        = $zeitraum;
        $stats->aktuelles_jahr  = $aktuellesJahr;
        $stats->vergleich_jahre = $vergleichJahre;

        // Gesamt-Anzahl (alle Jahre, state=1)
        $query = $db->getQuery(true)
            ->select('COUNT(' . $db->quoteName('e.id') . ')')
            ->from($db->quoteName('#__blaulicht_einsaetze', 'e'))
            ->where($db->quoteName('e.state') . ' = :state')
            ->bind(':state', $state, ParameterType::INTEGER);

        if ($artIdFilter > 0) {
            $query->where($db->quoteName('e.einsatzart_id') . ' = :artid')
                  ->bind(':artid', $artIdFilter, ParameterType::INTEGER);
        }

        $stats->gesamt = (int) $db->setQuery($query)->loadResult();

        // Einsätze dieses Jahr
        $jahrStart = $aktuellesJahr . '-01-01 00:00:00';
        $jahrEnde  = $aktuellesJahr . '-12-31 23:59:59';

        $query = $db->getQuery(true)
            ->select('COUNT(' . $db->quoteName('e.id') . ')')
            ->from($db->quoteName('#__blaulicht_einsaetze', 'e'))
            ->where($db->quoteName('e.state') . ' = :state')
            ->where($db->quoteName('e.datum_alarm') . ' >= :jahr_start')
            ->where($db->quoteName('e.datum_alarm') . ' <= :jahr_ende')
            ->bind(':state', $state, ParameterType::INTEGER)
            ->bind(':jahr_start', $jahrStart)
            ->bind(':jahr_ende', $jahrEnde);

        if ($artIdFilter > 0) {
            $query->where($db->quoteName('e.einsatzart_id') . ' = :artid')
                  ->bind(':artid', $artIdFilter, ParameterType::INTEGER);
        }

        $stats->dieses_jahr = (int) $db->setQuery($query)->loadResult();

        // Einsätze für die letzten X Jahre
        $stats->jahre_vergleich = [];
        for ($i = 1; $i <= $vergleichJahre; $i++) {
            $jahr      = $aktuellesJahr - $i;
            $vjStart   = $jahr . '-01-01 00:00:00';
            $vjEnde    = $jahr . '-12-31 23:59:59';

            $query = $db->getQuery(true)
                ->select('COUNT(' . $db->quoteName('e.id') . ')')
                ->from($db->quoteName('#__blaulicht_einsaetze', 'e'))
                ->where($db->quoteName('e.state') . ' = :state')
                ->where($db->quoteName('e.datum_alarm') . ' >= :vj_start_' . $i)
                ->where($db->quoteName('e.datum_alarm') . ' <= :vj_ende_' . $i)
                ->bind(':state', $state, ParameterType::INTEGER)
                ->bind(':vj_start_' . $i, $vjStart)
                ->bind(':vj_ende_' . $i, $vjEnde);

            if ($artIdFilter > 0) {
                $query->where($db->quoteName('e.einsatzart_id') . ' = :artid')
                      ->bind(':artid', $artIdFilter, ParameterType::INTEGER);
            }

            $stats->jahre_vergleich[$jahr] = (int) $db->setQuery($query)->loadResult();
        }

        // Einsätze letzter Kalendermonat
        $heute        = new \DateTimeImmutable();
        $ersterLetzt  = $heute->modify('first day of last month')->format('Y-m-d 00:00:00');
        $letzterLetzt = $heute->modify('last day of last month')->format('Y-m-d 23:59:59');

        $query = $db->getQuery(true)
            ->select('COUNT(' . $db->quoteName('e.id') . ')')
            ->from($db->quoteName('#__blaulicht_einsaetze', 'e'))
            ->where($db->quoteName('e.state') . ' = :state')
            ->where($db->quoteName('e.datum_alarm') . ' >= :vm_start')
            ->where($db->quoteName('e.datum_alarm') . ' <= :vm_ende')
            ->bind(':state', $state, ParameterType::INTEGER)
            ->bind(':vm_start', $ersterLetzt)
            ->bind(':vm_ende', $letzterLetzt);

        if ($artIdFilter > 0) {
            $query->where($db->quoteName('e.einsatzart_id') . ' = :artid')
                  ->bind(':artid', $artIdFilter, ParameterType::INTEGER);
        }

        $stats->vormonat = (int) $db->setQuery($query)->loadResult();

        // Einsatzarten-Aufschlüsselung
        $stats->einsatzarten = [];

        $query = $db->getQuery(true)
            ->select([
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
            ->bind(':state', $state, ParameterType::INTEGER)
            ->group($db->quoteName('e.einsatzart_id'))
            ->group($db->quoteName('a.name'))
            ->group($db->quoteName('a.farbe'))
            ->order($db->quoteName('anzahl') . ' DESC')
            ->setLimit($maxArten);

        if ($zeitraum === 'jahr') {
            $query->where($db->quoteName('e.datum_alarm') . ' >= :art_start')
                  ->where($db->quoteName('e.datum_alarm') . ' <= :art_ende')
                  ->bind(':art_start', $jahrStart)
                  ->bind(':art_ende', $jahrEnde);
        }

        if ($artIdFilter > 0) {
            $query->where($db->quoteName('e.einsatzart_id') . ' = :artid')
                  ->bind(':artid', $artIdFilter, ParameterType::INTEGER);
        }

        $rows = $db->setQuery($query)->loadObjectList() ?: [];

        // Summe im gewählten Zeitraum für Prozentberechnung
        $summeZeitraum = ($zeitraum === 'jahr') ? $stats->dieses_jahr : $stats->gesamt;

        foreach ($rows as $row) {
            $eintrag          = new \stdClass();
            $eintrag->name    = (string) ($row->name ?? 'Unbekannt');
            $eintrag->farbe   = (string) ($row->farbe ?? '#1E6FD9');
            $eintrag->anzahl  = (int) $row->anzahl;
            $eintrag->prozent = ($summeZeitraum > 0)
                ? round(($eintrag->anzahl / $summeZeitraum) * 100, 1)
                : 0.0;

            $stats->einsatzarten[] = $eintrag;
        }

        return $stats;
    }
}
