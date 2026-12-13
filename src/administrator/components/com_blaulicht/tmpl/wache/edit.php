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

/** @var \Blaulicht\Component\Blaulicht\Administrator\View\Wache\HtmlView $this */

HTMLHelper::_('bootstrap.tooltip');

$lat = (float) ($this->item->lat ?? 0);
$lng = (float) ($this->item->lng ?? 0);

if ($lat !== 0.0 && $lng !== 0.0) {
    $d = 0.008;
    $bbox = ($lng - $d) . ',' . ($lat - $d) . ',' . ($lng + $d) . ',' . ($lat + $d);
    $initialSrc = 'https://www.openstreetmap.org/export/embed.html'
        . '?bbox=' . $bbox . '&layer=mapnik&marker=' . $lat . ',' . $lng;
} else {
    $initialSrc = 'about:blank';
}
?>

<form action="<?php echo Route::_('index.php?option=com_blaulicht&id=' . (int) $this->item->id); ?>"
      method="post"
      name="adminForm"
      id="adminForm"
      class="form-validate">

    <div class="row">
        <div class="col-md-9">
            <div class="card mb-3">
                <div class="card-body">

                    <?php echo $this->form->renderFieldset('details'); ?>

                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <strong><?php echo Text::_('COM_BLAULICHT_MAP_PREVIEW'); ?></strong>
                </div>
                <div class="card-body">

                    <p class="text-muted small"><?php echo Text::_('COM_BLAULICHT_WACHE_MAP_HINT'); ?></p>

                    <div class="input-group mb-3">
                        <input type="text"
                               id="wache-address-search"
                               class="form-control"
                               placeholder="<?php echo Text::_('COM_BLAULICHT_WACHE_ADDRESS_PLACEHOLDER'); ?>"
                               value="<?php echo $this->escape((string) ($this->item->name ?? '')); ?>">
                        <button type="button" id="wache-geocode-btn" class="btn btn-primary">
                            <?php echo Text::_('COM_BLAULICHT_GEOCODE_BTN'); ?>
                        </button>
                    </div>
                    <span id="wache-geocode-status" class="text-muted small d-block mb-2"></span>

                    <div id="wache-map-wrap"
                         style="<?php echo ($lat === 0.0 && $lng === 0.0) ? 'display:none' : ''; ?>"
                         data-msg-geocoding="<?php echo htmlspecialchars(Text::_('COM_BLAULICHT_GEOCODING'), ENT_QUOTES, 'UTF-8'); ?>"
                         data-msg-not-found="<?php echo htmlspecialchars(Text::_('COM_BLAULICHT_GEOCODE_NOT_FOUND'), ENT_QUOTES, 'UTF-8'); ?>"
                         data-msg-error="<?php echo htmlspecialchars(Text::_('COM_BLAULICHT_GEOCODE_ERROR'), ENT_QUOTES, 'UTF-8'); ?>">
                        <iframe
                            id="wache-map-frame"
                            src="<?php echo htmlspecialchars($initialSrc); ?>"
                            style="width:100%;height:400px;border:1px solid #ccc;border-radius:4px"
                            loading="lazy"
                        ></iframe>
                    </div>
                    <?php if ($lat === 0.0 && $lng === 0.0) : ?>
                    <div id="wache-map-placeholder" class="alert alert-info">
                        <?php echo Text::_('COM_BLAULICHT_MAP_NO_COORDS'); ?>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="option" value="com_blaulicht">
    <?php echo HTMLHelper::_('form.token'); ?>

</form>
