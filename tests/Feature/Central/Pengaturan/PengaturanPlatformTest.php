<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\CentralAuditLog;
use App\Platform\Settings\Contracts\PlatformSettings;
use App\Platform\Settings\Contracts\SettingScope;
use App\Platform\Settings\SettingsCatalogue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * "Pengaturan platform" (`/pengaturan-platform`): the `platform.*` settings of the catalogue for Platform Admins,
 * one form per group; secrets write-only, keys set by the server read-only, every change audited without secrets.
 */
beforeEach(function (): void {
    $this->withoutVite();
    // No environment overrides unless a test sets one (phpunit.xml sets MAIL_MAILER).
    config(['spmb-settings.env' => []]);
    $this->admin = PlatformUser::factory()->twoFactor()->create();
});

/**
 * @param  array<string, mixed>  $data
 */
function savePlatformSettings(mixed $test, string $group, array $data): TestResponse
{
    return $test->actingAs($test->admin, 'platform')
        ->from('http://localhost/pengaturan-platform')
        ->put('http://localhost/pengaturan-platform/'.$group, $data);
}

/**
 * @param  list<array<string, mixed>>  $groups
 * @return array<string, mixed>
 */
function platformField(array $groups, string $key): array
{
    foreach ($groups as $group) {
        foreach ($group['fields'] as $field) {
            if ($field['key'] === $key) {
                return $field;
            }
        }
    }

    throw new RuntimeException('No field '.$key);
}

it('shows every platform key of the catalogue, grouped, to a Platform Admin', function (): void {
    $platformKeys = array_keys(resolve(SettingsCatalogue::class)->forScope(SettingScope::Platform));

    $this->actingAs($this->admin, 'platform')->get('http://localhost/pengaturan-platform')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Pengaturan')
            ->where('title', 'Pengaturan platform')
            ->where('groups', function (Collection $props) use ($platformKeys): bool {
                $groups = $props->toArray();

                return array_column($groups, 'id') === ['identity', 'subscription', 'support', 'ai', 'mail', 'whatsapp', 'cloudflare', 'storage', 'turnstile', 'pdf', 'backup', 'locale']
                    && collect($groups)->flatMap(fn (array $group): array => array_column($group['fields'], 'key'))->all() === $platformKeys
                    && $groups[0]['title'] === 'Identitas usaha'
                    && platformField($groups, 'platform.subscription.trial_days')['value'] === '30'
                    && platformField($groups, 'platform.subscription.reminder_days')['value'] === '30, 14, 7, 3, 1'
                    && platformField($groups, 'platform.subscription.hold_during_open_wave')['value'] === true
                    && platformField($groups, 'platform.identity.bank_accounts')['value'] === '[]'
                    && platformField($groups, 'platform.cloudflare.token')['locked'] === 'server'
                    && platformField($groups, 'platform.backup.stanza')['locked'] === 'server'
                    && platformField($groups, 'platform.mail.host')['locked'] === null;
            }));
});

it('never sends a secret value or a server-only value to the browser', function (): void {
    resolve(PlatformSettings::class)->set('platform.mail.password', 'sandi-email-rahasia-9876');
    resolve(PlatformSettings::class)->set('platform.ai.providers', [['driver' => 'anthropic', 'model' => 'm', 'key' => 'kunci-ai-rahasia-5555']]);
    config(['spmb-settings.env' => [
        'TURNSTILE_SECRET_KEY' => 'turnstile-rahasia-4321',
        'BACKUP_PGBACKREST_STANZA' => 'stanza-rahasia-1111',
        'MAIL_HOST' => 'smtp.contoh.id',
    ]]);

    $response = $this->actingAs($this->admin, 'platform')->get('http://localhost/pengaturan-platform')->assertOk();

    foreach (['sandi-email-rahasia-9876', '9876', 'kunci-ai-rahasia-5555', 'turnstile-rahasia-4321', 'stanza-rahasia-1111'] as $secret) {
        $response->assertDontSee($secret, false);
    }

    $response->assertInertia(fn (Assert $page): Assert => $page->where('groups', function ($groups): bool {
        $groups = collect($groups)->toArray();
        $password = platformField($groups, 'platform.mail.password');
        $turnstile = platformField($groups, 'platform.turnstile.secret_key');
        $stanza = platformField($groups, 'platform.backup.stanza');
        $host = platformField($groups, 'platform.mail.host');

        return $password['value'] === null && $password['filled'] === true && $password['secret'] === true
            && platformField($groups, 'platform.ai.providers')['value'] === null
            && $turnstile['value'] === null && $turnstile['locked'] === 'env' && $turnstile['filled'] === true
            && $stanza['value'] === null && $stanza['filled'] === true
            && platformField($groups, 'platform.backup.bucket')['filled'] === false
            && $host['locked'] === 'env' && $host['value'] === 'smtp.contoh.id' && $host['env'] === 'MAIL_HOST'
            && platformField($groups, 'platform.whatsapp.fonnte_token')['filled'] === false;
    }));
});

