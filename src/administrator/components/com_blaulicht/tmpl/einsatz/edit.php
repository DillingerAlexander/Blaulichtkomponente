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

/** @var \Blaulicht\Component\Blaulicht\Administrator\View\Einsatz\HtmlView $this */

HTMLHelper::_('bootstrap.tooltip');

// ── FF-Agent import banner ────────────────────────────────────────────────────
if ($this->ffagentRemaining > 0) : ?>
<div class="alert alert-info d-flex justify-content-between align-items-center mb-3">
    <div>
        <span class="icon-file-import me-2" aria-hidden="true"></span>
        <strong><?php echo Text::_('COM_BLAULICHT_FFAGENT_BANNER_TITLE'); ?></strong>
        <?php echo Text::sprintf('COM_BLAULICHT_FFAGENT_BANNER_INFO', $this->ffagentRemaining); ?>
    </div>
    <a href="<?php echo Route::_('index.php?option=com_blaulicht&task=ffagent.reset'); ?>"
       class="btn btn-sm btn-outline-secondary ms-3">
        <span class="icon-times me-1" aria-hidden="true"></span>
        <?php echo Text::_('COM_BLAULICHT_FFAGENT_RESET_BTN'); ?>
    </a>
</div>
<?php endif;
// ─────────────────────────────────────────────────────────────────────────────

$lat          = (float) ($this->item->lat ?? 0);
$lng          = (float) ($this->item->lng ?? 0);
$mapProvider  = $this->params->get('map_provider', 'osm');
$googleApiKey = $this->params->get('googlemaps_api_key', '');

$selectedFahrzeuge = $this->item->fahrzeug_ids ?? [];
$selectedWachen    = $this->item->wachen_ids ?? [];
?>

