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

/** @var \Blaulicht\Component\Blaulicht\Administrator\View\Einsatzarten\HtmlView $this */
?>
<div class="row">
    <div class="col-md-12">

<form action="<?php echo Route::_('index.php?option=com_blaulicht&view=einsatzarten'); ?>"
      method="post" name="adminForm" id="adminForm">

    <div class="row">
        <div class="col-md-12">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th style="width:1%"><?php echo HTMLHelper::_('grid.checkall'); ?></th>
                        <th><?php echo Text::_('COM_BLAULICHT_EINSATZART_FIELD_NAME_LABEL'); ?></th>
                        <th style="width:80px"><?php echo Text::_('COM_BLAULICHT_EINSATZART_FIELD_FARBE_LABEL'); ?></th>
                        <th style="width:100px"><?php echo Text::_('JSTATUS'); ?></th>
                        <th style="width:60px"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($this->items)) : ?>
                    <tr>
                        <td colspan="5"><?php echo Text::_('COM_BLAULICHT_NO_ENTRIES'); ?></td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($this->items as $i => $item) : ?>
                    <tr>
                        <td><?php echo HTMLHelper::_('grid.id', $i, $item->id); ?></td>
                        <td>
                            <a href="<?php echo Route::_('index.php?option=com_blaulicht&task=einsatzart.edit&id=' . $item->id); ?>">
                                <?php echo $this->escape($item->name); ?>
                            </a>
                        </td>
                        <td>
                            <span style="display:inline-block;width:24px;height:24px;border-radius:4px;background:<?php echo $this->escape($item->farbe); ?>"></span>
                            <?php echo $this->escape($item->farbe); ?>
                        </td>
                        <td class="text-center"><?php echo HTMLHelper::_('jgrid.published', (int) $item->state, $i, 'einsatzarten.', true, 'cb'); ?></td>
                        <td><?php echo $item->id; ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="option" value="com_blaulicht">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

    </div><!-- /.col -->
</div><!-- /.row -->
