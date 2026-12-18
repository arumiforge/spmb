<?php

declare(strict_types=1);

use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Settings\Contracts\PlatformSettings;
use App\Platform\Settings\Contracts\SettingScope;
use App\Platform\Settings\Contracts\SettingSource;
use App\Platform\Settings\Events\SettingChanged;
use App\Platform\Settings\Exceptions\SettingIsReadOnly;
use App\Platform\Settings\Exceptions\UnknownSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

function platformSettings(): PlatformSettings
{
    return resolve(PlatformSettings::class);
}

/**
 * @return object{key: string, value: string|null, encrypted: bool, updated_by: string|null}|null
 */
function platformSettingRow(string $key): ?object
{
    /** @var object{key: string, value: string|null, encrypted: bool, updated_by: string|null}|null */
    return DB::connection('central')->table('platform_settings')->where('key', $key)->first();
}

beforeEach(function (): void {
    Event::fake([SettingChanged::class]);
});

it('answers with the catalogue default when nothing is stored', function (): void {
    $value = platformSettings()->value('platform.subscription.trial_days');

    expect($value->value)->toBe(30)
        ->and($value->source)->toBe(SettingSource::Default)
        ->and($value->isReadOnly())->toBeFalse()
        ->and(platformSettings()->has('platform.subscription.trial_days'))->toBeFalse()
        ->and(platformSettings()->scope())->toBe(SettingScope::Platform)
        ->and(platformSettings()->get('platform.identity.name', 'Cadangan'))->toBe('Cadangan');
});

it('stores a value, records the actor and announces the change', function (): void {
    $actor = AuditActor::platformUser(7, 'Admin Platform');
    platformSettings()->set('platform.subscription.trial_days', '45', $actor);

    $settings = platformSettings();
    expect($settings->get('platform.subscription.trial_days'))->toBe(45)
        ->and($settings->value('platform.subscription.trial_days')->source)->toBe(SettingSource::Stored)
        ->and($settings->has('platform.subscription.trial_days'))->toBeTrue();

    $row = platformSettingRow('platform.subscription.trial_days');
    expect($row?->encrypted)->toBeFalse()
        ->and(json_decode((string) $row?->updated_by, true))->toEqual($actor->toArray());

    Event::assertDispatched(fn (SettingChanged $event): bool => $event->scope === SettingScope::Platform
        && $event->key === 'platform.subscription.trial_days'
        && $event->old === 30
        && $event->new === 45
        && $event->actor === $actor
        && $event->schoolId === null);
});

it('takes the actor from the audit actor resolver', function (): void {
    platformSettings()->set('platform.identity.name', 'Penyedia Layanan');
    $current = resolve(AuditActorResolver::class)->current()->toArray();
    Event::assertDispatched(fn (SettingChanged $event): bool => $event->actor->toArray() === $current);

    $actor = AuditActor::platformUser(3);
    app()->instance(AuditActorResolver::class, new readonly class($actor) implements AuditActorResolver
    {
        public function __construct(private AuditActor $actor) {}

        public function current(): AuditActor
        {
            return $this->actor;
        }

        public function actingAs(AuditActor $actor, callable $callback): mixed
        {
            return $callback();
        }
    });

    platformSettings()->set('platform.identity.name', 'Penyedia Baru');
    Event::assertDispatched(fn (SettingChanged $event): bool => $event->actor === $actor);
});

it('does not announce a value that did not change', function (): void {
    platformSettings()->set('platform.support.max_grant_days', 5);
    platformSettings()->set('platform.support.max_grant_days', '5');
    platformSettings()->set('platform.identity.bank_accounts', [['bank' => 'Bank', 'number' => '123']]);
    platformSettings()->set('platform.identity.bank_accounts', [['number' => '123', 'bank' => 'Bank']]);

    Event::assertDispatchedTimes(SettingChanged::class, 2);
});

