<?php

declare(strict_types=1);

defined('_JEXEC') or die;

use Blaulicht\Module\BlaulichtLast\Site\Helper\BlaulichtLastHelper;
use Joomla\CMS\Helper\ModuleHelper;

$helper = new BlaulichtLastHelper();
$items  = $helper->getItems($params);

require ModuleHelper::getLayoutPath('mod_blaulicht_last', $params->get('layout', 'default'));
