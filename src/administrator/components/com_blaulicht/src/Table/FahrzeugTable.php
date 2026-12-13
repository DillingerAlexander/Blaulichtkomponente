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

use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;

class FahrzeugTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__blaulicht_fahrzeuge', 'id', $db);
        $this->setColumnAlias('published', 'state');
    }

    public function check(): bool
    {
        if (!parent::check()) {
            return false;
        }

        $name = trim((string) ($this->name ?? ''));

        if ($name === '') {
            $this->setError('COM_BLAULICHT_FAHRZEUG_ERROR_NAME_REQUIRED');
            return false;
        }

        $this->name = $name;

        if (($this->baujahr ?? '') === '') {
            $this->baujahr = null;
        }

        return true;
    }
}
