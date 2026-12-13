<?php
declare(strict_types=1);

// Minimal Joomla-Konstanten für Unit-Tests
define('_JEXEC', 1);
define('JPATH_BASE', __DIR__ . '/../src/administrator/components/com_blaulicht');
define('JPATH_ROOT', __DIR__ . '/..');

require_once __DIR__ . '/../vendor/autoload.php';

// Joomla-Stub-Klassen laden (DatabaseDriver, Factory, Table, MVC-Models).
// Muss VOR dem ersten class_exists()-Aufruf auf Joomla-Klassen geschehen,
// da PHP bei `extends` die Elternklasse sofort auflöst.
require_once __DIR__ . '/Stubs/JoomlaStubs.php';
