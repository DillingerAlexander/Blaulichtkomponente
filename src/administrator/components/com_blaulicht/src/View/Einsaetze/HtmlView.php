<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\View\Einsaetze;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * List-View für Einsätze im Administrator-Backend.
 */
class HtmlView extends BaseHtmlView
{
    /** @var array<object> Liste der Einsätze */
    public $items;

    /** @var \Joomla\CMS\Pagination\Pagination Paginierungsobjekt */
    public $pagination;

    /** @var \Joomla\Registry\Registry Model-State */
    public $state;

    /** @var \Joomla\CMS\Form\Form|null FilterForm — public, da searchtools.default direkt darauf zugreift */
    public $filterForm;

    /** @var array<string, mixed> Aktive Filter — public, da searchtools.default direkt darauf zugreift */
    public $activeFilters;

    /**
     * Bereitet Daten vor und rendert die View.
     *
     * @param string|null $tpl Template-Name
     */
    public function display($tpl = null): void
    {
        /** @var \Blaulicht\Component\Blaulicht\Administrator\Model\EinsaetzeModel $model */
        $model = $this->getModel();

        $this->items         = $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();

        $this->addToolbar();

        parent::display($tpl);
    }

    /**
     * Toolbar für die Listenansicht konfigurieren.
     */
    protected function addToolbar(): void
    {
        $user = $this->getCurrentUser();

        ToolbarHelper::title(Text::_('COM_BLAULICHT_EINSAETZE_TITLE'), 'fire');

        if ($user->authorise('core.create', 'com_blaulicht')) {
            ToolbarHelper::addNew('einsatz.add');
        }

        if ($user->authorise('core.edit.state', 'com_blaulicht')) {
            ToolbarHelper::publish('einsaetze.publish', 'JTOOLBAR_PUBLISH', true);
            ToolbarHelper::unpublish('einsaetze.unpublish', 'JTOOLBAR_UNPUBLISH', true);
        }

        if ($user->authorise('core.delete', 'com_blaulicht')) {
            ToolbarHelper::deleteList('', 'einsaetze.delete');
        }

        if ($user->authorise('core.admin', 'com_blaulicht')) {
            ToolbarHelper::preferences('com_blaulicht');
        }
    }
}
