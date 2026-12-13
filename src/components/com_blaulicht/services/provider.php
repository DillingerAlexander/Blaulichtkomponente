<?php

/**
 * @package     Blaulicht.Component.Blaulicht
 * @subpackage  com_blaulicht
 *
 * @copyright   Copyright (C) 2026 Alexander Dillinger. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

defined('_JEXEC') or die;

use Blaulicht\Component\Blaulicht\Administrator\Extension\BlaulichtComponent;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Extension\Service\Provider\RouterFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(
            new MVCFactory('\\Blaulicht\\Component\\Blaulicht')
        );

        $container->registerServiceProvider(
            new ComponentDispatcherFactory('\\Blaulicht\\Component\\Blaulicht')
        );

        $container->registerServiceProvider(
            new RouterFactory('\\Blaulicht\\Component\\Blaulicht')
        );

        $container->set(
            ComponentInterface::class,
            static function (Container $container): BlaulichtComponent {
                $component = new BlaulichtComponent(
                    $container->get(ComponentDispatcherFactoryInterface::class)
                );
                $component->setMVCFactory($container->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }
};
