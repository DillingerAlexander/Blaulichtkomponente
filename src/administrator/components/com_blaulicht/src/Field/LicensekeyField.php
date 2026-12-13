<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\TextField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;

/**
 * Eingabefeld für den Lizenzschlüssel mit Button zur Live-Prüfung.
 * Wird in den Komponenten-Optionen (com_config) angezeigt.
 */
class LicensekeyField extends TextField
{
    protected $type = 'Licensekey';

    /** Sprachschlüssel, die licensecheck.js über Joomla.Text verwendet */
    private const JS_STRINGS = [
        'COM_BLAULICHT_LICENSE_CHECK_BTN',
        'COM_BLAULICHT_LICENSE_CHECK_RUNNING',
        'COM_BLAULICHT_LICENSE_CHECK_EMPTY',
        'COM_BLAULICHT_LICENSE_CHECK_NETWORK',
        'COM_BLAULICHT_LICENSE_CHECK_VALID',
        'COM_BLAULICHT_LICENSE_CHECK_INVALID',
        'COM_BLAULICHT_LICENSE_CHECK_REQUEST_ERROR',
        'COM_BLAULICHT_LICENSE_CHECK_DOMAIN',
        'COM_BLAULICHT_LICENSE_CHECK_VALID_UNTIL',
    ];

    protected function getInput(): string
    {
        $this->loadAssets();

        $esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

        $value       = $esc((string) $this->value);
        $id          = $esc($this->id);
        $name        = $esc($this->name);
        $placeholder = $esc(Text::_('COM_BLAULICHT_CONFIG_LICENSE_KEY_PLACEHOLDER'));
        $buttonText  = $esc(Text::_('COM_BLAULICHT_LICENSE_CHECK_BTN'));
        $checkUrl    = $esc(
            'index.php?option=com_blaulicht&task=license.check&format=json&' . Session::getFormToken() . '=1'
        );

        return <<<HTML
<div class="input-group">
    <input type="text"
           id="{$id}_input"
           name="{$name}"
           class="form-control font-monospace"
           value="{$value}"
           placeholder="{$placeholder}"
           autocomplete="off">
    <button type="button"
            class="btn btn-outline-secondary"
            data-licensecheck="1"
            data-fieldid="{$id}_input"
            data-resultid="{$id}_result"
            data-url="{$checkUrl}">{$buttonText}</button>
</div>
<div id="{$id}_result" class="mt-2 d-none" role="status"></div>
HTML;
    }

    /**
     * Bindet licensecheck.js über den Web Asset Manager ein. Das Feld wird in
     * com_config angezeigt, daher muss die Asset-Datei von com_blaulicht
     * ausdrücklich registriert werden.
     */
    private function loadAssets(): void
    {
        $document = Factory::getApplication()->getDocument();
        $wa       = $document->getWebAssetManager();

        $wa->getRegistry()->addExtensionRegistryFile('com_blaulicht');
        $wa->useScript('com_blaulicht.licensecheck');

        foreach (self::JS_STRINGS as $key) {
            Text::script($key);
        }
    }
}
