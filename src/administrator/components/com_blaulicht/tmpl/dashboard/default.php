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

/** @var \Blaulicht\Component\Blaulicht\Administrator\View\Dashboard\HtmlView $this */

$version      = htmlspecialchars($this->version, ENT_QUOTES, 'UTF-8');
$joomlaTarget = htmlspecialchars($this->joomlaTarget, ENT_QUOTES, 'UTF-8');
?>

<div class="container-fluid mt-3">
<div class="row g-3">

    <!-- Linke Spalte: Navigation-Kacheln + Info -->
    <div class="col-lg-8">

        <!-- Schnellzugriff-Kacheln -->
        <div class="card mb-3">
            <div class="card-header fw-bold">
                <span class="icon-th-large me-2" aria-hidden="true"></span>
                <?php echo Text::_('COM_BLAULICHT_DASHBOARD_QUICKACCESS'); ?>
            </div>
            <div class="card-body">
                <div class="row g-3 text-center">
                    <div class="col-6 col-md-3">
                        <a href="<?php echo Route::_('index.php?option=com_blaulicht&view=einsaetze'); ?>"
                           class="card h-100 text-decoration-none border-0 bg-light p-3">
                            <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#dc3545" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2c0 4-4 6-4 10a4 4 0 0 0 8 0c0-4-4-6-4-10z"/><path d="M12 12c0 2-2 3-2 5a2 2 0 0 0 4 0c0-2-2-3-2-5z"/></svg>
                            <div class="mt-1 small fw-semibold"><?php echo Text::_('COM_BLAULICHT_MENU_EINSAETZE'); ?></div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="<?php echo Route::_('index.php?option=com_blaulicht&view=fahrzeuge'); ?>"
                           class="card h-100 text-decoration-none border-0 bg-light p-3">
                            <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#0d6efd" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="9" width="22" height="9" rx="2"/><path d="M5 18v2M19 18v2"/><path d="M3 9l2-5h14l2 5"/><circle cx="7" cy="15" r="1.5"/><circle cx="17" cy="15" r="1.5"/></svg>
                            <div class="mt-1 small fw-semibold"><?php echo Text::_('COM_BLAULICHT_MENU_FAHRZEUGE'); ?></div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="<?php echo Route::_('index.php?option=com_blaulicht&view=einsatzarten'); ?>"
                           class="card h-100 text-decoration-none border-0 bg-light p-3">
                            <span class="icon-list fs-1 text-success" aria-hidden="true"></span>
                            <div class="mt-1 small fw-semibold"><?php echo Text::_('COM_BLAULICHT_MENU_EINSATZARTEN'); ?></div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="<?php echo Route::_('index.php?option=com_blaulicht&view=kategorien'); ?>"
                           class="card h-100 text-decoration-none border-0 bg-light p-3">
                            <span class="icon-folder fs-1 text-warning" aria-hidden="true"></span>
                            <div class="mt-1 small fw-semibold"><?php echo Text::_('COM_BLAULICHT_MENU_KATEGORIEN'); ?></div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="<?php echo Route::_('index.php?option=com_blaulicht&view=wachen'); ?>"
                           class="card h-100 text-decoration-none border-0 bg-light p-3">
                            <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#0dcaf0" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12L12 3l9 9"/><path d="M9 21V12h6v9"/><path d="M3 12v9h18v-9"/></svg>
                            <div class="mt-1 small fw-semibold"><?php echo Text::_('COM_BLAULICHT_MENU_WACHEN'); ?></div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="<?php echo Route::_('index.php?option=com_blaulicht&view=alarmierungsarten'); ?>"
                           class="card h-100 text-decoration-none border-0 bg-light p-3">
                            <span class="icon-bell fs-1 text-secondary" aria-hidden="true"></span>
                            <div class="mt-1 small fw-semibold"><?php echo Text::_('COM_BLAULICHT_MENU_ALARMIERUNGSARTEN'); ?></div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="<?php echo Route::_('index.php?option=com_config&view=component&component=com_blaulicht'); ?>"
                           class="card h-100 text-decoration-none border-0 bg-light p-3">
                            <span class="icon-cog fs-1 text-dark" aria-hidden="true"></span>
                            <div class="mt-1 small fw-semibold"><?php echo Text::_('COM_BLAULICHT_DASHBOARD_OPTIONS'); ?></div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Hilfreiche Links -->
        <div class="card mb-3">
            <div class="card-header fw-bold">
                <span class="icon-info-circle me-2" aria-hidden="true"></span>
                <?php echo Text::_('COM_BLAULICHT_DASHBOARD_LINKS_TITLE'); ?>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-2">
                        <span class="icon-external-link me-1 text-primary" aria-hidden="true"></span>
                        <a href="https://www.blaulichtkomponente.de" target="_blank" rel="noopener noreferrer">
                            <?php echo Text::_('COM_BLAULICHT_DASHBOARD_LINK_WEBSITE'); ?>
                        </a>
                    </li>
                    <li class="mb-2">
                        <span class="icon-external-link me-1 text-primary" aria-hidden="true"></span>
                        <a href="https://www.blaulichtkomponente.de/support" target="_blank" rel="noopener noreferrer">
                            <?php echo Text::_('COM_BLAULICHT_DASHBOARD_LINK_FORUM'); ?>
                        </a>
                    </li>
                    <li class="mb-2">
                        <span class="icon-external-link me-1 text-primary" aria-hidden="true"></span>
                        <a href="https://www.blaulichtkomponente.de/dokumentation" target="_blank" rel="noopener noreferrer">
                            <?php echo Text::_('COM_BLAULICHT_DASHBOARD_LINK_DOCS'); ?>
                        </a>
                    </li>
                    <li>
                        <span class="icon-external-link me-1 text-primary" aria-hidden="true"></span>
                        <a href="https://www.blaulichtkomponente.de/changelog" target="_blank" rel="noopener noreferrer">
                            <?php echo Text::_('COM_BLAULICHT_DASHBOARD_LINK_CHANGELOG'); ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

    </div>

    <!-- Rechte Spalte: Logo + Version + Registrierung -->
    <div class="col-lg-4">

        <!-- Logo -->
        <div class="text-center mb-3 py-2">
            <img src="<?php echo \Joomla\CMS\Uri\Uri::root(); ?>media/com_blaulicht/images/blaulicht-logo-gestapelt.svg"
                 alt="Blaulicht Komponente"
                 style="max-width:180px;height:auto">
        </div>

        <!-- Versions-Info -->
        <div class="card mb-3">
            <div class="card-header fw-bold">
                <span class="icon-info-circle me-2" aria-hidden="true"></span>
                <?php echo Text::_('COM_BLAULICHT_DASHBOARD_VERSION_INFO'); ?>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted pe-3"><?php echo Text::_('COM_BLAULICHT_DASHBOARD_VERSION_INSTALLED'); ?></td>
                        <td>
                            <span class="badge bg-primary fs-6"><?php echo $version; ?></span>
                            <span class="badge bg-secondary ms-1"><?php echo $joomlaTarget; ?></span>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted pe-3"><?php echo Text::_('COM_BLAULICHT_DASHBOARD_RELEASE_DATE'); ?></td>
                        <td>2026-04</td>
                    </tr>
                    <tr>
                        <td class="text-muted pe-3"><?php echo Text::_('COM_BLAULICHT_DASHBOARD_AUTHOR'); ?></td>
                        <td>Alexander Dillinger</td>
                    </tr>
                    <tr>
                        <td class="text-muted pe-3"><?php echo Text::_('COM_BLAULICHT_DASHBOARD_LICENSE'); ?></td>
                        <td>GNU GPL v2</td>
                    </tr>
                    <tr>
                        <td class="text-muted pe-3"><?php echo Text::_('COM_BLAULICHT_DASHBOARD_COPYRIGHT'); ?></td>
                        <td>&copy; 2026 Alexander Dillinger</td>
                    </tr>
                </table>
            </div>
            <div class="card-footer">
                <a href="<?php echo Route::_('index.php?option=com_installer&view=update'); ?>"
                   class="btn btn-sm btn-outline-primary w-100">
                    <span class="icon-loop me-1" aria-hidden="true"></span>
                    <?php echo Text::_('COM_BLAULICHT_DASHBOARD_CHECK_UPDATES'); ?>
                </a>
            </div>
        </div>

        <!-- Registrierung CTA -->
        <div class="card border-warning mb-3">
            <div class="card-header bg-warning text-dark fw-bold">
                <span class="icon-star me-2" aria-hidden="true"></span>
                <?php echo Text::_('COM_BLAULICHT_DASHBOARD_REGISTER_TITLE'); ?>
            </div>
            <div class="card-body">
                <p class="small mb-3">
                    <?php echo Text::_('COM_BLAULICHT_DASHBOARD_REGISTER_DESC'); ?>
                </p>
                <ul class="list-unstyled small mb-3">
                    <li><span class="icon-check text-success me-1" aria-hidden="true"></span><?php echo Text::_('COM_BLAULICHT_DASHBOARD_REGISTER_BENEFIT_1'); ?></li>
                    <li><span class="icon-check text-success me-1" aria-hidden="true"></span><?php echo Text::_('COM_BLAULICHT_DASHBOARD_REGISTER_BENEFIT_2'); ?></li>
                    <li><span class="icon-check text-success me-1" aria-hidden="true"></span><?php echo Text::_('COM_BLAULICHT_DASHBOARD_REGISTER_BENEFIT_3'); ?></li>
                </ul>
                <a href="https://www.blaulichtkomponente.de/component/users/registration" target="_blank" rel="noopener noreferrer"
                   class="btn btn-warning w-100 fw-bold">
                    <?php echo Text::_('COM_BLAULICHT_DASHBOARD_REGISTER_BTN'); ?>
                </a>
            </div>
        </div>

    </div>

</div>
</div>
