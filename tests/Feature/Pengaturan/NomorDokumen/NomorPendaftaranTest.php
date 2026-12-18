<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * "Nomor pendaftaran" (`/pengaturan/nomor-pendaftaran`, `pengaturan.pendaftaran`, D-226): strategy, pattern and
 * counter scope through the audited settings store; the pattern is checked by NumberPattern and previewed on demand.
 */
function nomorDokumenCurrentYear(int $start): void
{
    AcademicYear::query()->update(['is_current' => false]);
    AcademicYear::factory()->forStartYear($start)->current()->create();
}

it('shows the number settings with the current values, codes and example', function (): void {
    schoolSetting('a', 'registration.number.format', 'DAFTAR/{YY}/{000}');
    school('a');
    nomorDokumenCurrentYear(2031);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/nomor-pendaftaran')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengaturan/NomorPendaftaran')
            ->where('title', 'Nomor pendaftaran')
            ->has('breadcrumbs', 2)
            ->where('values.format', 'DAFTAR/{YY}/{000}')
            ->where('values.scope', 'academic_year')
            ->where('values.strategy', 'pattern')
            ->where('fields', fn (Collection $fields): bool => $fields->firstWhere('name', 'scope')['choices'][0]['label'] === 'Mulai dari 1 lagi setiap tahun ajaran'
                && $fields->firstWhere('name', 'format')['key'] === 'registration.number.format')
            ->has('tokens', 6)
            ->where('tokens.0.token', '{YEAR}')
            ->where('tokens.0.short', 'Tahun')
            ->where('tokens.2.short', 'Gelombang')
            ->where('example.year', 2031)
            ->where('example.yearName', 'Tahun Ajaran 2031/2032')
            ->where('action', '/pengaturan/nomor-pendaftaran')
            ->where('previewUrl', '/pengaturan/nomor-pendaftaran/contoh'));
});

it('lets only people with pengaturan.pendaftaran in', function (): void {
    school('a');
    $panitia = StaffAccounts::make(SchoolRole::Panitia);

    $this->actingAs($panitia, 'web')->get('http://a.test/pengaturan/nomor-pendaftaran')->assertForbidden();
    $this->actingAs($panitia, 'web')->put('http://a.test/pengaturan/nomor-pendaftaran', ['format' => 'X-{0000}'])->assertForbidden();
    $this->actingAs($panitia, 'web')->get('http://a.test/pengaturan/nomor-pendaftaran/contoh?format=X-{0000}')->assertForbidden();

    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
    $this->actingAs($owner, 'web')->get('http://a.test/pengaturan/nomor-pendaftaran')->assertOk();

    school('a');
    expect(resolve(SchoolSettings::class)->get('registration.number.format'))->not->toBe('X-{0000}');
});

it('sends a guest to the sign-in page', function (): void {
    school('a');
    $this->get('http://a.test/pengaturan/nomor-pendaftaran')->assertRedirect('http://a.test/masuk');
    $this->put('http://a.test/pengaturan/nomor-pendaftaran', ['format' => 'X-{0000}'])->assertRedirect('http://a.test/masuk');
    $this->get('http://a.test/pengaturan/nomor-pendaftaran/contoh?format=X-{0000}')->assertRedirect('http://a.test/masuk');
});

it('saves the pattern and the scope with one audit row each', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/nomor-pendaftaran', [
        'strategy' => 'pattern',
        'format' => '  REG-{YEAR}{G}{K}-{NNNN}  ',
        'scope' => 'all',
    ])->assertRedirect('/pengaturan/nomor-pendaftaran')->assertSessionHasNoErrors();

    school('a');
    $settings = resolve(SchoolSettings::class);

    expect($settings->get('registration.number.format'))->toBe('REG-{YEAR}{G}{K}-{NNNN}')
        ->and($settings->get('registration.number.scope'))->toBe('all')
        ->and(AuditLog::query()->where('event', 'setting_changed')->pluck('auditable_id')->all())
        ->toEqualCanonicalizing(['registration.number.strategy', 'registration.number.format', 'registration.number.scope']);
});

it('refuses a pattern NumberPattern cannot use, with its friendly messages', function (string $format): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')
        ->putJson('http://a.test/pengaturan/nomor-pendaftaran', ['format' => $format, 'scope' => 'all'])
        ->assertJsonValidationErrors('format');

    school('a');
    $settings = resolve(SchoolSettings::class);

    expect($settings->get('registration.number.format'))->toBe('PMB-{YEAR}-{0000}')
        ->and($settings->get('registration.number.scope'))->toBe('academic_year')
        ->and(AuditLog::query()->where('event', 'setting_changed')->count())->toBe(0);
})->with([
    'no counter' => ['PMB-{YEAR}'],
    'two counters' => ['{000}-{0000}'],
    'unknown code' => ['PMB-{TAHUN}-{0000}'],
    'stray bracket' => ['PMB-{YEAR-{0000}'],
    'counter too short' => ['PMB-{0}'],
    'too long' => [str_repeat('A', 60).'{0000}'],
    'empty' => [''],
]);

it('explains a missing counter in plain words', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->putJson('http://a.test/pengaturan/nomor-pendaftaran', ['format' => 'PMB-{YEAR}'])
        ->assertJsonPath('errors.format.0', 'Tambahkan satu penghitung, misalnya {0000}, supaya setiap nomor berbeda.');
});

it('refuses a scope outside the catalogue', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->putJson('http://a.test/pengaturan/nomor-pendaftaran', ['scope' => 'forever'])
        ->assertJsonValidationErrors('scope');
});

it('previews a pattern for the current academic year', function (): void {
    school('a');
    nomorDokumenCurrentYear(2031);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->getJson('http://a.test/pengaturan/nomor-pendaftaran/contoh?format='.rawurlencode('PMB-{YEAR}-{YY}{G}{K}-{0000}'))
        ->assertOk()
        ->assertExactJson(['preview' => 'PMB-2031-3111-0001', 'problems' => [], 'valid' => true]);
});

it('previews a broken pattern with its problems', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')
        ->getJson('http://a.test/pengaturan/nomor-pendaftaran/contoh?format='.rawurlencode('A-{X}'))
        ->assertOk()
        ->assertJsonPath('valid', false)
        ->assertJsonPath('preview', 'A-{X}');

    expect($response->json('problems'))->toBeArray()->not->toBeEmpty();

    $this->actingAs($admin, 'web')->getJson('http://a.test/pengaturan/nomor-pendaftaran/contoh')
        ->assertOk()
        ->assertJsonPath('valid', false)
        ->assertJsonPath('problems.0', 'Tulis pola nomor pendaftaran dulu, misalnya PMB-{YEAR}-{0000}.');
});

it('shows the menu item to people who may change it', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/nomor-pendaftaran')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('menu', fn (mixed $menu): bool => str_contains((string) json_encode($menu, JSON_UNESCAPED_SLASHES), '/pengaturan/nomor-pendaftaran')
                && str_contains((string) json_encode($menu, JSON_UNESCAPED_SLASHES), '/pengaturan/jenis-dokumen')));
});
