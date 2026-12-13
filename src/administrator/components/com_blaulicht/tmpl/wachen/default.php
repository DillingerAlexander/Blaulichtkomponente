<?php

/**
 * @package     Blaulicht.Component.Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Blaulicht\Component\Blaulicht\Administrator\View\Wachen\HtmlView $this */
?>
<div class="row">
    <div class="col-md-12">

<form action="<?php echo Route::_('index.php?option=com_blaulicht&view=wachen'); ?>"
      method="post" name="adminForm" id="adminForm">

    <div class="row">
        <div class="col-md-12">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th style="width:1%"><?php echo HTMLHelper::_('grid.checkall'); ?></th>
                        <th><?php echo Text::_('COM_BLAULICHT_WACHE_FIELD_NAME_LABEL'); ?></th>
                        <th><?php echo Text::_('COM_BLAULICHT_WACHE_FIELD_KURZNAME_LABEL'); ?></th>
                        <th><?php echo Text::_('COM_BLAULICHT_WACHE_FIELD_LAT_LABEL'); ?></th>
                        <th><?php echo Text::_('COM_BLAULICHT_WACHE_FIELD_LNG_LABEL'); ?></th>
                        <th style="width:100px"><?php echo Text::_('JSTATUS'); ?></th>
                        <th style="width:60px"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($this->items)) : ?>
                    <tr>
                        <td colspan="7"><?php echo Text::_('COM_BLAULICHT_NO_ENTRIES'); ?></td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($this->items as $i => $item) : ?>
                    <tr>
                        <td><?php echo HTMLHelper::_('grid.id', $i, $item->id); ?></td>
                        <td>
                            <a href="<?php echo Route::_('index.php?option=com_blaulicht&task=wache.edit&id=' . $item->id); ?>">
                                <?php echo $this->escape($item->name); ?>
                            </a>
                        </td>
                        <td><?php echo $this->escape((string) ($item->kurzname ?? '')); ?></td>
                        <td><?php echo $item->lat !== null ? number_format((float) $item->lat, 6) : '—'; ?></td>
                        <td><?php echo $item->lng !== null ? number_format((float) $item->lng, 6) : '—'; ?></td>
                        <td class="text-center"><?php echo HTMLHelper::_('jgrid.published', (int) $item->state, $i, 'wachen.', true, 'cb'); ?></td>
                        <td><?php echo $item->id; ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php echo $this->pagination->getListFooter(); ?>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="option" value="com_blaulicht">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

    </div><!-- /.col -->
</div><!-- /.row -->
