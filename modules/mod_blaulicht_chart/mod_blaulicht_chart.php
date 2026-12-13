<?php

/**
 * @package     Blaulicht.Module.BlaulichtChart
 * @subpackage  mod_blaulicht_chart
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

defined('_JEXEC') or die;

use Blaulicht\Module\BlaulichtChart\Site\Helper\BlaulichtChartHelper;
use Joomla\CMS\Helper\ModuleHelper;

$helper = new BlaulichtChartHelper();
$data   = $helper->getData($params);

require ModuleHelper::getLayoutPath('mod_blaulicht_chart', $params->get('layout', 'default'));
