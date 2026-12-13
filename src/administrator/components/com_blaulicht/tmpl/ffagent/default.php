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

/** @var \Blaulicht\Component\Blaulicht\Administrator\View\Ffagent\HtmlView $this */

$license = $this->license;

// ── Lizenz-Gate ──────────────────────────────────────────────────────────────
if (!$license->hasFeature('ffagent')) : ?>
<div class="container-fluid mt-3">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card border-warning text-center">
                <div class="card-header bg-warning text-dark fw-bold fs-5">
                    <span class="icon-lock me-2" aria-hidden="true"></span>
                    <?php echo Text::_('COM_BLAULICHT_LICENSE_FEATURE_LOCKED'); ?>
                </div>
                <div class="card-body py-4">
                    <p class="fs-5 mb-3"><?php echo Text::_('COM_BLAULICHT_FFAGENT_LICENSE_DESC'); ?></p>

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
endif; ?>

<div class="container-fluid mt-3">
    <div class="row justify-content-center">
        <div class="col-lg-7">

            <?php if ($this->queueCount > 0) : ?>
            <!-- Queue status: entries waiting to be processed -->
            <div class="alert alert-warning d-flex justify-content-between align-items-center mb-3">
                <div>
                    <span class="icon-list me-2" aria-hidden="true"></span>
                    <strong><?php echo Text::sprintf('COM_BLAULICHT_FFAGENT_QUEUE_STATUS', $this->queueCount); ?></strong>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?php echo Route::_('index.php?option=com_blaulicht&view=einsatz&layout=edit&id=0&ffagent=1'); ?>"
                       class="btn btn-warning btn-sm fw-bold">
                        <span class="icon-arrow-right me-1" aria-hidden="true"></span>
                        <?php echo Text::_('COM_BLAULICHT_FFAGENT_QUEUE_CONTINUE'); ?>
                    </a>
                    <a href="<?php echo Route::_('index.php?option=com_blaulicht&task=ffagent.reset'); ?>"
                       class="btn btn-outline-secondary btn-sm">
                        <?php echo Text::_('COM_BLAULICHT_FFAGENT_RESET_BTN'); ?>
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <div class="alert alert-info d-flex align-items-start gap-2">
                <span class="icon-info-circle fs-5 mt-1" aria-hidden="true"></span>
                <div><?php echo Text::_('COM_BLAULICHT_FFAGENT_UPLOAD_INFO'); ?></div>
            </div>

            <div class="card">
                <div class="card-header fw-bold">
                    <span class="icon-upload me-2" aria-hidden="true"></span>
                    <?php echo Text::_('COM_BLAULICHT_FFAGENT_UPLOAD_TITLE'); ?>
                </div>
                <div class="card-body">
                    <form action="<?php echo Route::_('index.php?option=com_blaulicht&task=ffagent.upload'); ?>"
                          method="post" enctype="multipart/form-data">
                        <?php echo HTMLHelper::_('form.token'); ?>

                        <div class="mb-3">
                            <label for="xmlfiles" class="form-label fw-semibold">
                                <?php echo Text::_('COM_BLAULICHT_FFAGENT_UPLOAD_TITLE'); ?>
                                <span class="text-muted fw-normal">(*.xml)</span>
                            </label>
                            <input type="file" name="xmlfiles[]" id="xmlfiles"
                                   class="form-control" accept=".xml" multiple required>
                        </div>

                        <button type="submit" class="btn btn-primary fw-bold">
                            <span class="icon-upload me-2" aria-hidden="true"></span>
                            <?php echo Text::_('COM_BLAULICHT_FFAGENT_UPLOAD_BTN'); ?>
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>
