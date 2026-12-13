<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\View\Fahrzeug;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected $form;
    protected $item;

    public function display($tpl = null): void
    {
        $model = $this->getModel();

        $this->form = $model->getForm();
        $this->item = $model->getItem();

        $wa = $this->document->getWebAssetManager();
        $wa->useScript('keepalive')
           ->useScript('form.validate');

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        $isNew = empty($this->item->id);

        ToolbarHelper::title(
            $isNew ? Text::_('COM_BLAULICHT_FAHRZEUG_ADD_TITLE') : Text::_('COM_BLAULICHT_FAHRZEUG_EDIT_TITLE'),
            'car'
        );

        ToolbarHelper::apply('fahrzeug.apply');
        ToolbarHelper::save('fahrzeug.save');
        ToolbarHelper::save2new('fahrzeug.save2new');
        ToolbarHelper::cancel(
            'fahrzeug.cancel',
            $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE'
        );
    }
}
