<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Blaulicht\Component\Blaulicht\Administrator\View\Ffagent;

defined('_JEXEC') or die;

use Blaulicht\Component\Blaulicht\Administrator\Service\LicenseInfo;
use Blaulicht\Component\Blaulicht\Administrator\Service\LicenseService;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * HTML view for the FF-Agent XML import feature.
 */
class HtmlView extends BaseHtmlView
{
    public LicenseInfo $license;

    /** Number of entries currently in the import queue. */
    public int $queueCount = 0;

    public function display($tpl = null): void
    {
        $this->license = LicenseService::getCurrent();

        if ($this->license->hasFeature('ffagent')) {
            $session          = Factory::getApplication()->getSession();
            $this->queueCount = count($session->get('blaulicht.ffagent.queue', []));
        }

        ToolbarHelper::title(Text::_('COM_BLAULICHT_FFAGENT_TITLE'), 'upload');

        parent::display($tpl);
    }
}
