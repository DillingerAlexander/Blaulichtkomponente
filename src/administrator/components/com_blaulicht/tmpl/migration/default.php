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
use Joomla\CMS\Factory;

/** @var \Blaulicht\Component\Blaulicht\Administrator\View\Migration\HtmlView $this */

$license = $this->license;

// Lizenz-Gate — kein Feature = Registrierungs-CTA zeigen
if (!$license->hasFeature('migration')) : ?>
<div class="container-fluid mt-3">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card border-warning text-center">
                <div class="card-header bg-warning text-dark fw-bold fs-5">
                    <span class="icon-lock me-2" aria-hidden="true"></span>
                    <?php echo Text::_('COM_BLAULICHT_LICENSE_FEATURE_LOCKED'); ?>
                </div>
                <div class="card-body py-4">
                    <p class="fs-5 mb-3"><?php echo Text::_('COM_BLAULICHT_MIGRATION_LICENSE_DESC'); ?></p>

                    <?php if ($license->networkError) : ?>
                        <div class="alert alert-warning">
                            <span class="icon-warning me-1" aria-hidden="true"></span>
                            <?php echo Text::_('COM_BLAULICHT_LICENSE_NETWORK_ERROR'); ?>
                        </div>
                    <?php elseif ($license->expired) : ?>
                        <div class="alert alert-danger">
                            <span class="icon-times-circle me-1" aria-hidden="true"></span>
                            <?php echo Text::sprintf('COM_BLAULICHT_LICENSE_EXPIRED', htmlspecialchars($license->expiresAt, ENT_QUOTES, 'UTF-8')); ?>
                        </div>
                    <?php elseif ($license->message !== '') : ?>
                        <div class="alert alert-secondary">
                            <?php echo htmlspecialchars($license->message, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <ul class="list-unstyled text-start mb-4">
                        <li class="mb-2"><span class="icon-check text-success me-2" aria-hidden="true"></span><?php echo Text::_('COM_BLAULICHT_MIGRATION_LICENSE_BENEFIT_1'); ?></li>
                        <li class="mb-2"><span class="icon-check text-success me-2" aria-hidden="true"></span><?php echo Text::_('COM_BLAULICHT_MIGRATION_LICENSE_BENEFIT_2'); ?></li>
                        <li class="mb-2"><span class="icon-check text-success me-2" aria-hidden="true"></span><?php echo Text::_('COM_BLAULICHT_MIGRATION_LICENSE_BENEFIT_3'); ?></li>
                    </ul>

                    <a href="https://www.blaulichtkomponente.de/registrierung" target="_blank" rel="noopener noreferrer"
                       class="btn btn-warning btn-lg fw-bold px-5">
                        <span class="icon-user-plus me-2" aria-hidden="true"></span>
                        <?php echo Text::_('COM_BLAULICHT_LICENSE_REGISTER_BTN'); ?>
                    </a>

                    <p class="mt-3 small text-muted">
                        <?php echo Text::_('COM_BLAULICHT_LICENSE_ALREADY_REGISTERED'); ?>
                        <a href="<?php echo Route::_('index.php?option=com_config&view=component&component=com_blaulicht'); ?>">
                            <?php echo Text::_('COM_BLAULICHT_LICENSE_ENTER_KEY'); ?>
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php return;
endif;

// ─── Ab hier: Lizenz gültig ────────────────────────────────────────────────

$preflight = $this->preflight;
$allOk     = $preflight['ok'];

// Ergebnis aus vorherigem Run aus Session laden
$session = Factory::getApplication()->getSession();
$result  = $session->get('blaulicht.migration.result', null);
$log     = $session->get('blaulicht.migration.log', []);
$counts  = $session->get('blaulicht.migration.counts', []);
$session->remove('blaulicht.migration.result');
$session->remove('blaulicht.migration.log');
$session->remove('blaulicht.migration.counts');

$labelMap = [
    'einsatzberichte'   => 'Einsatzberichte',
    'einsatzarten'      => 'Einsatzarten',
    'kategorien'        => 'Kategorien / Alarmstichwörter',
    'alarmierungsarten' => 'Alarmierungsarten',
    'fahrzeuge'         => 'Fahrzeuge',
    'organisationen'    => 'Wachen',
    'bilder'            => 'Bilder',
    'wachen'            => 'Wachen',
];
?>
<div class="container-fluid mt-3">

    <!-- Lizenz-Status-Banner -->
    <div class="alert alert-success d-flex align-items-center mb-3 py-2">
        <span class="icon-check-circle me-2 fs-5" aria-hidden="true"></span>
        <div>
            <strong><?php echo Text::_('COM_BLAULICHT_LICENSE_ACTIVE'); ?></strong>
            <?php if ($license->licenseHolder !== '') : ?>
                — <?php echo htmlspecialchars($license->licenseHolder, ENT_QUOTES, 'UTF-8'); ?>
            <?php endif; ?>
            <?php if ($license->expiresAt !== '') : ?>
                &nbsp;<span class="badge <?php echo $license->daysUntilExpiry() <= 30 ? 'bg-warning text-dark' : 'bg-success'; ?>">
                    <?php echo Text::sprintf('COM_BLAULICHT_LICENSE_EXPIRES', htmlspecialchars($license->expiresAt, ENT_QUOTES, 'UTF-8')); ?>
                </span>
            <?php endif; ?>
        </div>
    </div>

<?php if ($result !== null) : ?>
    <div class="alert alert-<?php echo $result ? 'success' : 'danger'; ?> alert-dismissible fade show">
        <strong><?php echo $result ? Text::_('COM_BLAULICHT_MIGRATION_SUCCESS') : Text::_('COM_BLAULICHT_MIGRATION_ERROR'); ?></strong>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>

    <?php if (!empty($counts)) : ?>
    <div class="card mb-3">
        <div class="card-header fw-bold"><?php echo Text::_('COM_BLAULICHT_MIGRATION_RESULT_COUNTS'); ?></div>
        <div class="card-body">
            <div class="row g-2 text-center">
                <?php foreach ($counts as $type => $count) : ?>
                <div class="col-6 col-md-2">
                    <div class="card bg-success text-white p-2">
                        <div class="fs-3 fw-bold"><?php echo (int) $count; ?></div>
                        <div class="small"><?php echo htmlspecialchars($labelMap[$type] ?? $type, ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($log)) : ?>
    <div class="card mb-3">
        <div class="card-header fw-bold"><?php echo Text::_('COM_BLAULICHT_MIGRATION_LOG'); ?></div>
        <div class="card-body">
            <ul class="list-unstyled mb-0">
                <?php foreach ($log as $entry) : ?>
                <li class="<?php echo str_starts_with($entry, '[FEHLER]') ? 'text-danger' : 'text-success'; ?> mb-1">
                    <span class="icon-<?php echo str_starts_with($entry, '[FEHLER]') ? 'times-circle' : 'check-circle'; ?> me-1" aria-hidden="true"></span>
                    <?php echo htmlspecialchars($entry, ENT_QUOTES, 'UTF-8'); ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($result) : ?>
    <div class="alert alert-warning">
        <strong><?php echo Text::_('COM_BLAULICHT_MIGRATION_IMAGES_HINT_TITLE'); ?></strong><br>
        <?php echo Text::_('COM_BLAULICHT_MIGRATION_IMAGES_HINT_DESC'); ?><br>
        <code>images/com_blaulicht/einsatz_{ID}/</code>
    </div>
    <?php endif; ?>
<?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header fw-bold">
                    <span class="icon-search me-2" aria-hidden="true"></span>
                    <?php echo Text::_('COM_BLAULICHT_MIGRATION_PREFLIGHT_TITLE'); ?>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead><tr>
                            <th><?php echo Text::_('COM_BLAULICHT_MIGRATION_TABLE'); ?></th>
                            <th><?php echo Text::_('COM_BLAULICHT_MIGRATION_SOURCE'); ?></th>
                            <th class="text-center"><?php echo Text::_('COM_BLAULICHT_MIGRATION_STATUS'); ?></th>
                            <th class="text-end"><?php echo Text::_('COM_BLAULICHT_MIGRATION_COUNT'); ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($preflight['tables'] as $label => $info) : ?>
                            <tr>
                                <td><?php echo htmlspecialchars($labelMap[$label] ?? $label, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><code><?php echo htmlspecialchars($info['table_name'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></code></td>
                                <td class="text-center">
                                    <?php if ($info['exists']) : ?>
                                        <span class="badge bg-success"><?php echo Text::_('COM_BLAULICHT_MIGRATION_FOUND'); ?></span>
                                    <?php else : ?>
                                        <span class="badge bg-danger"><?php echo Text::_('COM_BLAULICHT_MIGRATION_NOT_FOUND'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-bold"><?php echo $info['exists'] ? number_format($info['count']) : '—'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header fw-bold">
                    <span class="icon-arrow-right me-2" aria-hidden="true"></span>
                    <?php echo Text::_('COM_BLAULICHT_MIGRATION_MAPPING_TITLE'); ?>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead><tr>
                            <th><?php echo Text::_('COM_BLAULICHT_MIGRATION_OLD_FIELD'); ?></th>
                            <th></th>
                            <th><?php echo Text::_('COM_BLAULICHT_MIGRATION_NEW_FIELD'); ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ([
                            ['eiko_einsatzberichte.id',                  'blaulicht_einsaetze.id'],
                            ['eiko_einsatzberichte.summary',             'blaulicht_einsaetze.titel (max. 255 Zeichen)'],
                            ['eiko_einsatzberichte.desc',                'blaulicht_einsaetze.beschreibung'],
                            ['eiko_einsatzberichte.desc (gekürzt)',      'blaulicht_einsaetze.kurzbericht'],
                            ['eiko_einsatzberichte.date1',               'blaulicht_einsaetze.datum_alarm'],
                            ['eiko_einsatzberichte.date3',               'blaulicht_einsaetze.datum_ende'],
                            ['eiko_einsatzberichte.data1',               'blaulicht_einsaetze.einsatzart_id'],
                            ['eiko_einsatzberichte.tickerkat',           'blaulicht_einsaetze.kategorie_id + alarmstichwort'],
                            ['eiko_einsatzberichte.image',               'blaulicht_einsatz_bilder (Titelbild)'],
                            ['eiko_einsatzberichte.alerting',            'blaulicht_einsaetze.alarmierungsart_id'],
                            ['eiko_einsatzberichte.address',             'blaulicht_einsaetze.einsatzort'],
                            ['eiko_einsatzberichte.gmap_report_lat/lng', 'blaulicht_einsaetze.lat / lng'],
                            ['eiko_einsatzberichte.boss',                'blaulicht_einsaetze.einsatzleiter'],
                            ['eiko_einsatzberichte.vehicles (CSV)',       'blaulicht_einsatz_fahrzeuge'],
                            ['eiko_einsatzberichte.auswahl_orga (CSV)',  'blaulicht_einsatz_wachen'],
                            ['eiko_einsatzarten.title / marker',         'blaulicht_einsatzarten.name / farbe'],
                            ['eiko_tickerkat.title',                     'blaulicht_kategorien.name'],
                            ['eiko_alarmierungsarten.title',             'blaulicht_alarmierungsarten.name'],
                            ['eiko_fahrzeuge.name',                      'blaulicht_fahrzeuge.name'],
                            ['eiko_fahrzeuge.detail3 / detail4',         'blaulicht_fahrzeuge.funkrufname / baujahr'],
                            ['eiko_fahrzeuge.link / image',              'blaulicht_fahrzeuge.url / bild'],
                            ['eiko_organisationen.name',                 'blaulicht_wachen.name'],
                            ['eiko_images.image',                        'blaulicht_einsatz_bilder.dateiname'],
                        ] as [$old, $new]) : ?>
                        <tr>
                            <td><code class="text-muted small"><?php echo htmlspecialchars($old, ENT_QUOTES, 'UTF-8'); ?></code></td>
                            <td class="text-center text-primary">&rarr;</td>
                            <td><code class="small"><?php echo htmlspecialchars($new, ENT_QUOTES, 'UTF-8'); ?></code></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-<?php echo $allOk ? 'success' : 'danger'; ?> mb-3">
                <div class="card-header bg-<?php echo $allOk ? 'success' : 'danger'; ?> text-white fw-bold">
                    <span class="icon-upload me-2" aria-hidden="true"></span>
                    <?php echo Text::_('COM_BLAULICHT_MIGRATION_START_TITLE'); ?>
                </div>
                <div class="card-body">
                    <?php if (!$allOk) : ?>
                        <div class="alert alert-danger"><?php echo Text::_('COM_BLAULICHT_MIGRATION_TABLES_MISSING'); ?></div>
                    <?php else : ?>
                        <div class="alert alert-warning">
                            <strong><?php echo Text::_('COM_BLAULICHT_MIGRATION_WARNING_TITLE'); ?></strong><br>
                            <?php echo Text::_('COM_BLAULICHT_MIGRATION_WARNING_DESC'); ?>
                        </div>
                        <form action="<?php echo Route::_('index.php?option=com_blaulicht&task=migration.run'); ?>" method="post">
                            <?php echo HTMLHelper::_('form.token'); ?>
                            <button type="submit" class="btn btn-danger w-100 fw-bold py-3"
                                    onclick="return confirm('<?php echo Text::_('COM_BLAULICHT_MIGRATION_CONFIRM'); ?>')">
                                <span class="icon-upload me-2" aria-hidden="true"></span>
                                <?php echo Text::_('COM_BLAULICHT_MIGRATION_RUN_BTN'); ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header fw-bold">
                    <span class="icon-images me-2" aria-hidden="true"></span>
                    <?php echo Text::_('COM_BLAULICHT_MIGRATION_IMAGES_TITLE'); ?>
                </div>
                <div class="card-body small">
                    <p><?php echo Text::_('COM_BLAULICHT_MIGRATION_IMAGES_DESC'); ?></p>
                    <p class="mb-1 fw-bold"><?php echo Text::_('COM_BLAULICHT_MIGRATION_IMAGES_OLD'); ?></p>
                    <code class="d-block mb-2">images/com_einsatzkomponente/einsatzbilder/</code>
                    <p class="mb-1 fw-bold"><?php echo Text::_('COM_BLAULICHT_MIGRATION_IMAGES_NEW'); ?></p>
                    <code class="d-block">images/com_blaulicht/einsatz_{ID}/</code>
                </div>
            </div>
        </div>
    </div>
</div>
