<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


namespace Blaulicht\Component\Blaulicht\Administrator\Controller;

defined('_JEXEC') or die;

use Blaulicht\Component\Blaulicht\Administrator\Service\LicenseService;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;

class LicenseController extends BaseController
{
    public function check(): void
    {
        $app = Factory::getApplication();
        $key = trim((string) $app->getInput()->get('key', '', 'RAW'));

        $app->setHeader('Content-Type', 'application/json; charset=utf-8');
        $app->sendHeaders();

        if ($key === '') {
            echo json_encode(['valid' => false, 'message' => 'Kein Schlüssel übergeben. key=' . $key]);
            $app->close();
            return;
        }

        $info = LicenseService::validateKey($key);

        echo json_encode([
            'valid'          => $info->valid,
            'message'        => $info->message,
            'license_holder' => $info->licenseHolder,
            'domain'         => $info->domain,
            'expires_at'     => $info->expiresAt,
            'features'       => $info->features,
            'expired'        => $info->expired,
            'network_error'  => $info->networkError,
        ], JSON_UNESCAPED_UNICODE);

        $app->close();
    }
}
