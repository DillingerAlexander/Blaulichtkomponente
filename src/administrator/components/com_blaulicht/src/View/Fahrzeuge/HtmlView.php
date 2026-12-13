<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\View\Fahrzeuge;

defined('_JEXEC') or die;

use Blaulicht\Component\Blaulicht\Administrator\Helper\OptionenToolbarHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected $items;
    protected $pagination;

    public function display($tpl = null): void
    {
        $model = $this->getModel();

        $this->items      = $model->getItems();
        $this->pagination = $model->getPagination();

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_BLAULICHT_FAHRZEUGE_TITLE'), 'car');
        ToolbarHelper::addNew('fahrzeug.add');
        $user = $this->getCurrentUser();
        if ($user->authorise('core.edit.state', 'com_blaulicht')) {
            ToolbarHelper::publish('fahrzeuge.publish', 'JTOOLBAR_PUBLISH', true);
            ToolbarHelper::unpublish('fahrzeuge.unpublish', 'JTOOLBAR_UNPUBLISH', true);
        }
        ToolbarHelper::deleteList('', 'fahrzeuge.delete');
        OptionenToolbarHelper::add($user);
    }
}
