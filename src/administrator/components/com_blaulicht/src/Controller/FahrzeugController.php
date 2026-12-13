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

use Joomla\CMS\MVC\Controller\FormController;

class FahrzeugController extends FormController
{
    protected $view_list = 'fahrzeuge';
    protected $view_item = 'fahrzeug';

    public function getRedirectToItemAppend($recordId = null, $urlVar = 'id'): string
    {
        return parent::getRedirectToItemAppend($recordId, $urlVar);
    }
}
