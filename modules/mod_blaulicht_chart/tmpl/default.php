<?php

/**
 * @package     Blaulicht.Module.BlaulichtChart
 * @subpackage  mod_blaulicht_chart
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Joomla\Registry\Registry $params */
/** @var \stdClass $data */

$canvasId      = 'bl-chart-' . $module->id;
$showLegende   = (bool) $params->get('legende_anzeigen', 1);
$hoehe         = max(150, min(600, (int) $params->get('chart_hoehe', 280)));

if (empty($data->segmente)) : ?>
<p class="text-muted small"><?php echo Text::_('MOD_BLAULICHT_CHART_KEINE_DATEN'); ?></p>
<?php return; endif;

// Daten für JS vorbereiten
$jsSegmente = array_map(static function (\stdClass $s): array {
    return [
        'name'    => $s->name,
        'anzahl'  => $s->anzahl,
        'prozent' => $s->prozent,
        'farbe'   => $s->farbe,
        'url'     => $s->url,
    ];
}, $data->segmente);

$jsData = json_encode($jsSegmente, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<div class="bl-chart" id="bl-chart-wrap-<?php echo (int) $module->id; ?>">

    <div class="bl-chart__titel text-center small text-muted mb-2">
        <?php echo Text::sprintf('MOD_BLAULICHT_CHART_TITEL_JAHR', $data->jahr); ?>
        &middot; <?php echo $data->gesamt; ?> <?php echo Text::_('MOD_BLAULICHT_CHART_EINSAETZE'); ?>
    </div>

    <canvas id="<?php echo $canvasId; ?>"
            height="<?php echo $hoehe; ?>"
            style="max-width:100%;cursor:pointer"
            aria-label="<?php echo Text::sprintf('MOD_BLAULICHT_CHART_ARIA', $data->jahr); ?>"
            role="img">
    </canvas>

    <?php if ($showLegende) : ?>
    <ul class="bl-chart__legende list-unstyled mt-3 small" id="bl-chart-legende-<?php echo (int) $module->id; ?>">
        <?php foreach ($data->segmente as $s) : ?>
        <li class="d-flex align-items-center justify-content-between mb-1">
            <a href="<?php echo $s->url; ?>" class="d-flex align-items-center gap-2 text-decoration-none text-body">
                <span class="bl-chart__legende-dot flex-shrink-0"
                      style="background:<?php echo htmlspecialchars($s->farbe); ?>">
                </span>
                <span class="text-truncate"><?php echo htmlspecialchars($s->name); ?></span>
            </a>
            <span class="text-muted ms-2 flex-shrink-0">
                <?php echo $s->anzahl; ?> (<?php echo $s->prozent; ?>%)
            </span>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>

</div>

<style>
.bl-chart__legende-dot{display:inline-block;width:12px;height:12px;border-radius:50%;flex-shrink:0}
</style>

<script>
(function () {
    'use strict';

    const segmente = <?php echo $jsData; ?>;
    const canvas   = document.getElementById(<?php echo json_encode($canvasId); ?>);

    if (!canvas || !canvas.getContext) { return; }

    const ctx    = canvas.getContext('2d');
    const W      = canvas.offsetWidth  || canvas.parentElement.offsetWidth || 300;
    const H      = <?php echo $hoehe; ?>;
    canvas.width  = W;
    canvas.height = H;

    const cx     = W / 2;
    const cy     = H / 2;
    const radius = Math.min(cx, cy) * 0.85;
    const inner  = radius * 0.52; // Donut-Loch

    const gesamt  = segmente.reduce((s, x) => s + x.anzahl, 0);
    const slices  = [];
    let startAngle = -Math.PI / 2;

    segmente.forEach(function (seg) {
        const angle = (seg.anzahl / gesamt) * 2 * Math.PI;
        slices.push({ ...seg, startAngle, endAngle: startAngle + angle });
        startAngle += angle;
    });

    function draw(hoverIdx) {
        ctx.clearRect(0, 0, W, H);

        slices.forEach(function (sl, i) {
            const expand = (i === hoverIdx) ? 8 : 0;
            const midAngle = (sl.startAngle + sl.endAngle) / 2;
            const ox = expand * Math.cos(midAngle);
            const oy = expand * Math.sin(midAngle);

            ctx.beginPath();
            ctx.moveTo(cx + ox, cy + oy);
            ctx.arc(cx + ox, cy + oy, radius, sl.startAngle, sl.endAngle);
            ctx.arc(cx + ox, cy + oy, inner, sl.endAngle, sl.startAngle, true);
            ctx.closePath();
            ctx.fillStyle = sl.farbe;
            ctx.fill();

            if (i === hoverIdx) {
                ctx.strokeStyle = '#fff';
                ctx.lineWidth   = 2;
                ctx.stroke();
            }
        });

        // Mitte: Gesamtzahl
        ctx.fillStyle    = getComputedStyle(document.body).getPropertyValue('--bs-body-color') || '#333';
        ctx.textAlign    = 'center';
        ctx.textBaseline = 'middle';
        ctx.font         = 'bold ' + Math.round(radius * 0.32) + 'px sans-serif';
        ctx.fillText(gesamt, cx, cy - radius * 0.07);
        ctx.font         = Math.round(radius * 0.16) + 'px sans-serif';
        ctx.fillStyle    = '#888';
        ctx.fillText(<?php echo json_encode(Text::_('MOD_BLAULICHT_CHART_EINSAETZE')); ?>, cx, cy + radius * 0.18);
    }

    draw(-1);

    function hitTest(x, y) {
        for (let i = 0; i < slices.length; i++) {
            const sl  = slices[i];
            const dx  = x - cx;
            const dy  = y - cy;
            const r   = Math.sqrt(dx * dx + dy * dy);
            if (r < inner || r > radius) { continue; }
            let angle = Math.atan2(dy, dx);
            // Normalisieren auf startAngle-Bereich
            while (angle < sl.startAngle) { angle += 2 * Math.PI; }
            if (angle <= sl.endAngle) { return i; }
        }
        return -1;
    }

    function getXY(e) {
        const rect = canvas.getBoundingClientRect();
        const src  = e.touches ? e.touches[0] : e;
        return { x: src.clientX - rect.left, y: src.clientY - rect.top };
    }

    let currentHover = -1;

    canvas.addEventListener('mousemove', function (e) {
        const { x, y } = getXY(e);
        const idx = hitTest(x, y);
        if (idx !== currentHover) {
            currentHover = idx;
            canvas.style.cursor = idx >= 0 ? 'pointer' : 'default';
            draw(idx);
        }
    });

    canvas.addEventListener('mouseleave', function () {
        currentHover = -1;
        draw(-1);
    });

    canvas.addEventListener('click', function (e) {
        const { x, y } = getXY(e);
        const idx = hitTest(x, y);
        if (idx >= 0 && slices[idx].url) {
            window.location.href = slices[idx].url;
        }
    });

    canvas.addEventListener('touchend', function (e) {
        e.preventDefault();
        const touch = e.changedTouches[0];
        const rect  = canvas.getBoundingClientRect();
        const x     = touch.clientX - rect.left;
        const y     = touch.clientY - rect.top;
        const idx   = hitTest(x, y);
        if (idx >= 0 && slices[idx].url) {
            window.location.href = slices[idx].url;
        }
    });
}());
</script>