<form action="<?php echo Route::_('index.php?option=com_blaulicht&id=' . (int) $this->item->id); ?>"
      method="post"
      name="adminForm"
      id="adminForm"
      class="form-validate">

    <div class="row">
        <?php /* Hauptbereich */ ?>
        <div class="col-md-9">
            <div class="card mb-3">
                <div class="card-body">

                    <?php echo HTMLHelper::_(
                        'uitab.startTabSet',
                        'einsatzTabs',
                        ['active' => 'details', 'recall' => true]
                    ); ?>

                    <?php /* Tab: Details */ ?>
                    <?php echo HTMLHelper::_('uitab.addTab', 'einsatzTabs', 'details', Text::_('COM_BLAULICHT_EINSATZ_TAB_DETAILS')); ?>
                    <div class="row">
                        <div class="col-12">
                            <?php echo $this->form->renderFieldset('details'); ?>
                        </div>
                    </div>

                    <?php /* Karte + Geocoding */ ?>
                    <div id="blaulicht-map-container" class="mt-3">
                        <div class="d-flex align-items-center mb-2 gap-2">
                            <strong><?php echo Text::_('COM_BLAULICHT_MAP_PREVIEW'); ?></strong>
                            <button type="button"
                                    id="blaulicht-geocode-btn"
                                    class="btn btn-sm btn-outline-secondary">
                                <?php echo Text::_('COM_BLAULICHT_GEOCODE_BTN'); ?>
                            </button>
                            <span id="blaulicht-geocode-status" class="text-muted small"></span>
                        </div>
                        <div id="blaulicht-map-frame-wrap" style="<?php echo ($lat === 0.0 && $lng === 0.0) ? 'display:none' : ''; ?>">
                            <?php
                            if ($lat !== 0.0 && $lng !== 0.0) {
                                if ($mapProvider === 'google' && $googleApiKey !== '') {
                                    $initialMapSrc = 'https://www.google.com/maps/embed/v1/place'
                                        . '?key=' . urlencode($googleApiKey)
                                        . '&q=' . $lat . ',' . $lng
                                        . '&zoom=15';
                                } else {
                                    $d = 0.008;
                                    $bbox = ($lng - $d) . ',' . ($lat - $d) . ',' . ($lng + $d) . ',' . ($lat + $d);
                                    $initialMapSrc = 'https://www.openstreetmap.org/export/embed.html'
                                        . '?bbox=' . $bbox
                                        . '&layer=mapnik'
                                        . '&marker=' . $lat . ',' . $lng;
                                }
                            } else {
                                $initialMapSrc = 'about:blank';
                            }
                            ?>
                            <iframe
                                id="blaulicht-map-frame"
                                src="<?php echo htmlspecialchars($initialMapSrc); ?>"
                                style="width:100%;height:350px;border:1px solid #ccc;border-radius:4px"
                                loading="lazy"
                            ></iframe>
                        </div>
                    </div>
                    <?php echo HTMLHelper::_('uitab.endTab'); ?>

                    <?php /* Tab: Karte */ ?>
                    <?php echo HTMLHelper::_('uitab.addTab', 'einsatzTabs', 'karte', Text::_('COM_BLAULICHT_EINSATZ_TAB_KARTE')); ?>
                    <div class="row">
                        <div class="col-12">
                            <p class="text-muted small mb-2"><?php echo Text::_('COM_BLAULICHT_MAP_HINT'); ?></p>
                            <div id="blaulicht-map-frame-wrap-tab" style="<?php echo ($lat === 0.0 && $lng === 0.0) ? 'display:none' : ''; ?>">
                                <?php
                                if ($lat !== 0.0 && $lng !== 0.0) {
                                    if ($mapProvider === 'google' && $googleApiKey !== '') {
                                        $tabMapSrc = 'https://www.google.com/maps/embed/v1/place'
                                            . '?key=' . urlencode($googleApiKey)
                                            . '&q=' . $lat . ',' . $lng
                                            . '&zoom=15';
                                    } else {
                                        $d2 = 0.008;
                                        $bbox2 = ($lng - $d2) . ',' . ($lat - $d2) . ',' . ($lng + $d2) . ',' . ($lat + $d2);
                                        $tabMapSrc = 'https://www.openstreetmap.org/export/embed.html'
                                            . '?bbox=' . $bbox2
                                            . '&layer=mapnik'
                                            . '&marker=' . $lat . ',' . $lng;
                                    }
                                } else {
                                    $tabMapSrc = 'about:blank';
                                }
                                ?>
                                <iframe
                                    id="blaulicht-map-tab-frame"
                                    src="<?php echo htmlspecialchars($tabMapSrc); ?>"
                                    style="width:100%;height:500px;border:1px solid #ccc;border-radius:4px"
                                    loading="lazy"
                                ></iframe>
                            </div>
                            <div id="blaulicht-map-placeholder" style="<?php echo ($lat !== 0.0 || $lng !== 0.0) ? 'display:none' : ''; ?>" class="alert alert-info">
                                <?php echo Text::_('COM_BLAULICHT_MAP_NO_COORDS'); ?>
                            </div>
                        </div>
                    </div>
                    <?php echo HTMLHelper::_('uitab.endTab'); ?>

                    <?php /* Tab: Bericht */ ?>
                    <?php echo HTMLHelper::_('uitab.addTab', 'einsatzTabs', 'beschreibung', Text::_('COM_BLAULICHT_EINSATZ_TAB_BESCHREIBUNG')); ?>
                    <div class="row">
                        <div class="col-12">
                            <?php echo $this->form->renderFieldset('beschreibung'); ?>
                        </div>
                    </div>
                    <?php echo HTMLHelper::_('uitab.endTab'); ?>

                    <?php /* Tab: Fahrzeuge */ ?>
                    <?php echo HTMLHelper::_('uitab.addTab', 'einsatzTabs', 'fahrzeuge', Text::_('COM_BLAULICHT_EINSATZ_TAB_FAHRZEUGE')); ?>
                    <div class="row">
                        <div class="col-12">
                            <?php if (empty($this->fahrzeuge)) : ?>
                                <p class="text-muted"><?php echo Text::_('COM_BLAULICHT_EINSATZ_NO_FAHRZEUGE'); ?></p>
                            <?php else : ?>
                                <div class="row row-cols-1 row-cols-md-3 g-2 mt-1">
                                <?php foreach ($this->fahrzeuge as $fz) : ?>
                                    <div class="col">
                                        <div class="form-check">
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                name="jform[fahrzeug_ids][]"
                                                value="<?php echo (int) $fz->id; ?>"
                                                id="fz_<?php echo (int) $fz->id; ?>"
                                                <?php echo in_array((int) $fz->id, $selectedFahrzeuge, true) ? 'checked' : ''; ?>
                                            >
                                            <label class="form-check-label" for="fz_<?php echo (int) $fz->id; ?>">
                                                <strong><?php echo $this->escape($fz->name); ?></strong>
                                                <?php if (!empty($fz->funkrufname)) : ?>
                                                    <small class="text-muted">(<?php echo $this->escape($fz->funkrufname); ?>)</small>
                                                <?php endif; ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php echo HTMLHelper::_('uitab.endTab'); ?>

                    <?php /* Tab: Wachen */ ?>
                    <?php echo HTMLHelper::_('uitab.addTab', 'einsatzTabs', 'wachen', Text::_('COM_BLAULICHT_EINSATZ_TAB_WACHEN')); ?>
                    <div class="row">
                        <div class="col-12">
                            <?php if (empty($this->wachen)) : ?>
                                <p class="text-muted"><?php echo Text::_('COM_BLAULICHT_EINSATZ_NO_WACHEN'); ?></p>
                            <?php else : ?>

                            <?php
                            // Wachen-Daten als JSON für JS
                            $wachenJson = [];
                            foreach ($this->wachen as $w) {
                                $wachenJson[] = [
                                    'id'       => (int) $w->id,
                                    'name'     => $w->name,
                                    'kurzname' => $w->kurzname ?? '',
                                ];
                            }
                            ?>

                            <!-- Hidden checkboxes (werden per JS gesetzt, Formular-Submit bleibt kompatibel) -->
                            <div id="wachen-hidden-inputs">
                            <?php foreach ($this->wachen as $wache) : ?>
                                <input type="checkbox"
                                       name="jform[wachen_ids][]"
                                       value="<?php echo (int) $wache->id; ?>"
                                       id="wache_<?php echo (int) $wache->id; ?>"
                                       class="blaulicht-wache-cb"
                                       style="display:none"
                                       <?php echo in_array((int) $wache->id, $selectedWachen, true) ? 'checked' : ''; ?>>
                            <?php endforeach; ?>
                            </div>

                            <!-- Chips der ausgewählten Wachen -->
                            <div id="wachen-chips" class="d-flex flex-wrap gap-2 mb-3 mt-2"></div>

                            <!-- Suchfeld -->
                            <div class="position-relative mb-2" style="max-width:420px">
                                <input type="text"
                                       id="wachen-search"
                                       class="form-control"
                                       placeholder="<?php echo $this->escape(Text::_('COM_BLAULICHT_WACHEN_SEARCH_PLACEHOLDER')); ?>"
                                       autocomplete="off">
                                <ul id="wachen-dropdown"
                                    class="list-group position-absolute w-100 shadow-sm"
                                    style="z-index:1050;max-height:260px;overflow-y:auto;display:none;top:100%;left:0"></ul>
                            </div>

                            <script>
                            (function () {
                                'use strict';

                                var ALL = <?php echo json_encode(array_values($wachenJson), JSON_UNESCAPED_UNICODE); ?>;

                                var chips      = document.getElementById('wachen-chips');
                                var searchEl   = document.getElementById('wachen-search');
                                var dropdown   = document.getElementById('wachen-dropdown');

                                function getCb(id) {
                                    return document.getElementById('wache_' + id);
                                }

                                function selectedIds() {
                                    return Array.prototype.filter.call(
                                        document.querySelectorAll('.blaulicht-wache-cb'),
                                        function (cb) { return cb.checked; }
                                    ).map(function (cb) { return parseInt(cb.value, 10); });
                                }

                                function renderChips() {
                                    chips.innerHTML = '';
                                    selectedIds().forEach(function (id) {
                                        var w = ALL.find(function (x) { return x.id === id; });
                                        if (!w) return;
                                        var chip = document.createElement('span');
                                        chip.className = 'badge text-bg-primary d-inline-flex align-items-center gap-1 px-2 py-1';
                                        chip.style.fontSize = '.85rem';
                                        chip.innerHTML = '<span>' + escHtml(w.name) + '</span>'
                                            + '<button type="button" class="btn-close btn-close-white ms-1" style="font-size:.6rem" aria-label="Entfernen"></button>';
                                        chip.querySelector('button').addEventListener('click', function () {
                                            var cb = getCb(id);
                                            if (cb) cb.checked = false;
                                            renderChips();
                                        });
                                        chips.appendChild(chip);
                                    });
                                }

                                function escHtml(s) {
                                    return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
                                }

                                function showDropdown(query) {
                                    var q = query.toLowerCase();
                                    var sel = selectedIds();
                                    var matches = ALL.filter(function (w) {
                                        return (w.name.toLowerCase().includes(q) || w.kurzname.toLowerCase().includes(q));
                                    }).slice(0, 12);

                                    dropdown.innerHTML = '';
                                    if (!matches.length) { dropdown.style.display = 'none'; return; }

                                    matches.forEach(function (w) {
                                        var li = document.createElement('li');
                                        var isSelected = sel.includes(w.id);
                                        li.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center'
                                            + (isSelected ? ' active' : '');
                                        li.style.cursor = 'pointer';
                                        li.innerHTML = '<span>' + escHtml(w.name) + (w.kurzname ? ' <small class="opacity-75">(' + escHtml(w.kurzname) + ')</small>' : '') + '</span>'
                                            + (isSelected ? '<span class="badge bg-white text-primary">✓</span>' : '');
                                        li.addEventListener('mousedown', function (e) {
                                            e.preventDefault(); // verhindert blur vor click
                                            var cb = getCb(w.id);
                                            if (cb) cb.checked = !isSelected;
                                            searchEl.value = '';
                                            dropdown.style.display = 'none';
                                            renderChips();
                                        });
                                        dropdown.appendChild(li);
                                    });
                                    dropdown.style.display = '';
                                }

                                searchEl.addEventListener('input', function () {
                                    if (searchEl.value.trim().length > 0) {
                                        showDropdown(searchEl.value.trim());
                                    } else {
                                        dropdown.style.display = 'none';
                                    }
                                });

                                searchEl.addEventListener('blur', function () {
                                    setTimeout(function () { dropdown.style.display = 'none'; }, 150);
                                });

                                searchEl.addEventListener('focus', function () {
                                    if (searchEl.value.trim().length > 0) showDropdown(searchEl.value.trim());
                                });

                                // Initial chips rendern (vorausgewählte Wachen)
                                renderChips();
                            }());
                            </script>

                            <?php endif; ?>
                        </div>
                    </div>
                    <?php echo HTMLHelper::_('uitab.endTab'); ?>

                    <?php /* Tab: Bilder */ ?>
                    <?php echo HTMLHelper::_('uitab.addTab', 'einsatzTabs', 'bilder', Text::_('COM_BLAULICHT_EINSATZ_TAB_BILDER')); ?>
                    <div class="row">
                        <div class="col-12">
                        <?php if (empty($this->item->id)) : ?>
                            <div class="alert alert-info">
                                <?php echo Text::_('COM_BLAULICHT_EINSATZ_BILDER_SAVE_FIRST'); ?>
                            </div>
                        <?php else : ?>
                            <?php /* Upload-Formular */ ?>
                            <div class="mb-3 p-3 border rounded bg-light">
                                <h5 class="mb-3"><?php echo Text::_('COM_BLAULICHT_EINSATZ_BILDER_UPLOAD'); ?></h5>
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-5">
                                        <label class="form-label small"><?php echo Text::_('COM_BLAULICHT_EINSATZ_BILDER_FILE'); ?></label>
                                        <input type="file" id="blaulicht-bild-file" class="form-control form-control-sm"
                                               accept="image/jpeg,image/png,image/webp,image/gif" multiple>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label small"><?php echo Text::_('COM_BLAULICHT_EINSATZ_BILDER_BESCHREIBUNG'); ?></label>
                                        <input type="text" id="blaulicht-bild-beschreibung" class="form-control form-control-sm"
                                               maxlength="255" placeholder="<?php echo Text::_('COM_BLAULICHT_EINSATZ_BILDER_BESCHREIBUNG_HINT'); ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" id="blaulicht-bild-upload-btn" class="btn btn-primary btn-sm w-100">
                                            <?php echo Text::_('COM_BLAULICHT_EINSATZ_BILDER_BTN_UPLOAD'); ?>
                                        </button>
                                    </div>
                                </div>
                                <div id="blaulicht-upload-status" class="mt-2 small"></div>
                            </div>

                            <?php /* Bild-Galerie */ ?>
                            <div id="blaulicht-bilder-grid" class="row g-3">
                            <?php foreach ($this->bilder as $bild) : ?>
                            <?php
                                $bildBase = \Joomla\CMS\Uri\Uri::root()
                                    . 'images/com_blaulicht/einsatz_' . (int) $this->item->id . '/';
                                $thumbUrl = $bildBase . 'thumbs/' . htmlspecialchars($bild->dateiname);
                                $fullUrl  = $bildBase . htmlspecialchars($bild->dateiname);
                            ?>
                            <div class="col-6 col-md-3" id="bild-card-<?php echo (int) $bild->id; ?>">
                                <div style="position:relative;border-radius:6px;overflow:hidden;background:#222;aspect-ratio:4/3">
                                    <img src="<?php echo $thumbUrl; ?>"
                                         onerror="this.src='<?php echo $fullUrl; ?>'"
                                         style="width:100%;height:100%;object-fit:cover;opacity:.9;display:block"
                                         alt="<?php echo htmlspecialchars($bild->beschreibung ?: ''); ?>">
                                    <?php if (!empty($bild->beschreibung)) : ?>
                                    <div style="position:absolute;bottom:0;left:0;right:0;background:linear-gradient(transparent,rgba(0,0,0,.7));color:#fff;font-size:.75rem;padding:18px 8px 6px;line-height:1.2">
                                        <?php echo htmlspecialchars($bild->beschreibung); ?>
                                    </div>
                                    <?php endif; ?>
                                    <button type="button"
                                            class="btn btn-danger btn-sm blaulicht-bild-delete"
                                            data-bild-id="<?php echo (int) $bild->id; ?>"
                                            style="position:absolute;top:6px;right:6px;padding:2px 8px;font-size:.75rem;opacity:.85">
                                        &times;
                                    </button>
                                </div>
                                <input type="hidden"
                                       name="jform[bilder_ordering][<?php echo (int) $bild->id; ?>]"
                                       value="<?php echo (int) $bild->ordering; ?>">
                            </div>
                            <?php endforeach; ?>
                            </div>

                            <?php if (empty($this->bilder)) : ?>
                            <div id="blaulicht-bilder-empty" class="text-muted mt-3">
                                <?php echo Text::_('COM_BLAULICHT_EINSATZ_BILDER_EMPTY'); ?>
                            </div>
                            <?php else : ?>
                            <div id="blaulicht-bilder-empty" class="text-muted mt-3" style="display:none">
                                <?php echo Text::_('COM_BLAULICHT_EINSATZ_BILDER_EMPTY'); ?>
                            </div>
                            <?php endif; ?>

                        <?php endif; ?>
                        </div>
                    </div>
                    <?php echo HTMLHelper::_('uitab.endTab'); ?>

                    <?php echo HTMLHelper::_('uitab.endTabSet'); ?>

                </div>
            </div>
        </div>

        <?php /* Sidebar rechts */ ?>
        <div class="col-md-3">
            <div class="card mb-3">
                <div class="card-header">
                    <h4 class="card-title">
                        <?php echo Text::_('JGLOBAL_FIELDSET_PUBLISHING'); ?>
                    </h4>
                </div>
                <div class="card-body">
                    <?php echo $this->form->renderFieldset('publishing'); ?>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="option" value="com_blaulicht">
    <?php echo HTMLHelper::_('form.token'); ?>

