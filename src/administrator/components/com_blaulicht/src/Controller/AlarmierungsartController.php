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

class AlarmierungsartController extends FormController
{
    /** @var string */
    protected $text_prefix = 'COM_BLAULICHT_ALARMIERUNGSART';

    /** @var string */
    protected $view_list = 'alarmierungsarten';

    /** @var string */
    protected $view_item = 'alarmierungsart';

    protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id'): string
    {
        return '&view=alarmierungsart&layout=edit&' . $urlVar . '=' . (int) $recordId;
    }
}
