<?php

declare(strict_types=1);

/**
 * @package     Blaulicht\Component\Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

/**
 * Installer-Skript für com_blaulicht.
 *
 * Bis 1.0.2 hießen die SQL-Updates "1.x.x.mysql.utf8.sql". Joomla liest die
 * Schema-Version aus dem Dateinamen und hat dadurch "1.4.0.mysql.utf8"
 * gespeichert — jedes spätere Update mit kleinerer Nummer würde übersprungen.
 * Seit 1.0.3 heißen die Dateien "x.y.z.sql". Die alten Dateien müssen vor dem
 * Schema-Abgleich gelöscht werden, sonst gilt weiterhin "1.4.0…" als neueste.
 */
return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            InstallerScriptInterface::class,
            new class () implements InstallerScriptInterface {
                public function install(InstallerAdapter $adapter): bool
                {
                    return true;
                }

                public function update(InstallerAdapter $adapter): bool
                {
                    return true;
                }

                public function uninstall(InstallerAdapter $adapter): bool
                {
                    return true;
                }

                public function preflight(string $type, InstallerAdapter $adapter): bool
                {
                    if ($type === 'update') {
                        $this->removeLegacySchemaFiles();
                    }

                    return true;
                }

                public function postflight(string $type, InstallerAdapter $adapter): bool
                {
                    return true;
                }

                private function removeLegacySchemaFiles(): void
                {
                    $dir = JPATH_ADMINISTRATOR . '/components/com_blaulicht/sql/updates';

                    foreach (glob($dir . '/*.mysql.utf8.sql') ?: [] as $file) {
                        if (is_file($file)) {
                            unlink($file);
                        }
                    }
                }
            }
        );
    }
};
