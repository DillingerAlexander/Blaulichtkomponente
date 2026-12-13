<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\View\Dashboard;

defined('_JEXEC') or die;

use Blaulicht\Component\Blaulicht\Administrator\Helper\OptionenToolbarHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Factory;

class HtmlView extends BaseHtmlView
{
    /** @var string Installierte Version */
    public string $version = '1.0.0';

    /** @var string Release-Datum */
    public string $releaseDate = '2026-03';

    /** @var string Joomla-Zielversion */
    public string $joomlaTarget = '';

    public function display($tpl = null): void
    {
        $this->version     = $this->getInstalledVersion();
        $this->joomlaTarget = $this->getJoomlaTarget();

        ToolbarHelper::title(Text::_('COM_BLAULICHT_DASHBOARD_TITLE'), 'fire');
        OptionenToolbarHelper::add($this->getCurrentUser());

        parent::display($tpl);
    }

    private function getInstalledVersion(): string
    {
        $xml = simplexml_load_file(JPATH_ADMINISTRATOR . '/components/com_blaulicht/blaulicht.xml');

        if ($xml && isset($xml->version)) {
            return (string) $xml->version;
        }

        return '1.0.0';
    }

    private function getJoomlaTarget(): string
    {
        $major = (int) explode('.', JVERSION)[0];
        return 'Joomla ' . $major;
    }
}
