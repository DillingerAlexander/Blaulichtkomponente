<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Site\View\Einsaetze;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    protected $items;
    protected $pagination;
    protected $years;
    protected $einsatzarten;
    protected $activeYear;
    protected $activeArtId;
    protected $params;

    public function display($tpl = null): void
    {
        /** @var \Blaulicht\Component\Blaulicht\Site\Model\EinsaetzeModel $model */
        $model = $this->getModel();

        $this->items        = $model->getItems();
        $this->pagination   = $model->getPagination();
        $this->years        = $model->getAvailableYears();
        $this->einsatzarten = $model->getEinsatzarten();
        $this->params       = \Joomla\CMS\Component\ComponentHelper::getParams('com_blaulicht');

        $app = \Joomla\CMS\Factory::getApplication();
        $this->activeYear  = $app->getInput()->getInt('year', 0);
        $this->activeArtId = $app->getInput()->getInt('einsatzart_id', 0);

        $this->document->setTitle(Text::_('COM_BLAULICHT_SITE_EINSAETZE_TITLE'));

        parent::display($tpl);
    }
}
