<?php

declare(strict_types=1);

namespace Blaulicht\Tests\Unit\Administrator\Model;

use Blaulicht\Component\Blaulicht\Administrator\Model\EinsaetzeModel;
use PHPUnit\Framework\TestCase;

/**
 * Unit-Tests für EinsaetzeModel.
 *
 * Da EinsaetzeModel von Joomla ListModel erbt, werden Joomla-Abhängigkeiten
 * nicht direkt instanziiert. Tests prüfen Klasseneigenschaften und Defaults
 * via Reflection ohne laufende Joomla-Instanz.
 */
class EinsaetzeModelTest extends TestCase
{
    /**
     * Prüft, ob die Klasse EinsaetzeModel existiert und autoloading korrekt funktioniert.
     */
    public function testClassExists(): void
    {
        self::assertTrue(
            class_exists(EinsaetzeModel::class),
            'EinsaetzeModel class must exist and be autoloadable'
        );
    }

    /**
     * Prüft, dass filter_fields die erwarteten Felder enthält.
     *
     * Der Konstruktor von EinsaetzeModel setzt filter_fields, bevor parent::__construct()
     * aufgerufen wird. Da der Parent (ListModel) Joomla-Abhängigkeiten hat, wird
     * die Logik via Reflection auf den Quellcode geprüft.
     *
     * Erwartete Felder: ['id', 'a.titel', 'a.datum_alarm', 'a.state', 'a.einsatzart_id']
     */
    public function testFilterFieldsContainExpectedKeys(): void
    {
        $reflection  = new \ReflectionClass(EinsaetzeModel::class);
        $constructor = $reflection->getConstructor();

        self::assertNotNull(
            $constructor,
            'EinsaetzeModel must have a constructor'
        );

        // Quellcode des Konstruktors lesen und erwartete Felder prüfen
        $filename   = $reflection->getFileName();
        self::assertNotFalse($filename, 'EinsaetzeModel source file must be readable');

        $source = file_get_contents($filename);
        self::assertNotFalse($source, 'EinsaetzeModel source must be readable');

        $expectedFields = [
            'id',
            'a.titel',
            'a.datum_alarm',
            'a.state',
            'a.einsatzart_id',
        ];

        foreach ($expectedFields as $field) {
            self::assertStringContainsString(
                $field,
                $source,
                sprintf('filter_fields must contain "%s"', $field)
            );
        }
    }

    /**
     * Prüft, dass populateState() 'a.datum_alarm' als Standard-Sortierfeld verwendet.
     */
    public function testDefaultOrderingIsDatumAlarm(): void
    {
        $reflection = new \ReflectionClass(EinsaetzeModel::class);

        self::assertTrue(
            $reflection->hasMethod('populateState'),
            'EinsaetzeModel must override populateState()'
        );

        $method     = $reflection->getMethod('populateState');
        $parameters = $method->getParameters();

        self::assertGreaterThanOrEqual(
            1,
            count($parameters),
            'populateState() must have at least one parameter'
        );

        // Erster Parameter: $ordering, Standardwert 'a.datum_alarm'
        self::assertTrue(
            $parameters[0]->isDefaultValueAvailable(),
            'First parameter of populateState() must have a default value'
        );

        self::assertSame(
            'a.datum_alarm',
            $parameters[0]->getDefaultValue(),
            'Default ordering must be "a.datum_alarm"'
        );

        // Zweiter Parameter: $direction, Standardwert 'DESC'
        self::assertTrue(
            $parameters[1]->isDefaultValueAvailable(),
            'Second parameter of populateState() must have a default value'
        );

        self::assertSame(
            'DESC',
            $parameters[1]->getDefaultValue(),
            'Default sort direction must be "DESC"'
        );
    }
}
