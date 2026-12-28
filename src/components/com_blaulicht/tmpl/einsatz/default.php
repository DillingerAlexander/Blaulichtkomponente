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

/** @var \Blaulicht\Component\Blaulicht\Site\View\Einsatz\HtmlView $this */

$item = $this->item;
$lat  = (float) ($item->lat ?? 0);
$lng  = (float) ($item->lng ?? 0);
$farbe = !empty($item->einsatzart_farbe) ? $item->einsatzart_farbe : '#cc0000';

// Joomla speichert Komponenten-Params manchmal als {"params":{...}} statt {"key":"val"}
$_inner      = $this->params->get('params');
$_cfg        = is_object($_inner) ? $_inner : null;
$mapProvider     = $_cfg->map_provider               ?? $this->params->get('map_provider', 'osm');
$googleKey       = $_cfg->googlemaps_api_key          ?? $this->params->get('googlemaps_api_key', '');
$disclaimer      = trim((string) ($_cfg->disclaimer_text ?? $this->params->get('disclaimer_text', '')));
$showAufrufe     = (bool) ($_cfg->detailansicht_aufrufe_anzeigen ?? $this->params->get('detailansicht_aufrufe_anzeigen', 0));
$karteAnzeigen   = (bool) ($_cfg->karte_anzeigen   ?? $this->params->get('karte_anzeigen', 1));
$karteZustimmung = (bool) ($_cfg->karte_zustimmung ?? $this->params->get('karte_zustimmung', 1));

$listUrl = Route::_('index.php?option=com_blaulicht&view=einsaetze');
$prevUrl  = $item->prev_id ? Route::_('index.php?option=com_blaulicht&view=einsatz&id=' . $item->prev_id) : null;
$nextUrl  = $item->next_id ? Route::_('index.php?option=com_blaulicht&view=einsatz&id=' . $item->next_id) : null;

// Datum und Zeit trennen
$datumObj = !empty($item->datum_alarm) ? new \DateTime($item->datum_alarm) : null;
$datumStr = $datumObj ? $datumObj->format('d.m.Y') : '';
$zeitStr  = $datumObj ? $datumObj->format('H:i') . ' Uhr' : '';

$mapAnbieter = 'OpenStreetMap';

if ($karteAnzeigen && $lat !== 0.0 && $lng !== 0.0) {
    if ($mapProvider === 'google' && $googleKey !== '') {
        $mapAnbieter = 'Google Maps';
        $mapSrc = 'https://www.google.com/maps/embed/v1/place'
            . '?key=' . urlencode($googleKey)
            . '&q=' . $lat . ',' . $lng . '&zoom=15';
    } else {
        $d = 0.008;
        $bbox = ($lng - $d) . ',' . ($lat - $d) . ',' . ($lng + $d) . ',' . ($lat + $d);
        $mapSrc = 'https://www.openstreetmap.org/export/embed.html'
            . '?bbox=' . $bbox . '&layer=mapnik&marker=' . $lat . ',' . $lng;
    }
} else {
    $mapSrc = null;
}
?>