it('saves a group, stores only what changed and audits each change', function (): void {
    savePlatformSettings($this, 'subscription', ['values' => [
        'trial_days' => '45',
        'grace_days' => '14',
        'read_only_days' => '30',
        'archive_after_days' => '180',
        'reminder_days' => '14, 7, 1',
        'hold_during_open_wave' => false,
    ]])->assertRedirect('/pengaturan-platform')->assertSessionHasNoErrors();

    $settings = resolve(PlatformSettings::class);

    expect($settings->get('platform.subscription.trial_days'))->toBe(45)
        ->and($settings->get('platform.subscription.reminder_days'))->toBe([14, 7, 1])
        ->and($settings->get('platform.subscription.hold_during_open_wave'))->toBeFalse()
        ->and($settings->has('platform.subscription.grace_days'))->toBeFalse()
        ->and(DB::connection('central')->table('platform_settings')->count())->toBe(3);

    $logs = CentralAuditLog::query()->where('auditable_type', 'setting')->orderBy('id')->get();

    expect($logs->pluck('auditable_id')->all())->toBe([
        'platform.subscription.trial_days',
        'platform.subscription.reminder_days',
        'platform.subscription.hold_during_open_wave',
    ])
        ->and($logs->first()?->event)->toBe(AuditEvent::SettingChanged)
        ->and($logs->first()?->new_values)->toBe(['platform.subscription.trial_days' => 45])
        ->and($logs->first()?->actor_id)->toBe((string) $this->admin->id);
});

it('flashes that nothing changed when the values are the same', function (): void {
    $response = savePlatformSettings($this, 'support', ['values' => ['max_grant_days' => '7', 'handover_seconds' => '60']])
        ->assertRedirect('/pengaturan-platform');

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Tidak ada yang berubah di Akses bantuan.');

    expect(DB::connection('central')->table('platform_settings')->count())->toBe(0);
});

it('replaces, keeps and clears a secret and never writes it to the audit log', function (): void {
    $response = savePlatformSettings($this, 'whatsapp', ['values' => ['driver' => 'fonnte', 'fonnte_token' => 'token-fonnte-rahasia-7777', 'device' => '081234567890']])
        ->assertSessionHasNoErrors();

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Pengaturan WhatsApp disimpan.');

    $settings = resolve(PlatformSettings::class);
    expect($settings->get('platform.whatsapp.fonnte_token'))->toBe('token-fonnte-rahasia-7777');

    $row = DB::connection('central')->table('platform_settings')->where('key', 'platform.whatsapp.fonnte_token')->first();
    expect($row?->encrypted)->toBeTrue()
        ->and((string) $row?->value)->not->toContain('token-fonnte-rahasia');

    // An empty secret keeps the stored value.
    savePlatformSettings($this, 'whatsapp', ['values' => ['driver' => 'fonnte', 'fonnte_token' => '', 'device' => '081234567890']])
        ->assertSessionHasNoErrors();
    expect(resolve(PlatformSettings::class)->get('platform.whatsapp.fonnte_token'))->toBe('token-fonnte-rahasia-7777');

    savePlatformSettings($this, 'whatsapp', ['values' => ['driver' => 'fonnte', 'device' => '081234567890'], 'clear' => ['fonnte_token' => true]])
        ->assertSessionHasNoErrors();
    expect(resolve(PlatformSettings::class)->has('platform.whatsapp.fonnte_token'))->toBeFalse();

    $audit = CentralAuditLog::query()->where('auditable_id', 'platform.whatsapp.fonnte_token')->get();
    expect($audit)->toHaveCount(2)
        ->and(json_encode($audit->map->only(['old_values', 'new_values'])->all()))->not->toContain('token-fonnte-rahasia');
});

