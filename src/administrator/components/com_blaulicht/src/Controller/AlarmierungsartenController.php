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

class AlarmierungsartenController extends AdminController
{
    protected $view_list = 'alarmierungsarten';
    protected $view_item = 'alarmierungsart';

    /** @var string */
    protected $text_prefix = 'COM_BLAULICHT_ALARMIERUNGSART';

    public function getModel($name = 'Alarmierungsart', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
