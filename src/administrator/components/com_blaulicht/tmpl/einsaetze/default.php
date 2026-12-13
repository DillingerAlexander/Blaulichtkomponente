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

/** @var \Blaulicht\Component\Blaulicht\Administrator\View\Einsaetze\HtmlView $this */

HTMLHelper::_('bootstrap.tooltip');
?>

<div class="row">
    <div class="col-md-12">

<form action="<?php echo Route::_('index.php?option=com_blaulicht&view=einsaetze'); ?>"
      method="post"
      name="adminForm"
      id="adminForm">

    <div class="row">
        <div class="col-md-12">
            <div id="j-main-container" class="j-main-container">

                <?php if ($this->filterForm !== null) : ?>
                    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
                <?php endif; ?>

                <?php if (empty($this->items)) : ?>
                    <div class="alert alert-info">
                        <span class="icon-info-circle" aria-hidden="true"></span>
                        <?php echo Text::_('COM_BLAULICHT_NO_ENTRIES'); ?>
                    </div>
                <?php else : ?>
                    <table class="table itemList" id="einsatzList">
                        <caption class="visually-hidden">
                            <?php echo Text::_('COM_BLAULICHT_EINSAETZE_TITLE'); ?>
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col" class="w-1 text-center">
                                    <?php echo HTMLHelper::_('grid.checkall'); ?>
                                </th>
                                <th scope="col">
                                    <?php echo Text::_('COM_BLAULICHT_EINSATZ_FIELD_TITEL'); ?>
                                </th>
                                <th scope="col" class="w-15 d-none d-md-table-cell">
                                    <?php echo Text::_('COM_BLAULICHT_EINSATZ_FIELD_ART'); ?>
                                </th>
                                <th scope="col" class="w-15 d-none d-md-table-cell">
                                    <?php echo Text::_('COM_BLAULICHT_EINSATZ_FIELD_DATUM_ALARM'); ?>
                                </th>
                                <th scope="col" class="w-15 d-none d-md-table-cell">
                                    <?php echo Text::_('COM_BLAULICHT_EINSATZ_FIELD_EINSATZORT'); ?>
                                </th>
                                <th scope="col" class="w-5 text-center">
                                    <?php echo Text::_('JSTATUS'); ?>
                                </th>
                                <th scope="col" class="w-5 d-none d-md-table-cell">
                                    Nr.
                                </th>
                                <th scope="col" class="w-5 d-none d-md-table-cell text-center">
                                    <?php echo Text::_('COM_BLAULICHT_EINSATZ_FIELD_AUFRUFE'); ?>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($this->items as $i => $item) : ?>
                                <?php $editUrl = Route::_(
                                    'index.php?option=com_blaulicht&task=einsatz.edit&id=' . (int) $item->id
                                ); ?>
                                <tr class="row<?php echo $i % 2; ?>">
                                    <td class="text-center">
                                        <?php echo HTMLHelper::_(
                                            'grid.id',
                                            $i,
                                            (int) $item->id,
                                            false,
                                            'cid',
                                            'cb' . $i,
                                            htmlspecialchars($item->titel ?? '', ENT_QUOTES, 'UTF-8')
                                        ); ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo $editUrl; ?>">
                                            <?php echo htmlspecialchars($item->titel ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                    </td>
                                    <td class="d-none d-md-table-cell">
                                        <?php if (!empty($item->einsatzart_name)) : ?>
                                            <span class="badge"
                                                  style="--bl-badge-color: <?php echo htmlspecialchars($item->einsatzart_farbe ?? '#6c757d', ENT_QUOTES, 'UTF-8'); ?>; background-color: var(--bl-badge-color);">
                                                <?php echo htmlspecialchars($item->einsatzart_name, ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="d-none d-md-table-cell">
                                        <?php if (!empty($item->datum_alarm)) : ?>
                                            <?php echo HTMLHelper::_(
                                                'date',
                                                $item->datum_alarm,
                                                Text::_('DATE_FORMAT_LC5')
                                            ); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="d-none d-md-table-cell">
                                        <?php echo htmlspecialchars($item->einsatzort ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td class="text-center">
                                        <?php echo HTMLHelper::_(
                                            'jgrid.published',
                                            (int) $item->state,
                                            $i,
                                            'einsaetze.',
                                            true,
                                            'cb'
                                        ); ?>
                                    </td>
                                    <td class="d-none d-md-table-cell">
                                        <?php if ($item->state == 1) : ?>
                                            <?php echo (int) ($item->einsatz_nr ?? 0); ?>
                                        <?php else : ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="d-none d-md-table-cell text-center text-muted small">
                                        <?php echo (int) ($item->aufrufe ?? 0); ?>
                                    </td>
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

    </div><!-- /.col -->
</div><!-- /.row -->
