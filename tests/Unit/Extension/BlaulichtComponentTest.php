<?php
declare(strict_types=1);

namespace Blaulicht\Tests\Unit\Extension;

use Blaulicht\Component\Blaulicht\Administrator\Extension\BlaulichtComponent;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use PHPUnit\Framework\TestCase;

/**
 * Smoke-Test: Prüft ob die Komponenten-Extension-Klasse korrekt instanziierbar ist.
 */
class BlaulichtComponentTest extends TestCase
{
    public function testClassExists(): void
    {
        self::assertTrue(
            class_exists(BlaulichtComponent::class),
            'BlaulichtComponent class must exist'
        );
    }

    public function testInstantiation(): void
    {
        $dispatcherFactory = $this->createStub(ComponentDispatcherFactoryInterface::class);
        $component         = new BlaulichtComponent($dispatcherFactory);

        self::assertInstanceOf(BlaulichtComponent::class, $component);
    }
}