</form>

<script>
(function () {
    'use strict';

    var mapProvider  = <?php echo json_encode($mapProvider); ?>;
    var googleApiKey = <?php echo json_encode($googleApiKey); ?>;

    function buildMapUrl(lat, lng) {
        if (mapProvider === 'google' && googleApiKey) {
            return 'https://www.google.com/maps/embed/v1/place'
                + '?key=' + encodeURIComponent(googleApiKey)
                + '&q=' + lat + ',' + lng
                + '&zoom=15';
        }
        var d  = 0.008;
        var bb = (lng - d) + ',' + (lat - d) + ',' + (lng + d) + ',' + (lat + d);
        return 'https://www.openstreetmap.org/export/embed.html'
            + '?bbox=' + bb
            + '&layer=mapnik'
            + '&marker=' + lat + ',' + lng;
    }

    function updateMap(lat, lng) {
        var url = buildMapUrl(lat, lng);

        /* Kleines Vorschau-Iframe im Details-Tab */
        var wrap  = document.getElementById('blaulicht-map-frame-wrap');
        var frame = document.getElementById('blaulicht-map-frame');
        if (wrap && frame) { frame.src = url; wrap.style.display = ''; }

        /* Großes Iframe im Karte-Tab */
        var tabWrap  = document.getElementById('blaulicht-map-frame-wrap-tab');
        var tabFrame = document.getElementById('blaulicht-map-tab-frame');
        var placeholder = document.getElementById('blaulicht-map-placeholder');
        if (tabWrap && tabFrame) { tabFrame.src = url; tabWrap.style.display = ''; }
        if (placeholder) { placeholder.style.display = 'none'; }
    }

    function geocode(address) {
        var status = document.getElementById('blaulicht-geocode-status');
        if (status) status.textContent = <?php echo json_encode(Text::_('COM_BLAULICHT_GEOCODING')); ?>;

        fetch('https://nominatim.openstreetmap.org/search?q='
            + encodeURIComponent(address)
            + '&format=json&limit=1&addressdetails=0',
            {headers: {'Accept-Language': 'de'}}
        )
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data || !data.length) {
                if (status) status.textContent = <?php echo json_encode(Text::_('COM_BLAULICHT_GEOCODE_NOT_FOUND')); ?>;
                return;
            }
            var lat = parseFloat(data[0].lat);
            var lng = parseFloat(data[0].lon);

            var latField = document.getElementById('jform_lat');
            var lngField = document.getElementById('jform_lng');
            if (latField) latField.value = lat.toFixed(7);
            if (lngField) lngField.value = lng.toFixed(7);

            if (status) status.textContent = '';
            updateMap(lat, lng);
        })
        .catch(function () {
            if (status) status.textContent = <?php echo json_encode(Text::_('COM_BLAULICHT_GEOCODE_ERROR')); ?>;
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var ortField = document.getElementById('jform_einsatzort');
        var latField = document.getElementById('jform_lat');
        var lngField = document.getElementById('jform_lng');

        /* Karte sofort anzeigen wenn Koordinaten vorhanden */
        if (latField && lngField && latField.value && lngField.value) {
            var lat0 = parseFloat(latField.value);
            var lng0 = parseFloat(lngField.value);
            if (lat0 !== 0 && lng0 !== 0) {
                updateMap(lat0, lng0);
            }
        }

        /* Geocoding beim Verlassen des Einsatzort-Feldes */
        if (ortField) {
            ortField.addEventListener('blur', function () {
                if (ortField.value.trim()) {
                    geocode(ortField.value.trim());
                }
            });
        }

        /* Schaltfläche als Fallback */
        var btn = document.getElementById('blaulicht-geocode-btn');
        if (btn) {
            btn.addEventListener('click', function () {
                if (ortField && ortField.value.trim()) {
                    geocode(ortField.value.trim());
                }
            });
        }
    });
}());
</script>

