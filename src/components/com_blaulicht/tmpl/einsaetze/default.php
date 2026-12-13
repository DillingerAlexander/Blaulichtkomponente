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

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/** @var \Blaulicht\Component\Blaulicht\Site\View\Einsaetze\HtmlView $this */

$currentUrl = 'index.php?option=com_blaulicht&view=einsaetze';

// Einstellungen aus Komponentenparametern
// Joomla kann config-Werte unter params.params.* als stdClass speichern
$_inner          = $this->params->get('params');
$showKurzbericht = (bool) ($_inner instanceof \stdClass ? ($_inner->liste_kurzbericht_anzeigen ?? 1) : $this->params->get('liste_kurzbericht_anzeigen', 1));
$showBild        = (bool) ($_inner instanceof \stdClass ? ($_inner->liste_bild_anzeigen        ?? 0) : $this->params->get('liste_bild_anzeigen',        0));
$bildBreite      = max(40, (int) ($_inner instanceof \stdClass ? ($_inner->liste_bild_breite   ?? 80): $this->params->get('liste_bild_breite',           80)));

$monthNames = [
    1  => 'Januar', 2  => 'Februar', 3  => 'März',     4  => 'April',
    5  => 'Mai',    6  => 'Juni',    7  => 'Juli',      8  => 'August',
    9  => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Dezember',
];

// Items nach Jahr und Monat gruppieren
$grouped = [];
foreach ($this->items as $item) {
    $dt    = new \DateTime($item->datum_alarm);
    $year  = (int) $dt->format('Y');
    $month = (int) $dt->format('n');
    $grouped[$year][$month][] = $item;
}

// Spaltenanzahl für colspan der Monats-Trennzeilen
$colCount = 3; // Nr + Datum + Einsatz (Basis)
if ($showBild) {
    $colCount++;
}
if ($showKurzbericht) {
    $colCount++;
}
?>

