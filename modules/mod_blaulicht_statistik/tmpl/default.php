<?php

declare(strict_types=1);

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Joomla\Registry\Registry $params */
/** @var \stdClass $stats */

$zeitraum         = $stats->zeitraum;
$showEinsatzarten = (bool) $params->get('einsatzarten_anzeigen', 1);
$showVergleich    = $zeitraum === 'jahr' && !empty($stats->jahre_vergleich);

// Hauptzahl je nach Zeitraum
$hauptzahl  = ($zeitraum === 'jahr') ? $stats->dieses_jahr : $stats->gesamt;
$hauptLabel = ($zeitraum === 'jahr')
    ? (string) $stats->aktuelles_jahr
    : Text::_('MOD_BLAULICHT_STATISTIK_GESAMT');
?>
<div class="bl-statistik">

    <div class="bl-statistik__hauptzahl text-center mb-3">
        <div class="bl-statistik__zahl" aria-label="<?php echo $hauptzahl; ?> <?php echo Text::_('MOD_BLAULICHT_STATISTIK_EINSAETZE'); ?>">
            <?php echo $hauptzahl; ?>
        </div>
        <div class="bl-statistik__label text-muted small text-uppercase fw-semibold letter-spacing-1">
            <?php echo Text::_('MOD_BLAULICHT_STATISTIK_EINSAETZE'); ?>
        </div>
        <div class="bl-statistik__zeitraum small text-muted">
            <?php echo htmlspecialchars($hauptLabel); ?>
        </div>
        <?php if ($showVergleich) : ?>
            <?php foreach ($stats->jahre_vergleich as $jahr => $anzahl) :
                $diff      = $stats->dieses_jahr - $anzahl;
                $diffClass = $diff >= 0 ? 'text-success' : 'text-danger';
                $diffText  = ($diff > 0 ? '+' : '') . $diff . ' ' . Text::_($diff >= 0 ? 'MOD_BLAULICHT_STATISTIK_MEHR_ALS' : 'MOD_BLAULICHT_STATISTIK_WENIGER_ALS') . ' ' . $jahr;
                if ($diff === 0) {
                    $diffText  = Text::_('MOD_BLAULICHT_STATISTIK_GLEICH_WIE') . ' ' . $jahr;
                    $diffClass = 'text-muted';
                }
            ?>
            <div class="bl-statistik__vorjahr small mt-1 <?php echo $diffClass; ?>">
                <?php echo htmlspecialchars($diffText); ?>
                <span class="text-muted">(<?php echo $anzahl; ?>)</span>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($stats->vormonat > 0 || $zeitraum === 'gesamt') : ?>
    <div class="bl-statistik__vormonat d-flex justify-content-between align-items-center mb-3 py-2 border-top border-bottom">
        <span class="small text-muted"><?php echo Text::_('MOD_BLAULICHT_STATISTIK_LETZTER_MONAT'); ?></span>
        <span class="fw-semibold"><?php echo $stats->vormonat; ?></span>
    </div>
    <?php endif; ?>

    <?php if ($showEinsatzarten && !empty($stats->einsatzarten)) : ?>
    <div class="bl-statistik__einsatzarten">
        <?php foreach ($stats->einsatzarten as $art) :
            $farbe    = htmlspecialchars($art->farbe ?: '#1E6FD9');
            $prozent  = min(100.0, max(0.0, $art->prozent));
            $barWidth = round($prozent);
        ?>
        <div class="bl-statistik__art mb-2">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="bl-statistik__art-name small fw-medium text-truncate me-2">
                    <?php echo htmlspecialchars($art->name); ?>
                </span>
                <span class="bl-statistik__art-anzahl small text-muted flex-shrink-0">
                    <?php echo $art->anzahl; ?>
                </span>
            </div>
            <div class="progress" style="height:6px" role="progressbar"
                 aria-valuenow="<?php echo $barWidth; ?>"
                 aria-valuemin="0"
                 aria-valuemax="100"
                 aria-label="<?php echo htmlspecialchars($art->name); ?>: <?php echo $barWidth; ?>%">
                <div class="progress-bar"
                     style="width:<?php echo $barWidth; ?>%;background-color:<?php echo $farbe; ?>">
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>
<style>
.bl-statistik__zahl{font-size:2.5rem;font-weight:700;line-height:1;color:var(--bl-blue,#1E6FD9)}
.bl-statistik__label{letter-spacing:.05em}
.bl-statistik__art-name{max-width:75%}
</style>
