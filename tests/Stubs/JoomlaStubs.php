<?php

declare(strict_types=1);

/**
 * Minimale Joomla-Stub-Klassen für alle Unit-Tests ohne laufende Joomla-Instanz.
 *
 * Enthält:
 * - Joomla\Database\DatabaseDriver (abstrakt)
 * - Joomla\Database\ParameterType
 * - Joomla\Database\DatabaseQuery
 * - Joomla\CMS\Factory
 * - Joomla\CMS\Application\CMSApplicationInterface
 * - Joomla\CMS\MVC\Factory\MVCFactoryInterface
 * - Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface
 * - Joomla\CMS\Extension\ComponentInterface
 * - Joomla\CMS\Table\Table (abstrakt)
 * - Joomla\CMS\Form\Form
 * - Joomla\CMS\MVC\Model\BaseDatabaseModel
 * - Joomla\CMS\MVC\Model\AdminModel
 * - Joomla\CMS\MVC\Model\ListModel
 *
 * Alle Klassen/Interfaces sind Guards mit class_exists()/interface_exists(),
 * sodass spätere require_once-Aufrufe keine Doppeldeklarations-Fehler erzeugen.
 */

// ---------------------------------------------------------------------------
// Joomla\Database
// ---------------------------------------------------------------------------

namespace Joomla\Database {

    if (!class_exists(DatabaseDriver::class)) {
        abstract class DatabaseDriver
        {
            // Wird via PHPUnit createStub() konkretisiert
        }
    }

    if (!class_exists(DatabaseQuery::class)) {
        class DatabaseQuery
        {
            // Minimaler Stub
        }
    }

    if (!class_exists(ParameterType::class)) {
        class ParameterType
        {
            public const INTEGER = 'integer';
            public const STRING  = 'string';
            public const BOOLEAN = 'boolean';
            public const NULL    = 'null';
            public const LARGE_OBJECT = 'lob';
        }
    }
}

// ---------------------------------------------------------------------------
// Joomla\CMS
// ---------------------------------------------------------------------------

namespace Joomla\CMS {

    if (!class_exists(Factory::class)) {
        /**
         * Stub für Joomla\CMS\Factory.
         * Nur für Klassenladevorgänge — Methoden sollten in Tests nicht aufgerufen werden.
         */
        class Factory
        {
            public static function getDate(): object
            {
                return new class {
                    public function toSql(): string
                    {
                        return date('Y-m-d H:i:s');
                    }
                };
            }

            public static function getApplication(): ?object
            {
                return null;
            }
        }
    }
}

// ---------------------------------------------------------------------------
// Joomla\CMS\Application
// ---------------------------------------------------------------------------

namespace Joomla\CMS\Application {

    if (!interface_exists(CMSApplicationInterface::class)) {
        interface CMSApplicationInterface
        {
            /** @param mixed $default */
            public function getUserState(string $key, mixed $default = null): mixed;

            /** @param mixed $default */
            public function getUserStateFromRequest(
                string $key,
                string $request,
                mixed $default = null,
                string $type = 'none'
            ): mixed;
        }
    }
}

// ---------------------------------------------------------------------------
// Joomla\CMS\MVC\Factory
// ---------------------------------------------------------------------------

namespace Joomla\CMS\MVC\Factory {

    if (!interface_exists(MVCFactoryInterface::class)) {
        interface MVCFactoryInterface
        {
            public function getApplication(): ?\Joomla\CMS\Application\CMSApplicationInterface;
        }
    }
}

// ---------------------------------------------------------------------------
// Psr\Container
// ---------------------------------------------------------------------------

namespace Psr\Container {

    if (!interface_exists(ContainerInterface::class)) {
        interface ContainerInterface
        {
            public function get(string $id): mixed;
            public function has(string $id): bool;
        }
    }
}

// ---------------------------------------------------------------------------
// Joomla\CMS\Dispatcher
// ---------------------------------------------------------------------------

namespace Joomla\CMS\Dispatcher {

    if (!interface_exists(ComponentDispatcherFactoryInterface::class)) {
        interface ComponentDispatcherFactoryInterface
        {
        }
    }
}

// ---------------------------------------------------------------------------
// Joomla\CMS\Extension
// ---------------------------------------------------------------------------

namespace Joomla\CMS\Extension {

    if (!interface_exists(ComponentInterface::class)) {
        interface ComponentInterface
        {
        }
    }

    if (!interface_exists(BootableExtensionInterface::class)) {
        interface BootableExtensionInterface
        {
            public function boot(\Psr\Container\ContainerInterface $container): void;
        }
    }

