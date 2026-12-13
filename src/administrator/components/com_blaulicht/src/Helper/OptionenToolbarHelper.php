<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\User\User;

/**
 * Fügt den "Optionen"-Button einheitlich in die Backend-Ansichten ein.
 *
 * Wie in den Joomla-Core-Komponenten erhält ihn, wer "Konfigurieren"
 * (core.admin) ODER "Nur Optionen konfigurieren" (core.options) darf.
 */
final class OptionenToolbarHelper
{
    public static function add(User $user): void
    {
        if ($user->authorise('core.admin', 'com_blaulicht') || $user->authorise('core.options', 'com_blaulicht')) {
            ToolbarHelper::preferences('com_blaulicht');
        }
    }
}
