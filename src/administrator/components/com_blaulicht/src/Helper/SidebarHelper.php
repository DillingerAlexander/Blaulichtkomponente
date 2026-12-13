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

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

class SidebarHelper
{
    public static function addEntries(string $activeView): void
    {
        HTMLHelper::_('sidebar.addEntry',
            Text::_('COM_BLAULICHT_MENU_EINSAETZE'),
            'index.php?option=com_blaulicht&view=einsaetze',
            $activeView === 'einsaetze'
        );

        HTMLHelper::_('sidebar.addEntry',
            Text::_('COM_BLAULICHT_MENU_FAHRZEUGE'),
            'index.php?option=com_blaulicht&view=fahrzeuge',
            $activeView === 'fahrzeuge'
        );

        HTMLHelper::_('sidebar.addEntry',
            Text::_('COM_BLAULICHT_MENU_EINSATZARTEN'),
            'index.php?option=com_blaulicht&view=einsatzarten',
            $activeView === 'einsatzarten'
        );

        HTMLHelper::_('sidebar.addEntry',
            Text::_('COM_BLAULICHT_MENU_ALARMIERUNGSARTEN'),
            'index.php?option=com_blaulicht&view=alarmierungsarten',
            $activeView === 'alarmierungsarten'
        );

        HTMLHelper::_('sidebar.addEntry',
            Text::_('COM_BLAULICHT_MENU_KATEGORIEN'),
            'index.php?option=com_blaulicht&view=kategorien',
            $activeView === 'kategorien'
        );

        HTMLHelper::_('sidebar.addEntry',
            Text::_('COM_BLAULICHT_MENU_WACHEN'),
            'index.php?option=com_blaulicht&view=wachen',
            $activeView === 'wachen'
        );
    }
}