it('stores JSON settings and refuses JSON that cannot be read', function (): void {
    savePlatformSettings($this, 'identity', ['values' => ['bank_accounts' => '[{"bank": "BSI", "number": "123"}']])
        ->assertSessionHasErrors(['values.bank_accounts' => 'Rekening bank harus berupa JSON yang benar.']);

    savePlatformSettings($this, 'identity', ['values' => ['name' => 'Usaha Contoh', 'bank_accounts' => '[{"bank": "BSI", "number": "123"}]']])
        ->assertSessionHasNoErrors();

    expect(resolve(PlatformSettings::class)->get('platform.identity.bank_accounts'))->toBe([['bank' => 'BSI', 'number' => '123']])
        ->and(resolve(PlatformSettings::class)->get('platform.identity.name'))->toBe('Usaha Contoh');
});

it('checks each value by its type and saves nothing when one is wrong', function (): void {
    savePlatformSettings($this, 'subscription', ['values' => ['trial_days' => 'tiga puluh', 'grace_days' => '400', 'reminder_days' => '7, x']])
        ->assertSessionHasErrors(['values.trial_days', 'values.grace_days', 'values.reminder_days']);

    savePlatformSettings($this, 'identity', ['values' => ['name' => 'Usaha Contoh', 'email' => 'bukan-email']])
        ->assertSessionHasErrors(['values.email' => 'Email usaha harus berupa alamat email yang benar, contoh nama@contoh.id.']);

    savePlatformSettings($this, 'locale', ['values' => ['default_timezone' => 'Europe/Berlin']])
        ->assertSessionHasErrors('values.default_timezone');

    savePlatformSettings($this, 'mail', ['values' => ['mailer' => '']])
        ->assertSessionHasErrors('values.mailer');

    expect(DB::connection('central')->table('platform_settings')->count())->toBe(0)
        ->and(CentralAuditLog::query()->where('auditable_type', 'setting')->count())->toBe(0);
});

it('empties an optional setting by removing the stored value', function (): void {
    resolve(PlatformSettings::class)->set('platform.pdf.gotenberg_url', 'https://gotenberg.contoh.id');

    savePlatformSettings($this, 'pdf', ['values' => ['gotenberg_url' => '']])->assertSessionHasNoErrors();

    expect(resolve(PlatformSettings::class)->has('platform.pdf.gotenberg_url'))->toBeFalse();
});

it('refuses keys set by the server', function (): void {
    config(['spmb-settings.env' => ['MAIL_HOST' => 'smtp.contoh.id']]);

    savePlatformSettings($this, 'mail', ['values' => ['host' => 'smtp.lain.id', 'port' => '2525']])
        ->assertSessionHasErrors(['values.host' => 'Server email diatur oleh server, tidak bisa diubah di sini.']);

    savePlatformSettings($this, 'cloudflare', ['values' => ['token' => 'token-baru-cloudflare']])
        ->assertSessionHasErrors('values.token');

    savePlatformSettings($this, 'cloudflare', ['clear' => ['token' => true]])
        ->assertSessionHasErrors('values.token');

    savePlatformSettings($this, 'backup', ['values' => ['stanza' => 'stanza-lain', 'bucket' => 'bucket-lain']])
        ->assertSessionHasErrors(['values.stanza', 'values.bucket']);

    expect(DB::connection('central')->table('platform_settings')->count())->toBe(0);
});

it('answers 404 for a group that does not exist', function (): void {
    savePlatformSettings($this, 'tidak_ada', ['values' => []])->assertNotFound();
});

it('refuses a guest and a school\'s staff', function (): void {
    $this->get('http://localhost/pengaturan-platform')->assertRedirect();
    $this->json('put', 'http://localhost/pengaturan-platform/identity', ['values' => ['name' => 'X']])->assertUnauthorized();

    school('a');
    $staff = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();

    $this->actingAs($staff, 'web')->json('get', 'http://localhost/pengaturan-platform')->assertUnauthorized();
    $this->actingAs($staff, 'web')->json('put', 'http://localhost/pengaturan-platform/identity', ['values' => ['name' => 'X']])->assertUnauthorized();

    expect(DB::connection('central')->table('platform_settings')->count())->toBe(0);
});