    if (!class_exists(MVCComponent::class)) {
        use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;

        class MVCComponent implements ComponentInterface
        {
            public function __construct(
                protected ComponentDispatcherFactoryInterface $dispatcherFactory
            ) {
            }
        }
    }
}

// ---------------------------------------------------------------------------
// Joomla\CMS\HTML
// ---------------------------------------------------------------------------

namespace Joomla\CMS\HTML {

    if (!trait_exists(HTMLRegistryAwareTrait::class)) {
        trait HTMLRegistryAwareTrait
        {
            // Minimaler Stub-Trait
        }
    }
}

// ---------------------------------------------------------------------------
// Joomla\CMS\Form
// ---------------------------------------------------------------------------

namespace Joomla\CMS\Form {

    if (!class_exists(Form::class)) {
        class Form
        {
            // Minimaler Stub
        }
    }
}

// ---------------------------------------------------------------------------
// Joomla\CMS\Table
// ---------------------------------------------------------------------------

namespace Joomla\CMS\Table {

    if (!class_exists(Table::class)) {
        use Joomla\Database\DatabaseDriver;

        abstract class Table
        {
            /** @var string[] */
            private array $errors = [];

            protected string $_tbl     = '';
            protected string $_tbl_key = 'id';
            protected DatabaseDriver $_db;

            public function __construct(string $table, string $key, DatabaseDriver $db)
            {
                $this->_tbl     = $table;
                $this->_tbl_key = $key;
                $this->_db      = $db;
            }

            public function setColumnAlias(string $column, string $columnAlias): void
            {
                // Stub — kein Verhalten nötig für check()-Tests
            }

            public function setError(string $error): void
            {
                $this->errors[] = $error;
            }

            public function getError(): string
            {
                return end($this->errors) ?: '';
            }

            /**
             * Basis-Validierung: gibt immer true zurück.
             * Subklassen rufen parent::check() auf und ergänzen eigene Prüfungen.
             */
            public function check(): bool
            {
                return true;
            }
        }
    }
}

// ---------------------------------------------------------------------------
// Joomla\CMS\MVC\Model
// ---------------------------------------------------------------------------

namespace Joomla\CMS\MVC\Model {

    if (!class_exists(BaseDatabaseModel::class)) {
        use Joomla\CMS\MVC\Factory\MVCFactoryInterface;

        abstract class BaseDatabaseModel
        {
            protected ?MVCFactoryInterface $mvcFactory = null;

            /** @var array<string, mixed> */
            protected array $state = [];

            /** @param array<string, mixed> $config */
            public function __construct(
                array $config = [],
                ?MVCFactoryInterface $factory = null
            ) {
                $this->mvcFactory = $factory;
            }

            public function getMVCFactory(): ?MVCFactoryInterface
            {
                return $this->mvcFactory;
            }

            /** @param mixed $default */
            public function getState(string $property = '', mixed $default = null): mixed
            {
                if ($property === '') {
                    return (object) $this->state;
                }

                return $this->state[$property] ?? $default;
            }

            /** @param mixed $value */
            public function setState(string $property, mixed $value): void
            {
                $this->state[$property] = $value;
            }

            protected function getDatabase(): \Joomla\Database\DatabaseDriver
            {
                throw new \RuntimeException(
                    'getDatabase() not available in unit test stubs'
                );
            }
        }
    }

    if (!class_exists(AdminModel::class)) {
        use Joomla\CMS\Form\Form;
        use Joomla\CMS\Table\Table;

        abstract class AdminModel extends BaseDatabaseModel
        {
            abstract public function getTable(
                string $name = '',
                string $prefix = '',
                array $options = []
            ): Table;

            /** @param array<string, mixed> $data */
            abstract public function getForm(
                array $data = [],
                bool $loadData = true
            ): Form|bool;

            protected function loadForm(
                string $name,
                string $source,
                array $options = []
            ): Form|bool {
                return false;
            }
        }
    }

    if (!class_exists(ListModel::class)) {

        abstract class ListModel extends BaseDatabaseModel
        {
            protected string $context = '';

            /** @param array<string, mixed> $config */
            public function __construct(array $config = [])
            {
                parent::__construct($config);
            }

            protected function populateState(
                string $ordering = '',
                string $direction = ''
            ): void {
                if ($ordering !== '') {
                    $this->setState('list.ordering', $ordering);
                }

                if ($direction !== '') {
                    $this->setState('list.direction', $direction);
                }
            }
        }
    }
}