<div class="com-blaulicht-einsaetze">

    <?php /* Filter */ ?>
    <form method="get" action="<?php echo Route::_($currentUrl); ?>" class="mb-4 d-flex gap-2 flex-wrap align-items-end">
        <input type="hidden" name="option" value="com_blaulicht">
        <input type="hidden" name="view" value="einsaetze">

        <?php if (!empty($this->years)) : ?>
        <div>
            <label class="form-label small mb-1"><?php echo Text::_('COM_BLAULICHT_SITE_FILTER_YEAR'); ?></label>
            <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0"><?php echo Text::_('COM_BLAULICHT_SITE_FILTER_ALL_YEARS'); ?></option>
                <?php foreach ($this->years as $year) : ?>
                <option value="<?php echo (int) $year; ?>" <?php echo $this->activeYear === (int) $year ? 'selected' : ''; ?>>
                    <?php echo (int) $year; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>

        <?php if (!empty($this->einsatzarten)) : ?>
        <div>
            <label class="form-label small mb-1"><?php echo Text::_('COM_BLAULICHT_SITE_FILTER_TYPE'); ?></label>
            <select name="einsatzart_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0"><?php echo Text::_('COM_BLAULICHT_SITE_FILTER_ALL_TYPES'); ?></option>
                <?php foreach ($this->einsatzarten as $art) : ?>
                <option value="<?php echo (int) $art->id; ?>" <?php echo $this->activeArtId === (int) $art->id ? 'selected' : ''; ?>>
                    <?php echo $this->escape($art->name); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
    </form>

    <?php if (empty($this->items)) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_BLAULICHT_NO_ENTRIES'); ?></div>
    <?php else : ?>

    <?php foreach ($grouped as $year => $months) : ?>

    <h2 class="h4 mb-0 mt-4"><?php echo Text::_('COM_BLAULICHT_SITE_EINSAETZE_TITLE'); ?> <?php echo $year; ?></h2>

    <table class="table align-middle mb-4" style="cursor:pointer;table-layout:fixed">
        <colgroup>
            <col style="width:70px">
            <col style="width:130px">
            <col><!-- Einsatz: flex -->
            <?php if ($showBild) : ?><col style="width:<?php echo $bildBreite + 16; ?>px"><?php endif; ?>
            <?php if ($showKurzbericht) : ?><col style="width:220px"><?php endif; ?>
        </colgroup>
        <thead class="table-light">
            <tr>
                <th>Nr.</th>
                <th><?php echo Text::_('COM_BLAULICHT_SITE_ALARMIERUNGSZEIT'); ?></th>
                <th><?php echo Text::_('COM_BLAULICHT_SITE_EINSATZ'); ?></th>
                <?php if ($showBild) : ?><th class="text-center">Bild</th><?php endif; ?>
                <?php if ($showKurzbericht) : ?><th><?php echo Text::_('COM_BLAULICHT_SITE_KURZBERICHT'); ?></th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($months as $month => $items) : ?>
            <tr class="table-secondary">
                <td colspan="<?php echo $colCount; ?>" class="fw-semibold py-1 px-2 small">
                    <?php echo $monthNames[$month] ?? $month; ?>
                </td>
            </tr>
            <?php foreach ($items as $item) : ?>
            <?php
                $url   = Route::_('index.php?option=com_blaulicht&view=einsatz&id=' . (int) $item->id);
                $farbe = !empty($item->einsatzart_farbe) ? $item->einsatzart_farbe : '#cc0000';
                $dt    = new \DateTime($item->datum_alarm);
                $datum = $dt->format('d.m.Y');
                $zeit  = $dt->format('H:i') . ' Uhr';
                $kurz  = $this->escape((string) ($item->titel ?? ''));
                if (mb_strlen($kurz) > 60) {
                    $kurz = mb_substr($kurz, 0, 58) . '..';
                }
                // Stichwort = Kategorie-Name (Alarmstichwort)
                $stichwort = trim((string) ($item->kategorie_name ?? ''));
                // Vorschaubild
                $vorschauBild = trim((string) ($item->vorschau_bild ?? ''));
            ?>
            <tr onclick="window.location='<?php echo $url; ?>'" class="com-blaulicht-row">
                <td class="fw-bold" style="border-left:3px solid <?php echo htmlspecialchars($farbe); ?>">
                    Nr.&nbsp;<?php echo (int) ($item->einsatz_nr ?? $item->id); ?>
                </td>
                <td class="text-nowrap">
                    <?php echo $datum; ?><br>
                    <span class="text-muted small"><?php echo $zeit; ?></span>
                </td>
                <td>
                    <?php if (!empty($item->einsatzart_name)) : ?>
                    <span class="fw-semibold" style="color:<?php echo htmlspecialchars($farbe); ?>">
                        <?php echo $this->escape($item->einsatzart_name); ?>
                    </span>
                    <?php if ($stichwort !== '') : ?>
                    <span class="text-muted"> &mdash; <?php echo $this->escape($stichwort); ?></span>
                    <?php endif; ?>
                    <br>
                    <?php endif; ?>
                    <span class="text-muted small"><?php echo $this->escape((string) ($item->einsatzort ?? '')); ?></span>
                </td>
                <?php if ($showBild) : ?>
                <td class="text-center">
                    <?php if ($vorschauBild !== '') : ?>
                    <?php
                        $baseUrl  = Uri::root();
                        $bildDir  = 'images/com_blaulicht/einsatz_' . (int) $item->id . '/';
                        $thumbSrc = $baseUrl . $bildDir . 'thumbs/' . rawurlencode($vorschauBild);
                        $fullSrc  = $baseUrl . $bildDir . rawurlencode($vorschauBild);
                    ?>
                    <img src="<?php echo htmlspecialchars($thumbSrc); ?>"
                         onerror="if(this.dataset.fb){this.style.display='none'}else{this.dataset.fb='1';this.src='<?php echo htmlspecialchars($fullSrc); ?>'}"
                         alt=""
                         width="<?php echo $bildBreite; ?>"
                         style="height:auto;border-radius:3px;display:inline-block">
                    <?php endif; ?>
                </td>
                <?php endif; ?>
                <?php if ($showKurzbericht) : ?>
                <td class="text-muted small" style="overflow:hidden"><?php echo $kurz; ?></td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php endforeach; ?>

    <?php echo $this->pagination->getListFooter(); ?>

    <?php endif; ?>

    <div class="border-top pt-3 mt-3 text-center text-muted" style="font-size:.75em">
        Blaulichtkomponente &copy; <?php echo date('Y'); ?> by Alexander Dillinger
        (<a href="https://www.blaulichtkomponente.de" target="_blank" rel="noopener noreferrer" class="text-muted">www.blaulichtkomponente.de</a>)
    </div>

</div>
<style>
.com-blaulicht-row:hover td { background-color: #f8f8f8; }
.com-blaulicht-row td { transition: background-color .1s; }
</style>