<script>
(function () {
    'use strict';

    // Mapping: kategorie-ID (int) => einsatzart-ID (int), 0 = keiner Einsatzart zugewiesen
    var kategorienMap = (function (raw) {
        var m = {};
        Object.keys(raw).forEach(function (k) { m[parseInt(k, 10)] = parseInt(raw[k], 10) || 0; });
        return m;
    }(<?php
        $katMap = [];
        foreach ((array) $this->kategorien as $k) {
            $katMap[(int) $k->id] = (int) ($k->einsatzart_id ?? 0);
        }
        echo json_encode($katMap);
    ?>));

    var artSelect = document.getElementById('jform_einsatzart_id');
    var katSelect = document.getElementById('jform_kategorie_id');

    if (!artSelect || !katSelect) { return; }

    function filterKategorien() {
        var artId      = parseInt(artSelect.value, 10) || 0;
        var currentVal = parseInt(katSelect.value, 10) || 0;

        Array.prototype.forEach.call(katSelect.options, function (opt) {
            var oid = parseInt(opt.value, 10);
            if (oid === 0) { return; } // Header-Option immer behalten
            var katArt  = kategorienMap[oid] || 0;
            var belongs = (artId === 0 || katArt === artId);
            opt.style.display = belongs ? '' : 'none';
            opt.disabled      = !belongs;
        });

        // Gewähltes Stichwort zurücksetzen wenn es explizit einer anderen Art gehört
        if (currentVal !== 0 && artId !== 0) {
            var curKat = kategorienMap[currentVal] || 0;
            if (curKat !== 0 && curKat !== artId) {
                katSelect.value = '0';
            }
        }
    }

    artSelect.addEventListener('change', filterKategorien);
    filterKategorien(); // beim Laden sofort filtern
}());
</script>

