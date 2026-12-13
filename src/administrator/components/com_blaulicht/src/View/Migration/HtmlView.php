<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\View\Migration;

defined('_JEXEC') or die;

use Blaulicht\Component\Blaulicht\Administrator\Service\LicenseInfo;
use Blaulicht\Component\Blaulicht\Administrator\Service\LicenseService;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    /** @var array{ok: bool, tables: array<string, array{exists: bool, count: int}>} */
    public array $preflight = ['ok' => false, 'tables' => []];

    public LicenseInfo $license;

    public function display($tpl = null): void
    {
        $this->license = LicenseService::getCurrent();

        if ($this->license->hasFeature('migration')) {
            /** @var \Blaulicht\Component\Blaulicht\Administrator\Model\MigrationModel $model */
            $model           = $this->getModel('Migration');
            $this->preflight = $model->preflight();
        }

        ToolbarHelper::title(Text::_('COM_BLAULICHT_MIGRATION_TITLE'), 'upload');

        parent::display($tpl);
    }
}
