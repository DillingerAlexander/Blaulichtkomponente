<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Site\View\Einsatz;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    protected $item;
    protected $params;

    public function display($tpl = null): void
    {
        /** @var \Blaulicht\Component\Blaulicht\Site\Model\EinsatzModel $model */
        $model = $this->getModel();

        $this->item   = $model->getItem();
        $this->params = \Joomla\CMS\Component\ComponentHelper::getParams('com_blaulicht');

        if (!$this->item) {
            Factory::getApplication()->enqueueMessage(Text::_('COM_BLAULICHT_ERROR_NOT_FOUND'), 'error');
            Factory::getApplication()->redirect('index.php?option=com_blaulicht&view=einsaetze');
            return;
        }

        $this->document->setTitle($this->item->titel);

        $wa = $this->document->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile('com_blaulicht');
        $wa->useStyle('com_blaulicht.frontend')
           ->useScript('com_blaulicht.karte');

        parent::display($tpl);
    }
}
