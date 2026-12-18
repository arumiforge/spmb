<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use App\Platform\Settings\Contracts\PlatformSettings;
use App\Platform\Settings\Contracts\SettingScope;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Query\Builder;

/**
 * Platform settings (rewrite plan §5.1), in the `platform_settings` table of the central database. They are not put
 * in the shared cache: the cache store is prefixed per school while a school is current, so one write could not drop
 * every copy. The rows are read once per request (the store is bound `scoped`) and are few.
 */
final class DatabasePlatformSettings extends DatabaseSettings implements PlatformSettings
{
    public function __construct(
        SettingsCatalogue $catalogue,
        SettingCaster $caster,
        EnvironmentOverrides $environment,
        StringEncrypter $encrypter,
        Dispatcher $events,
        Container $container,
        private readonly ConnectionResolverInterface $database,
    ) {
        parent::__construct($catalogue, $caster, $environment, $encrypter, $events, $container);
    }

    public function scope(): SettingScope
    {
        return SettingScope::Platform;
    }

    protected function owner(): string
    {
        return 'platform';
    }

    protected function table(): Builder
    {
        return $this->database->connection('central')->table('platform_settings');
    }

    protected function loadRows(): array
    {
        return $this->readRows();
    }

    protected function rowsChanged(): void {}

    protected function schoolId(): ?string
    {
        return null;
    }
}
