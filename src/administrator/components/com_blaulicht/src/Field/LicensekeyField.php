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
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

class LicensekeyField extends TextField
{
    protected $type = 'Licensekey';

    protected function getInput(): string
    {
        $value     = htmlspecialchars((string) $this->value, ENT_QUOTES, 'UTF-8');
        $id        = $this->id;
        $name      = $this->name;
        $tokenName = Session::getFormToken();
        $checkUrl  = 'index.php?option=com_blaulicht&task=license.check&format=json&' . $tokenName . '=1';

        Factory::getDocument()->addScript(
            Uri::root() . 'media/com_blaulicht/js/licensecheck.js',
            ['version' => 'auto'],
            ['defer' => true]
        );

        return <<<HTML
<div class="input-group">
    <input type="text"
           id="{$id}_input"
           name="{$name}"
           class="form-control font-monospace"
           value="{$value}"
           placeholder="BLK-XXXX-XXXX-XXXX-XXXX"
           autocomplete="off">
    <button type="button"
            class="btn btn-outline-secondary"
            data-licensecheck="1"
            data-fieldid="{$id}_input"
            data-resultid="{$id}_result"
            data-url="{$checkUrl}">Schlüssel prüfen</button>
</div>
<div id="{$id}_result" class="mt-2" style="display:none;"></div>
HTML;
    }
}
