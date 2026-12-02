<?php

namespace Tests\Support;

use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

/**
 * Gives every test fresh request-level CodeIgniter services and an empty session (D-113).
 *
 * Shared services (auth, settings, language, request, …) otherwise carry state from one
 * test to the next: a signed-in user, cached settings, the Arabic locale. With a fixed
 * file order that went unnoticed; parallel workers run files in other orders.
 */
final class ResetServicesExtension implements Extension
{
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $facade->registerSubscriber(new ResetServicesSubscriber());
    }
}
