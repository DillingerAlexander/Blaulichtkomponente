<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\View\Einsatz;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Edit-View für einen einzelnen Einsatz im Administrator-Backend.
 */
class HtmlView extends BaseHtmlView
{
    protected $form;
    protected $item;
    protected $fahrzeuge;
    protected $wachen;
    protected $kategorien;
    protected $params;
    protected $bilder;

    /** Number of entries remaining in the FF-Agent import queue (incl. current). */
    public int $ffagentRemaining = 0;

    public function display($tpl = null): void
    {
        /** @var \Blaulicht\Component\Blaulicht\Administrator\Model\EinsatzModel $model */
        $model = $this->getModel();

        // getForm() ruft intern loadFormData() auf, das bereits FF-Agent-Daten injiziert.
        $this->form = $model->getForm();
        $this->item = $model->getItem();

        // ── FF-Agent: Banner + Fahrzeug-Vorauswahl ────────────────────────────
        $ffQueue = Factory::getApplication()->getSession()->get('blaulicht.ffagent.queue', []);

        if (!empty($ffQueue) && empty($this->item->id)) {
            $matchedIds = [];

            foreach ($ffQueue[0]['vehicles'] ?? [] as $v) {
                if ($v['matched'] && $v['fahrzeug_id'] !== null) {
                    $matchedIds[] = (int) $v['fahrzeug_id'];
                }
            }

            $this->item->fahrzeug_ids = $matchedIds;
            $this->ffagentRemaining   = count($ffQueue);
        }
        // ─────────────────────────────────────────────────────────────────────
        $this->fahrzeuge  = $model->getAlleFahrzeuge();
        $this->wachen     = $model->getAlleWachen();
        $this->kategorien = $model->getAlleKategorien();
        $this->params     = \Joomla\CMS\Component\ComponentHelper::getParams('com_blaulicht');
        $this->bilder     = $model->getBilder((int) ($this->item->id ?? 0));

        $wa = $this->document->getWebAssetManager();
        $wa->useScript('keepalive')
           ->useScript('form.validate');

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        $isNew = empty($this->item->id);

        $title = $isNew
            ? Text::_('COM_BLAULICHT_EINSATZ_ADD_TITLE')
            : Text::_('COM_BLAULICHT_EINSATZ_EDIT_TITLE');

        ToolbarHelper::title($title, 'fire');

        ToolbarHelper::apply('einsatz.apply');
        ToolbarHelper::save('einsatz.save');
        ToolbarHelper::save2new('einsatz.save2new');
        ToolbarHelper::cancel(
            'einsatz.cancel',
            $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE'
        );
    }
}
