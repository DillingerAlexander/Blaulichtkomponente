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

class KategorieController extends FormController
{
    /** @var string */
    protected $text_prefix = 'COM_BLAULICHT_KATEGORIE';

    /** @var string */
    protected $view_list = 'kategorien';

    /** @var string */
    protected $view_item = 'kategorie';

    protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id'): string
    {
        return '&view=kategorie&layout=edit&' . $urlVar . '=' . (int) $recordId;
    }
}