<?php if (!empty($this->item->id)) : ?>
<script>
(function () {
    'use strict';

    var einsatzId  = <?php echo (int) $this->item->id; ?>;
    var token      = '<?php echo \Joomla\CMS\Session\Session::getFormToken(); ?>';
    var uploadUrl  = 'index.php?option=com_blaulicht&task=einsatz.uploadBild&format=json';
    var deleteUrl  = 'index.php?option=com_blaulicht&task=einsatz.deleteBild&format=json';

    var grid       = document.getElementById('blaulicht-bilder-grid');
    var emptyNote  = document.getElementById('blaulicht-bilder-empty');
    var statusEl   = document.getElementById('blaulicht-upload-status');
    var fileInput  = document.getElementById('blaulicht-bild-file');
    var beschInput = document.getElementById('blaulicht-bild-beschreibung');
    var uploadBtn  = document.getElementById('blaulicht-bild-upload-btn');

    function setStatus(msg, isError) {
        if (!statusEl) { return; }
        statusEl.textContent = msg;
        statusEl.className = 'mt-2 small ' + (isError ? 'text-danger' : 'text-success');
    }

    function buildCard(bild) {
        var col = document.createElement('div');
        col.className = 'col-6 col-md-3';
        col.id = 'bild-card-' + bild.id;
        var desc = bild.beschreibung
            ? '<div style="position:absolute;bottom:0;left:0;right:0;background:linear-gradient(transparent,rgba(0,0,0,.7));color:#fff;font-size:.75rem;padding:18px 8px 6px;line-height:1.2">' + bild.beschreibung + '</div>'
            : '';
        var thumbSrc = bild.thumb_url || bild.url;
        col.innerHTML = '<div style="position:relative;border-radius:6px;overflow:hidden;background:#222;aspect-ratio:4/3">'
            + '<img src="' + thumbSrc + '" onerror="this.src=\'' + bild.url + '\'" style="width:100%;height:100%;object-fit:cover;opacity:.9;display:block" alt="">'
            + desc
            + '<button type="button" class="btn btn-danger btn-sm blaulicht-bild-delete" data-bild-id="' + bild.id + '" style="position:absolute;top:6px;right:6px;padding:2px 8px;font-size:.75rem;opacity:.85">&times;</button>'
            + '</div>'
            + '<input type="hidden" name="jform[bilder_ordering][' + bild.id + ']" value="' + bild.ordering + '">';
        return col;
    }

    function updateEmptyNote() {
        if (!grid || !emptyNote) { return; }
        emptyNote.style.display = grid.children.length === 0 ? '' : 'none';
    }

    function uploadFile(file) {
        var fd = new FormData();
        fd.append(token, '1');
        fd.append('einsatz_id', einsatzId);
        fd.append('beschreibung', beschInput ? beschInput.value : '');
        fd.append('bild', file);

        return fetch(uploadUrl, {method: 'POST', body: fd})
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success) {
                    throw new Error(data.error || 'Upload fehlgeschlagen');
                }
                if (grid) {
                    grid.appendChild(buildCard(data.bild));
                    bindDeleteButtons();
                    updateEmptyNote();
                }
            });
    }

    function bindDeleteButtons() {
        var btns = document.querySelectorAll('.blaulicht-bild-delete');
        btns.forEach(function (btn) {
            btn.onclick = function () {
                var bildId = parseInt(btn.getAttribute('data-bild-id'), 10);
                if (!confirm(<?php echo json_encode(Text::_('COM_BLAULICHT_EINSATZ_BILDER_CONFIRM_DELETE')); ?>)) {
                    return;
                }
                var params = new URLSearchParams();
                params.append(token, '1');
                params.append('bild_id', bildId);
                params.append('einsatz_id', einsatzId);

                fetch(deleteUrl, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: params.toString()
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.success) {
                        var card = document.getElementById('bild-card-' + bildId);
                        if (card) { card.remove(); }
                        updateEmptyNote();
                    } else {
                        alert(data.error || 'Fehler beim Löschen');
                    }
                })
                .catch(function () {
                    alert('Netzwerkfehler beim Löschen');
                });
            };
        });
    }

    if (uploadBtn) {
        uploadBtn.addEventListener('click', function () {
            var files = fileInput ? fileInput.files : null;
            if (!files || files.length === 0) {
                setStatus(<?php echo json_encode(Text::_('COM_BLAULICHT_EINSATZ_BILDER_SELECT_FILE')); ?>, true);
                return;
            }

            uploadBtn.disabled = true;
            setStatus(<?php echo json_encode(Text::_('COM_BLAULICHT_EINSATZ_BILDER_UPLOADING')); ?>, false);

            var promises = Array.prototype.map.call(files, uploadFile);
            Promise.all(promises)
                .then(function () {
                    setStatus(<?php echo json_encode(Text::_('COM_BLAULICHT_EINSATZ_BILDER_UPLOAD_OK')); ?>, false);
                    if (fileInput) { fileInput.value = ''; }
                    if (beschInput) { beschInput.value = ''; }
                })
                .catch(function (e) {
                    setStatus(e.message, true);
                })
                .finally(function () {
                    uploadBtn.disabled = false;
                });
        });
    }

    bindDeleteButtons();
    updateEmptyNote();
}());
</script>
<?php endif; ?>
