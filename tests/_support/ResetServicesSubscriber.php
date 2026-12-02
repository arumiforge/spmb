<?php

namespace Tests\Support;

use Config\Services;
use PHPUnit\Event\Test\PreparationStarted;
use PHPUnit\Event\Test\PreparationStartedSubscriber;

/**
 * Runs before each test's setUp(): see ResetServicesExtension.
 */
final class ResetServicesSubscriber implements PreparationStartedSubscriber
{
    /**
     * Services that hold per-request or per-user state. The autoloader, file locator and
     * command list stay: rebuilding them loads module commands twice.
     */
    private const SERVICES = ['auth', 'settings', 'language', 'request', 'response', 'session', 'validation', 'renderer'];

    public function notify(PreparationStarted $event): void
    {
        foreach (self::SERVICES as $name) {
            Services::resetSingle($name);
        }
        $_SESSION = [];
    }
}
