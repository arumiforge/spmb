<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * "Pengaturan sistem" (`/pengaturan/sistem`, `sistem.pengaturan`): the technical school settings, grouped by area.
 * Secrets are write-only: the page only learns whether one is filled, never its value.
 */
const SISTEM_TOKEN = 'token-rahasia-contoh-123';

it('shows the technical settings in groups without any secret value', function (): void {
    schoolSetting('a', 'messages.fonnte_token', SISTEM_TOKEN);
    schoolSetting('a', 'documents.image_quality', 70);
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $response = $this->actingAs($owner, 'web')->get('http://a.test/pengaturan/sistem')
        ->assertOk()
        ->assertDontSee(SISTEM_TOKEN)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengaturan/Sistem')
            ->where('title', 'Pengaturan sistem')
            ->has('breadcrumbs', 2)
            ->where('groups', fn (Collection $groups): bool => $groups->pluck('id')->all() === ['registration', 'documents', 'messages'])
            ->where('values.documents__image_quality', 70)
            ->where('values.messages__fonnte_token', '')
            ->where('values.messages__webhook_secret', '')
            ->where('groups.2.fields', fn (Collection $fields): bool => $fields->firstWhere('name', 'messages__fonnte_token')['filled'] === true
                && $fields->firstWhere('name', 'messages__fonnte_token')['type'] === 'secret'
                && $fields->firstWhere('name', 'messages__webhook_secret')['filled'] === false));

    expect((string) json_encode($response->viewData('page')))->not->toContain(SISTEM_TOKEN);
});

it('lets only a Super Admin in', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/sistem')->assertForbidden();
    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/sistem', ['documents__image_quality' => 50])->assertForbidden();

    $this->app['auth']->forgetGuards();
    $this->get('http://a.test/pengaturan/sistem')->assertRedirect('http://a.test/masuk');

    school('a');
    expect(resolve(SchoolSettings::class)->get('documents.image_quality'))->toBe(80);
});

it('saves the settings with an audit row each and keeps a secret that was left empty', function (): void {
    schoolSetting('a', 'messages.fonnte_token', SISTEM_TOKEN);
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->put('http://a.test/pengaturan/sistem', [
        'registration__turnstile' => false,
        'documents__image_quality' => '65',
        'messages__driver' => 'fonnte',
        'messages__fonnte_token' => '',
        'messages__webhook_secret' => 'kode-webhook-baru',
    ])->assertRedirect('/pengaturan/sistem');

    school('a');
    $settings = resolve(SchoolSettings::class);
    $audit = AuditLog::query()->where('event', 'setting_changed');

    expect($settings->get('registration.turnstile'))->toBeFalse()
        ->and($settings->get('documents.image_quality'))->toBe(65)
        ->and($settings->get('messages.driver'))->toBe('fonnte')
        ->and($settings->get('messages.fonnte_token'))->toBe(SISTEM_TOKEN)
        ->and($settings->get('messages.webhook_secret'))->toBe('kode-webhook-baru')
        ->and((clone $audit)->pluck('auditable_id')->all())->toEqualCanonicalizing([
            'messages.fonnte_token', // the seed above
            'registration.turnstile', 'documents.image_quality', 'messages.driver', 'messages.webhook_secret',
        ])
        ->and((string) json_encode((clone $audit)->get(['old_values', 'new_values'])->toArray()))
        ->not->toContain('kode-webhook-baru')->not->toContain(SISTEM_TOKEN);
});

it('clears a secret only when asked', function (): void {
    schoolSetting('a', 'messages.fonnte_token', SISTEM_TOKEN);
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->put('http://a.test/pengaturan/sistem', ['forget' => ['messages__fonnte_token']])->assertRedirect();

    school('a');
    expect(resolve(SchoolSettings::class)->get('messages.fonnte_token'))->toBeNull();
});

it('validates with the catalogue rules', function (array $input, string $field): void {
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->putJson('http://a.test/pengaturan/sistem', $input)->assertJsonValidationErrors($field);

    school('a');
    expect(AuditLog::query()->where('event', 'setting_changed')->exists())->toBeFalse();
})->with([
    'too low' => [['documents__image_quality' => 5], 'documents__image_quality'],
    'not a number' => [['messages__batch_size' => 'banyak'], 'messages__batch_size'],
    'unknown driver' => [['messages__driver' => 'lainnya'], 'messages__driver'],
]);

it('does not save PDF settings from this page', function (): void {
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->put('http://a.test/pengaturan/sistem', ['pdf__engine__card' => 'mpdf'])->assertRedirect();

    school('a');
    expect(resolve(SchoolSettings::class)->get('pdf.engine.card'))->toBe('gotenberg');
});