<div class="com-blaulicht-einsatz">

    <?php /* Navigation */ ?>
    <nav class="d-flex gap-3 mb-3 pb-2 border-bottom">
        <a href="<?php echo $listUrl; ?>" class="text-decoration-none">
            <?php echo Text::_('COM_BLAULICHT_SITE_NAV_LIST'); ?>
        </a>
        <?php if ($prevUrl) : ?>
        <a href="<?php echo $prevUrl; ?>" class="text-decoration-none">
            &larr; <?php echo Text::_('COM_BLAULICHT_SITE_NAV_PREV'); ?>
        </a>
        <?php endif; ?>
        <?php if ($nextUrl) : ?>
        <a href="<?php echo $nextUrl; ?>" class="text-decoration-none">
            <?php echo Text::_('COM_BLAULICHT_SITE_NAV_NEXT'); ?> &rarr;
        </a>
        <?php endif; ?>
    </nav>

    <?php /* Titel-Bereich mit Farbstreifen */ ?>
    <div class="d-flex align-items-center gap-3 mb-3">
        <?php
        $iconName = $item->einsatzart_icon ?? '';
        $iconBase = \Joomla\CMS\Uri\Uri::root() . 'media/com_blaulicht/images/icons/';
        if ($iconName) :
        ?>
        <div style="width:64px;height:64px;border-radius:8px;background:<?php echo htmlspecialchars($farbe); ?>;flex-shrink:0;display:flex;align-items:center;justify-content:center;padding:10px">
            <img src="<?php echo $iconBase . htmlspecialchars($iconName) . '.svg'; ?>"
                 alt="<?php echo $this->escape($item->einsatzart_name ?? ''); ?>"
                 style="width:44px;height:44px;filter:brightness(0) invert(1)">
        </div>
        <?php else : ?>
        <div style="width:64px;height:64px;border-radius:8px;background:<?php echo htmlspecialchars($farbe); ?>;flex-shrink:0"></div>
        <?php endif; ?>
        <div>
            <h1 class="h2 mb-1">
                <?php if (!empty($item->einsatz_nr)) : ?>
                <small class="text-muted fw-normal" style="font-size:.6em">Nr.&nbsp;<?php echo (int) $item->einsatz_nr; ?></small><br>
                <?php endif; ?>
                <?php echo $this->escape($item->titel); ?>
            </h1>
            <?php
            $breadcrumb = array_filter([
                $item->einsatzart_name ?? null,
                $item->kategorie_name ?? null,
            ]);
            if (!empty($breadcrumb)) :
            ?>
            <p class="text-muted mb-0"><?php echo $this->escape(implode(' › ', $breadcrumb)); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <?php /* Karte */ ?>
    <?php if ($mapSrc) : ?>
    <div class="blaulicht-karte mb-0">
        <?php if ($karteZustimmung) : ?>
        <?php // 2-Klick-Lösung: keine Verbindung zum Kartenanbieter vor dem Klick (media/com_blaulicht/js/karte.js) ?>
        <div class="blaulicht-karte__zustimmung border p-4 text-center bg-light"
             data-blaulicht-karte
             data-src="<?php echo htmlspecialchars($mapSrc, ENT_QUOTES, 'UTF-8'); ?>"
             data-title="<?php echo htmlspecialchars(Text::_('COM_BLAULICHT_MAP_PREVIEW'), ENT_QUOTES, 'UTF-8'); ?>">
            <p><?php echo htmlspecialchars(Text::sprintf('COM_BLAULICHT_MAP_CONSENT_TEXT', $mapAnbieter), ENT_QUOTES, 'UTF-8'); ?></p>
            <button type="button" class="btn btn-primary" data-blaulicht-karte-laden>
                <?php echo Text::_('COM_BLAULICHT_MAP_CONSENT_BUTTON'); ?>
            </button>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="blaulicht-karte-merken" data-blaulicht-karte-merken>
                <label class="form-check-label small" for="blaulicht-karte-merken">
                    <?php echo Text::_('COM_BLAULICHT_MAP_CONSENT_REMEMBER'); ?>
                </label>
            </div>
        </div>
        <?php else : ?>
        <iframe
            class="blaulicht-karte__frame"
            src="<?php echo htmlspecialchars($mapSrc, ENT_QUOTES, 'UTF-8'); ?>"
            loading="lazy"
            title="<?php echo htmlspecialchars(Text::_('COM_BLAULICHT_MAP_PREVIEW'), ENT_QUOTES, 'UTF-8'); ?>"
        ></iframe>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php /* Info-Zeile unter der Karte */ ?>
    <div class="row g-0 border<?php echo $mapSrc ? ' border-top-0' : ''; ?> mb-4">

        <div class="col-md-6 p-3 <?php echo !empty($item->fahrzeuge) || !empty($item->wachen) ? 'border-end' : ''; ?>">
            <table class="table table-sm table-borderless mb-0">
                <tbody>
                    <?php if (!empty($item->einsatzort)) : ?>
                    <tr>
                        <th class="ps-0 text-nowrap" style="width:140px"><?php echo Text::_('COM_BLAULICHT_EINSATZ_FIELD_EINSATZORT_LABEL'); ?></th>
                        <td><?php echo $this->escape($item->einsatzort); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($datumStr) : ?>
                    <tr>
                        <th class="ps-0"><?php echo Text::_('COM_BLAULICHT_SITE_DATUM'); ?></th>
                        <td><?php echo $datumStr; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($zeitStr) : ?>
                    <tr>
                        <th class="ps-0"><?php echo Text::_('COM_BLAULICHT_SITE_ALARMIERUNGSZEIT'); ?></th>
                        <td><?php echo $zeitStr; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($item->alarmierungsart_name)) : ?>
                    <tr>
                        <th class="ps-0"><?php echo Text::_('COM_BLAULICHT_EINSATZ_FIELD_ALARMIERUNGSART_LABEL'); ?></th>
                        <td><?php echo $this->escape($item->alarmierungsart_name); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($item->einsatzleiter)) : ?>
                    <tr>
                        <th class="ps-0"><?php echo Text::_('COM_BLAULICHT_EINSATZ_FIELD_EINSATZLEITER_LABEL'); ?></th>
                        <td><?php echo $this->escape($item->einsatzleiter); ?></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (!empty($item->fahrzeuge) || !empty($item->wachen)) : ?>
        <div class="col-md-6 p-3">
            <strong><?php echo Text::_('COM_BLAULICHT_SITE_KRAEFTE'); ?></strong>

            <?php foreach ($item->wachen as $wache) : ?>
            <p class="mt-2 mb-1">
                <strong><?php echo $this->escape($wache->name); ?></strong>
            </p>
            <?php endforeach; ?>

            <?php if (!empty($item->fahrzeuge)) : ?>
            <ul class="mb-0 ps-3">
                <?php foreach ($item->fahrzeuge as $fz) : ?>
                <?php $fzLabel = $this->escape(!empty($fz->funkrufname) ? $fz->funkrufname : $fz->name); ?>
                <li>
                    <?php if (!empty($fz->url)) : ?>
                    <a href="<?php echo $this->escape($fz->url); ?>" target="_blank" rel="noopener noreferrer"
                       style="color:inherit;text-decoration:none"><?php echo $fzLabel; ?></a>
                    <?php else : ?>
                    <?php echo $fzLabel; ?>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </div>

    <?php if ($showAufrufe) : ?>
    <p class="text-muted small mb-3">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" style="vertical-align:-.15em;margin-right:4px">
            <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
            <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
        </svg>
        <?php echo (int) ($item->aufrufe ?? 0); ?> <?php echo Text::_('COM_BLAULICHT_SITE_AUFRUFE'); ?>
    </p>
    <?php endif; ?>

    <?php /* Einsatzbericht */ ?>
    <?php if (!empty($item->beschreibung)) : ?>
    <div class="com-blaulicht-beschreibung mb-4">
        <?php // Deliberate raw HTML output: WYSIWYG editor content, requires authorised back-end access ?>
        <?php echo $item->beschreibung; ?>
    </div>
    <?php endif; ?>

    <?php /* Bildergalerie */ ?>
    <?php if (!empty($item->bilder)) : ?>
    <div class="com-blaulicht-galerie mb-4">
        <h3 class="h5 mb-3"><?php echo Text::_('COM_BLAULICHT_SITE_GALERIE'); ?></h3>
        <div class="row g-2" id="blaulicht-galerie">
        <?php foreach ($item->bilder as $idx => $bild) : ?>
        <?php
            $base     = \Joomla\CMS\Uri\Uri::root() . 'images/com_blaulicht/einsatz_' . (int) $item->id . '/';
            $thumbUrl = $base . 'thumbs/' . rawurlencode($bild->dateiname);
            $fullUrl  = $base . rawurlencode($bild->dateiname);
            $altText  = htmlspecialchars($bild->beschreibung ?: $this->escape($item->titel));
        ?>
            <div class="col-6 col-md-4 col-lg-3">
                <a href="<?php echo $fullUrl; ?>"
                   class="blaulicht-lb-trigger d-block"
                   data-caption="<?php echo $altText; ?>"
                   data-index="<?php echo $idx; ?>">
                    <div style="position:relative;border-radius:6px;overflow:hidden;background:#eee;aspect-ratio:4/3">
                        <img src="<?php echo htmlspecialchars($thumbUrl, ENT_QUOTES); ?>"
                             onerror="this.src='<?php echo htmlspecialchars($fullUrl, ENT_QUOTES); ?>'"
                             alt="<?php echo $altText; ?>"
                             loading="lazy"
                             style="width:100%;height:100%;object-fit:cover;display:block;transition:transform .2s">
                        <div class="blaulicht-lb-overlay" style="position:absolute;inset:0;background:rgba(0,0,0,0);display:flex;align-items:center;justify-content:center;transition:background .2s">
                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="white" viewBox="0 0 16 16" style="opacity:0;transition:opacity .2s">
                                <path d="M6.5 12a5.5 5.5 0 1 0 0-11 5.5 5.5 0 0 0 0 11zM13 6.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0z"/>
                                <path d="M10.344 11.742c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1 6.538 6.538 0 0 1-1.398 1.4z"/>
                                <path fill-rule="evenodd" d="M6.5 3a.5.5 0 0 1 .5.5V6h2.5a.5.5 0 0 1 0 1H7v2.5a.5.5 0 0 1-1 0V7H3.5a.5.5 0 0 1 0-1H6V3.5a.5.5 0 0 1 .5-.5z"/>
                            </svg>
                        </div>
                    </div>
                    <?php if (!empty($bild->beschreibung)) : ?>
                    <p class="text-muted small text-center mt-1 mb-0"><?php echo htmlspecialchars($bild->beschreibung); ?></p>
                    <?php endif; ?>
                </a>
            </div>
        <?php endforeach; ?>
        </div>
    </div>

    <?php /* Lightbox */ ?>
    <div id="blaulicht-lightbox" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.92);align-items:center;justify-content:center;flex-direction:column" role="dialog" aria-modal="true">
        <button id="blaulicht-lb-close" style="position:absolute;top:16px;right:20px;background:none;border:none;color:#fff;font-size:2rem;cursor:pointer;line-height:1" aria-label="Schließen">&times;</button>
        <button id="blaulicht-lb-prev" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.15);border:none;color:#fff;font-size:1.8rem;padding:8px 14px;border-radius:4px;cursor:pointer" aria-label="Zurück">&#8249;</button>
        <button id="blaulicht-lb-next" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.15);border:none;color:#fff;font-size:1.8rem;padding:8px 14px;border-radius:4px;cursor:pointer" aria-label="Weiter">&#8250;</button>
        <img id="blaulicht-lb-img" src="" alt="" style="max-width:90vw;max-height:82vh;object-fit:contain;border-radius:4px">
        <p id="blaulicht-lb-caption" style="color:#ccc;font-size:.9rem;margin-top:10px;text-align:center;max-width:80vw"></p>
        <p id="blaulicht-lb-counter" style="color:#888;font-size:.8rem;margin-top:2px"></p>
    </div>

    <script>
    (function () {
        'use strict';

        var images  = [];
        var current = 0;
        var lb      = document.getElementById('blaulicht-lightbox');
        var lbImg   = document.getElementById('blaulicht-lb-img');
        var lbCap   = document.getElementById('blaulicht-lb-caption');
        var lbCnt   = document.getElementById('blaulicht-lb-counter');

        <?php foreach ($item->bilder as $idx => $bild) : ?>
        <?php
            $b = \Joomla\CMS\Uri\Uri::root() . 'images/com_blaulicht/einsatz_' . (int) $item->id . '/';
        ?>
        images.push({
            url:     <?php echo json_encode($b . $bild->dateiname); ?>,
            caption: <?php echo json_encode($bild->beschreibung ?: ''); ?>
        });
        <?php endforeach; ?>

        function show(idx) {
            current = (idx + images.length) % images.length;
            lbImg.src         = images[current].url;
            lbCap.textContent = images[current].caption;
            lbCnt.textContent = (current + 1) + ' / ' + images.length;
            lb.style.display  = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function close() {
            lb.style.display = 'none';
            document.body.style.overflow = '';
            lbImg.src = '';
        }

        document.querySelectorAll('.blaulicht-lb-trigger').forEach(function (a) {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                show(parseInt(a.getAttribute('data-index'), 10));
            });

            var overlay = a.querySelector('.blaulicht-lb-overlay');
            var icon    = overlay ? overlay.querySelector('svg') : null;
            a.addEventListener('mouseenter', function () {
                if (overlay) { overlay.style.background = 'rgba(0,0,0,.35)'; }
                if (icon)    { icon.style.opacity = '1'; }
            });
            a.addEventListener('mouseleave', function () {
                if (overlay) { overlay.style.background = 'rgba(0,0,0,0)'; }
                if (icon)    { icon.style.opacity = '0'; }
            });
        });

        document.getElementById('blaulicht-lb-close').addEventListener('click', close);
        document.getElementById('blaulicht-lb-prev').addEventListener('click', function () { show(current - 1); });
        document.getElementById('blaulicht-lb-next').addEventListener('click', function () { show(current + 1); });

        lb.addEventListener('click', function (e) {
            if (e.target === lb) { close(); }
        });

        document.addEventListener('keydown', function (e) {
            if (lb.style.display === 'none') { return; }
            if (e.key === 'Escape')     { close(); }
            if (e.key === 'ArrowLeft')  { show(current - 1); }
            if (e.key === 'ArrowRight') { show(current + 1); }
        });
    }());
    </script>
    <?php endif; ?>

    <div class="border-top pt-3 mt-2 text-muted small text-center">
        <?php if ($disclaimer !== '') : ?>
        <p class="mb-2"><?php echo nl2br($disclaimer); ?></p>
        <?php endif; ?>
        <p class="mb-0" style="font-size:.75em">
            Blaulichtkomponente &copy; <?php echo date('Y'); ?> by Alexander Dillinger
            (<a href="https://www.blaulichtkomponente.de" target="_blank" rel="noopener noreferrer" class="text-muted">www.blaulichtkomponente.de</a>)
        </p>
    </div>

</div>
