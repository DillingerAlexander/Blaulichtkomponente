<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;

/**
 * Tabellen-Klasse für Einsätze.
 *
 * Verwaltet den Datenbankzugriff auf #__blaulicht_einsaetze.
 */
class EinsatzTable extends Table
{
    /**
     * Konstruktor.
     *
     * @param   DatabaseInterface  $db  Datenbankverbindung via DI-Container.
     */
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__blaulicht_einsaetze', 'id', $db);

        $this->setColumnAlias('published', 'state');
    }

    /**
     * Validiert den Datensatz vor dem Speichern.
     *
     * @return  bool  True wenn valide, sonst false.
     */
    public function check(): bool
    {
        if (!parent::check()) {
            return false;
        }

        $titel = trim((string) ($this->titel ?? ''));

        if ($titel === '') {
            $this->setError('COM_BLAULICHT_EINSATZ_ERROR_TITEL_REQUIRED');

            return false;
        }

        $datumAlarm = trim((string) ($this->datum_alarm ?? ''));

        if ($datumAlarm === '') {
            $this->setError('COM_BLAULICHT_EINSATZ_ERROR_DATUM_ALARM_REQUIRED');

            return false;
        }

        $this->titel = $titel;

        // Optionale Felder: leerer String → null (MySQL strict mode)
        foreach (['lat', 'lng', 'einsatzart_id', 'alarmierungsart_id', 'kategorie_id'] as $field) {
            if (($this->$field ?? '') === '') {
                $this->$field = null;
            }
        }

        if (($this->datum_ende ?? '') === '') {
            $this->datum_ende = null;
        }

        return true;
    }

    /**
     * Speichert den Datensatz und setzt Timestamps.
     *
     * @param   bool  $updateNulls  NULL-Werte ebenfalls aktualisieren.
     *
     * @return  bool  True bei Erfolg, sonst false.
     */
    public function store($updateNulls = false): bool
    {
        $now = Factory::getDate()->toSql();

        $user = Factory::getApplication()->getIdentity();

        if (empty($this->id)) {
            if (empty($this->created)) {
                $this->created = $now;
            }

            if (empty($this->created_by) && $user !== null) {
                $this->created_by = $user->id;
            }
        }

        $this->modified = $now;

        if ($user !== null) {
            $this->modified_by = $user->id;
        }

        return parent::store($updateNulls);
    }
}