it('forgets a stored value and falls back to the default', function (): void {
    platformSettings()->set('platform.support.max_grant_days', 3);
    platformSettings()->forget('platform.support.max_grant_days');
    platformSettings()->forget('platform.support.max_grant_days');

    expect(platformSettings()->value('platform.support.max_grant_days')->source)->toBe(SettingSource::Default)
        ->and(platformSettingRow('platform.support.max_grant_days'))->toBeNull();

    Event::assertDispatchedTimes(SettingChanged::class, 2);
    Event::assertDispatched(fn (SettingChanged $event): bool => $event->old === 3 && $event->new === 7);
});

it('encrypts secrets at rest and masks them for display and the audit log', function (): void {
    platformSettings()->set('platform.mail.password', 'sandi-rahasia-1234');

    $row = platformSettingRow('platform.mail.password');
    expect($row?->encrypted)->toBeTrue()
        ->and((string) $row?->value)->not->toContain('sandi-rahasia')
        ->and(json_decode(Crypt::decryptString((string) json_decode((string) $row?->value)), true))->toBe('sandi-rahasia-1234');

    $value = platformSettings()->value('platform.mail.password');
    expect($value->value)->toBe('sandi-rahasia-1234')
        ->and($value->masked)->not->toContain('sandi')
        ->and($value->masked)->toEndWith('1234');

    Event::assertDispatched(fn (SettingChanged $event): bool => $event->old === null
        && is_string($event->new) && ! str_contains($event->new, 'sandi') && str_ends_with($event->new, '1234'));
});

it('lets environment variables win and refuses to change them', function (): void {
    config(['spmb-settings.env.MAIL_HOST' => 'smtp.server.test', 'spmb-settings.env.MAIL_PORT' => '2525']);

    $host = platformSettings()->value('platform.mail.host');
    expect($host->value)->toBe('smtp.server.test')
        ->and($host->source)->toBe(SettingSource::Env)
        ->and($host->isReadOnly())->toBeTrue()
        ->and(platformSettings()->get('platform.mail.port'))->toBe(2525);

    try {
        platformSettings()->set('platform.mail.host', 'lain.test');
        $this->fail('The setting must be read only.');
    } catch (SettingIsReadOnly $exception) {
        expect($exception->errors())->toBe(['platform.mail.host' => [SettingIsReadOnly::MESSAGE]])
            ->and(SettingIsReadOnly::MESSAGE)->toStartWith('Diatur oleh server');
    }

    expect(fn () => platformSettings()->forget('platform.mail.host'))->toThrow(SettingIsReadOnly::class);
    Event::assertNotDispatched(SettingChanged::class);
});

it('treats an empty environment variable as unset', function (): void {
    config(['spmb-settings.env.MAIL_HOST' => '']);
    platformSettings()->set('platform.mail.host', 'smtp.contoh.test');

    expect(platformSettings()->value('platform.mail.host')->source)->toBe(SettingSource::Stored);
});

it('keeps server-only settings out of the database', function (): void {
    expect(platformSettings()->value('platform.cloudflare.token')->source)->toBe(SettingSource::Default);

    platformSettings()->set('platform.cloudflare.token', 'abc');
})->throws(SettingIsReadOnly::class);

it('masks secrets that come from the environment', function (): void {
    config(['spmb-settings.env.CLOUDFLARE_API_TOKEN' => 'cf-token-abcdef-9876']);

    $value = platformSettings()->value('platform.cloudflare.token');

    expect($value->value)->toBe('cf-token-abcdef-9876')
        ->and($value->masked)->toEndWith('9876')
        ->and($value->masked)->not->toContain('abcdef');
});

it('rejects invalid values with the message under the key', function (): void {
    try {
        platformSettings()->set('platform.mail.from_address', 'bukan-email');
        $this->fail('Validation must fail.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe(['platform.mail.from_address']);
    }

    Event::assertNotDispatched(SettingChanged::class);
});

it('refuses unknown keys and school keys', function (string $key): void {
    platformSettings()->value($key);
})->with(['platform.nope', 'school.identity.name'])->throws(UnknownSetting::class);

it('lists every platform setting', function (): void {
    $all = platformSettings()->all();

    expect($all)->toHaveKey('platform.mail.host')
        ->and($all)->not->toHaveKey('school.identity.name');
});
