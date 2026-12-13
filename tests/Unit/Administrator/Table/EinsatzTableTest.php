<?php

declare(strict_types=1);

namespace Blaulicht\Tests\Unit\Administrator\Table;

use Blaulicht\Component\Blaulicht\Administrator\Table\EinsatzTable;
use Joomla\Database\DatabaseDriver;
use PHPUnit\Framework\TestCase;

/**
 * Unit-Tests für EinsatzTable::check().
 *
 * Joomla-Abhängigkeiten (DatabaseDriver, Table-Basisklasse) werden über
 * tests/Stubs/JoomlaStubs.php bereitgestellt (geladen via bootstrap.php).
 * createStub() erzeugt eine konkrete Unterklasse des abstrakten DatabaseDriver-Stubs.
 */
class EinsatzTableTest extends TestCase
{
    /**
     * Prüft, ob die Klasse EinsatzTable existiert und autoloading korrekt funktioniert.
     */
    public function testClassExists(): void
    {
        self::assertTrue(
            class_exists(EinsatzTable::class),
            'EinsatzTable class must exist and be autoloadable'
        );
    }

    /**
     * Prüft, dass check() false zurückgibt, wenn titel leer ist.
     */
    public function testCheckFailsWithEmptyTitel(): void
    {
        $db    = $this->createStub(DatabaseDriver::class);
        $table = new EinsatzTable($db);

        $table->titel       = '';
        $table->datum_alarm = '2026-03-27 14:00:00';

        $result = $table->check();

        self::assertFalse(
            $result,
            'check() must return false when titel is empty'
        );

        self::assertNotEmpty(
            $table->getError(),
            'check() must set an error message when titel is empty'
        );
    }

    /**
     * Prüft, dass check() false zurückgibt, wenn datum_alarm leer ist.
     */
    public function testCheckFailsWithEmptyDatumAlarm(): void
    {
        $db    = $this->createStub(DatabaseDriver::class);
        $table = new EinsatzTable($db);

        $table->titel       = 'Testbrand';
        $table->datum_alarm = '';

        $result = $table->check();

        self::assertFalse(
            $result,
            'check() must return false when datum_alarm is empty'
        );

        self::assertNotEmpty(
            $table->getError(),
            'check() must set an error message when datum_alarm is empty'
        );
    }

    /**
     * Prüft, dass check() true zurückgibt, wenn alle Pflichtfelder gesetzt sind.
     */
    public function testCheckPassesWithValidData(): void
    {
        $db    = $this->createStub(DatabaseDriver::class);
        $table = new EinsatzTable($db);

        $table->titel       = 'Testbrand';
        $table->datum_alarm = '2026-03-27 14:00:00';

        $result = $table->check();

        self::assertTrue(
            $result,
            'check() must return true when titel and datum_alarm are set'
        );
    }
}
