<?php

declare(strict_types=1);

defined('_JEXEC') or die;

use Joomla\CMS\Router\Route;

/** @var \Joomla\Registry\Registry $params */
/** @var array $items */

$showFarbe       = (bool) $params->get('einsatzart_farbe', 1);
$showOrt         = (bool) $params->get('einsatzort_anzeigen', 1);
$weiterlesenText = htmlspecialchars(trim((string) $params->get('weiterlesen_text', 'weiterlesen')) ?: 'weiterlesen');
$ortZusatz       = htmlspecialchars(trim((string) $params->get('einsatzort_zusatz', '')));
$defaultFarbe    = '#cc0000';

// Farben pro Einsatz für generierten Style-Block vorberechnen
$itemFarben = [];
foreach ($items as $item) {
    $itemFarben[(int) $item->id] = ($showFarbe && !empty($item->einsatzart_farbe))
        ? htmlspecialchars($item->einsatzart_farbe)
        : $defaultFarbe;
}
?>
<style>
.mod-blaulicht-last-item { margin-bottom:.85rem }
.mod-blaulicht-last-item + .mod-blaulicht-last-item { border-top:1px solid rgba(0,0,0,.08); padding-top:.85rem }
.mod-blaulicht-last-titel,.mod-blaulicht-last-mehr { text-decoration:none }
<?php foreach ($itemFarben as $iid => $farbe) : ?>
#blaulicht-li-<?php echo $iid; ?> .mod-blaulicht-last-titel,
#blaulicht-li-<?php echo $iid; ?> .mod-blaulicht-last-mehr { color:<?php echo $farbe; ?> !important }
<?php endforeach; ?>
</style>

<?php if (empty($items)) : ?>
<p class="mod-blaulicht-last-empty text-muted small">Keine Einsätze vorhanden.</p>
<?php else : ?>
<ul class="mod-blaulicht-last list-unstyled mb-0">
<?php foreach ($items as $item) : ?>
<?php
    $iid       = (int) $item->id;
    $dt        = new \DateTime($item->datum_alarm);
    $detailUrl = Route::_('index.php?option=com_blaulicht&view=einsatz&id=' . $iid);
    $ort       = trim((string) ($item->einsatzort ?? ''));
    if ($ortZusatz !== '' && $ort !== '') {
        $ort .= ' ' . $ortZusatz;
    }
    $anzeigeTitle = trim((string) ($item->kategorie_name ?? ''))
        ?: trim((string) ($item->einsatzart_name ?? ''))
        ?: ($item->titel ?? '');
?>
<li class="mod-blaulicht-last-item" id="blaulicht-li-<?php echo $iid; ?>">
    <a href="<?php echo $detailUrl; ?>" class="mod-blaulicht-last-titel d-block fw-semibold">
        <?php echo htmlspecialchars($anzeigeTitle); ?>
    </a>
    <div class="mod-blaulicht-last-datum text-muted small">
        <?php echo $dt->format('d.m.Y') . ' um ' . $dt->format('H:i') . ' Uhr'; ?>
    </div>
    <?php if ($showOrt && $ort !== '') : ?>
    <div class="mod-blaulicht-last-ort small"><?php echo htmlspecialchars($ort); ?></div>
    <?php endif; ?>
    <a href="<?php echo $detailUrl; ?>" class="mod-blaulicht-last-mehr" style="font-size:.85em">
        <?php echo $weiterlesenText; ?>
    </a>
</li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
