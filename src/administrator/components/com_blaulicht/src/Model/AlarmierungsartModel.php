<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\AdminModel;

class AlarmierungsartModel extends AdminModel
{
    /** @var string */
    public $typeAlias = 'com_blaulicht.alarmierungsart';

    public function getTable($name = 'Alarmierungsart', $prefix = 'Administrator', $options = [])
    {
        return parent::getTable($name, $prefix, $options);
    }

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm(
            'com_blaulicht.alarmierungsart',
            'alarmierungsart',
            ['control' => 'jform', 'load_data' => $loadData]
        );

        if (empty($form)) {
            return false;
        }

        return $form;
    }

    protected function loadFormData()
    {
        $app  = \Joomla\CMS\Factory::getApplication();
        $data = $app->getUserState('com_blaulicht.edit.alarmierungsart.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }
}
