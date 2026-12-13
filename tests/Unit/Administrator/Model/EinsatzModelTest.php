<?php

declare(strict_types=1);

namespace Blaulicht\Tests\Unit\Administrator\Model;

use Blaulicht\Component\Blaulicht\Administrator\Model\EinsatzModel;
use PHPUnit\Framework\TestCase;

/**
 * Unit-Tests für EinsatzModel.
 *
 * Da EinsatzModel von Joomla AdminModel erbt, werden alle Joomla-Abhängigkeiten
 * nicht direkt instanziiert — nur klassenbasierte Smoke-Tests und Eigenschaftsprüfungen.
 */
class EinsatzModelTest extends TestCase
{
    /**
     * Prüft, ob die Klasse EinsatzModel existiert und autoloading korrekt funktioniert.
     */
    public function testClassExists(): void
    {
        self::assertTrue(
            class_exists(EinsatzModel::class),
            'EinsatzModel class must exist and be autoloadable'
        );
    }

    /**
     * Prüft, dass der typeAlias den erwarteten Wert 'com_blaulicht.einsatz' hat.
     *
     * Da EinsatzModel Joomla-Abhängigkeiten im Konstruktor benötigt,
     * wird der typeAlias direkt über Reflection geprüft.
     *
     * @runInSeparateProcess
     */
    public function testTypeAliasIsCorrect(): void
    {
        $reflection  = new \ReflectionClass(EinsatzModel::class);
        $defaults    = $reflection->getDefaultProperties();

        self::assertArrayHasKey(
            'typeAlias',
            $defaults,
            'EinsatzModel must declare a typeAlias property'
        );

        self::assertSame(
            'com_blaulicht.einsatz',
            $defaults['typeAlias'],
            'typeAlias must be "com_blaulicht.einsatz"'
        );
    }

    /**
     * Prüft, dass getTable() die Signatur mit korrekten Standardwerten deklariert.
     *
     * Da eine echte Instanz Joomla-Bootstrap erfordert, wird nur die
     * Methodensignatur via Reflection geprüft.
     */
    public function testGetTableMethodHasCorrectDefaultParameters(): void
    {
        $reflection = new \ReflectionClass(EinsatzModel::class);

        self::assertTrue(
            $reflection->hasMethod('getTable'),
            'EinsatzModel must have a getTable() method'
        );

        $method     = $reflection->getMethod('getTable');
        $parameters = $method->getParameters();

        self::assertGreaterThanOrEqual(
            1,
            count($parameters),
            'getTable() must have at least one parameter'
        );

        // Erster Parameter: $name, Standardwert 'Einsatz'
        self::assertTrue(
            $parameters[0]->isDefaultValueAvailable(),
            'First parameter of getTable() must have a default value'
        );

        self::assertSame(
            'Einsatz',
            $parameters[0]->getDefaultValue(),
            'Default table name must be "Einsatz"'
        );

        // Zweiter Parameter: $prefix, Standardwert 'Administrator'
        self::assertTrue(
            $parameters[1]->isDefaultValueAvailable(),
            'Second parameter of getTable() must have a default value'
        );

        self::assertSame(
            'Administrator',
            $parameters[1]->getDefaultValue(),
            'Default table prefix must be "Administrator"'
        );
    }
}
