<?php

declare(strict_types=1);

defined('_JEXEC') or die;

use Blaulicht\Module\BlaulichtStatistik\Site\Helper\BlaulichtStatistikHelper;
use Joomla\CMS\Helper\ModuleHelper;

$helper = new BlaulichtStatistikHelper();
$stats  = $helper->getStatistik($params);

require ModuleHelper::getLayoutPath('mod_blaulicht_statistik', $params->get('layout', 'default'));
