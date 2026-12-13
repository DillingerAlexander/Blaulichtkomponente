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

class EinsatzartTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__blaulicht_einsatzarten', 'id', $db);
        $this->setColumnAlias('published', 'state');
    }

    public function check(): bool
    {
        if (!parent::check()) {
            return false;
        }

        $name = trim((string) ($this->name ?? ''));

        if ($name === '') {
            $this->setError('COM_BLAULICHT_EINSATZART_ERROR_NAME_REQUIRED');
            return false;
        }

        $this->name = $name;

        if (($this->farbe ?? '') === '') {
            $this->farbe = '#cc0000';
        }

        if (($this->icon ?? '') === '') {
            $this->icon = null;
        }

        return true;
    }
}
