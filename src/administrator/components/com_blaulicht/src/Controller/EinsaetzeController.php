<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\AdminController;

/**
 * Listen-Controller für Einsätze (Batch, Publish, Delete etc.).
 */
class EinsaetzeController extends AdminController
{
    /**
     * Sprachkonstanten-Präfix für Systemmeldungen.
     *
     * @var string
     */
    protected $text_prefix = 'COM_BLAULICHT_EINSATZ';

    /**
     * Standard-Listenansicht.
     *
     * @var string
     */
    protected $view_list = 'einsaetze';

    /**
     * Standard-Einzelansicht.
     *
     * @var string
     */
    protected $view_item = 'einsatz';

    public function getModel($name = 'Einsatz', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
