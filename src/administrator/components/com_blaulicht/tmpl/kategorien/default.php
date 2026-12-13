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
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \Blaulicht\Component\Blaulicht\Administrator\View\Kategorien\HtmlView $this */
?>
<div class="row">
    <div class="col-md-12">

<form action="<?php echo Route::_('index.php?option=com_blaulicht&view=kategorien'); ?>"
      method="post" name="adminForm" id="adminForm">

    <div class="row">
        <div class="col-md-12">
            <div id="j-main-container" class="j-main-container">

                <?php if ($this->filterForm !== null) : ?>
                    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
                <?php endif; ?>

                <?php if (empty($this->items)) : ?>
                    <div class="alert alert-info">
                        <?php echo Text::_('COM_BLAULICHT_NO_ENTRIES'); ?>
                    </div>
                <?php else : ?>
                    <table class="table itemList" id="kategorieList">
                        <thead>
                            <tr>
                                <th class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></th>
                                <th><?php echo Text::_('COM_BLAULICHT_KATEGORIE_FIELD_NAME_LABEL'); ?></th>
                                <th class="w-20"><?php echo Text::_('COM_BLAULICHT_EINSATZ_FIELD_ART'); ?></th>
                                <th class="w-10 text-center"><?php echo Text::_('JSTATUS'); ?></th>
                                <th class="w-5"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($this->items as $i => $item) : ?>
                            <tr>
                                <td class="text-center">
                                    <?php echo HTMLHelper::_(
                                        'grid.id', $i, (int) $item->id, false, 'cid', 'cb' . $i,
                                        htmlspecialchars($item->name, ENT_QUOTES, 'UTF-8')
                                    ); ?>
                                </td>
                                <td>
                                    <a href="<?php echo Route::_('index.php?option=com_blaulicht&task=kategorie.edit&id=' . (int) $item->id); ?>">
                                        <?php echo $this->escape($item->name); ?>
                                    </a>
                                </td>
                                <td>
                                    <?php if (!empty($item->einsatzart_name)) : ?>
                                        <span class="badge bg-secondary">
                                            <?php echo $this->escape($item->einsatzart_name); ?>
                                        </span>
                                    <?php else : ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php echo HTMLHelper::_(
                                        'jgrid.published',
                                        (int) $item->state,
                                        $i,
                                        'kategorien.',
                                        true,
                                        'cb'
                                    ); ?>
                                </td>
                                <td><?php echo (int) $item->id; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <?php echo $this->pagination->getListFooter(); ?>
                <?php endif; ?>

                <input type="hidden" name="task" value="">
                <input type="hidden" name="boxchecked" value="0">
                <?php echo HTMLHelper::_('form.token'); ?>
            </div>
        </div>
    </div>
</form>

    </div>
</div>
