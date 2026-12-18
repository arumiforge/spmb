<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * "Identitas sekolah" (`/pengaturan/sekolah`, `pengaturan.sekolah`): identity fields and the email sender, read and
 * written through the audited settings store and validated by the catalogue.
 */
it('shows the identity form with the current values', function (): void {
    schoolSetting('a', 'school.identity.short_name', 'Sekolah Contoh');
    schoolSetting('a', 'school.identity.social_links', ['instagram' => 'https://instagram.com/contoh']);
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/sekolah')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengaturan/Sekolah')
            ->where('title', 'Identitas sekolah')
            ->has('breadcrumbs', 2)
            ->where('values.short_name', 'Sekolah Contoh')
            ->where('values.social.instagram', 'https://instagram.com/contoh')
            ->where('values.social.tiktok', '')
            ->where('fields', fn (Collection $fields): bool => $fields->firstWhere('name', 'motto')['type'] === 'translated'
                && $fields->firstWhere('name', 'mail_reply_to')['key'] === 'mail.reply_to')
            ->where('parentLogo.slot', 'logo-lembaga')
            ->where('action', '/pengaturan/sekolah'));
});

it('lets only people with pengaturan.sekolah in', function (): void {
    school('a');
    $panitia = StaffAccounts::make(SchoolRole::Panitia);

    $this->actingAs($panitia, 'web')->get('http://a.test/pengaturan/sekolah')->assertForbidden();
    $this->actingAs($panitia, 'web')->put('http://a.test/pengaturan/sekolah', ['short_name' => 'Diubah'])->assertForbidden();

    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
    $this->actingAs($owner, 'web')->get('http://a.test/pengaturan/sekolah')->assertOk();

    school('a');
    expect(resolve(SchoolSettings::class)->get('school.identity.short_name'))->not->toBe('Diubah');
});

it('sends a guest to the sign-in page', function (): void {
    school('a');
    $this->get('http://a.test/pengaturan/sekolah')->assertRedirect('http://a.test/masuk');
    $this->put('http://a.test/pengaturan/sekolah', ['short_name' => 'Diubah'])->assertRedirect('http://a.test/masuk');
});

it('saves the identity with one audit row per changed setting', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/sekolah', [
        'short_name' => 'Sekolah Baru',
        'npsn' => '12345678',
        'motto' => ['id' => 'Belajar dengan gembira', 'en' => '', 'ar' => ''],
        'social' => ['instagram' => 'https://instagram.com/baru', 'facebook' => ''],
        'mail_sender_name' => 'Panitia Sekolah Baru',
        'mail_reply_to' => 'panitia@contoh.test',
    ])->assertRedirect('/pengaturan/sekolah')->assertSessionHasNoErrors();

    school('a');
    $settings = resolve(SchoolSettings::class);
    $changed = AuditLog::query()->where('event', 'setting_changed')->pluck('auditable_id')->all();

    expect($settings->get('school.identity.short_name'))->toBe('Sekolah Baru')
        ->and($settings->get('school.identity.motto'))->toBe(['id' => 'Belajar dengan gembira'])
        ->and($settings->get('school.identity.social_links'))->toBe(['instagram' => 'https://instagram.com/baru'])
        ->and($settings->get('mail.reply_to'))->toBe('panitia@contoh.test')
        ->and($changed)->toEqualCanonicalizing([
            'school.identity.short_name', 'school.identity.npsn', 'school.identity.motto',
            'school.identity.social_links', 'mail.sender_name', 'mail.reply_to',
        ]);
});

it('writes nothing when nothing changed', function (): void {
    schoolSetting('a', 'school.identity.short_name', 'Sekolah Tetap');
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $before = AuditLog::query()->where('event', 'setting_changed')->count();

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/sekolah', ['short_name' => 'Sekolah Tetap'])
        ->assertRedirect('/pengaturan/sekolah');

    school('a');
    expect(AuditLog::query()->where('event', 'setting_changed')->count())->toBe($before);
});

it('clears a field back to its default', function (): void {
    schoolSetting('a', 'school.identity.short_name', 'Sekolah Lama');
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/sekolah', ['short_name' => ''])->assertRedirect();

    school('a');
    expect(resolve(SchoolSettings::class)->get('school.identity.short_name'))->toBeNull();
});

it('validates with the catalogue rules and saves nothing on an error', function (array $input, string $field): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')
        ->putJson('http://a.test/pengaturan/sekolah', ['short_name' => 'Tidak Tersimpan', ...$input])
        ->assertJsonValidationErrors($field);

    school('a');
    expect(resolve(SchoolSettings::class)->get('school.identity.short_name'))->toBeNull()
        ->and(AuditLog::query()->where('event', 'setting_changed')->exists())->toBeFalse();
})->with([
    'email' => [['email' => 'bukan-email'], 'email'],
    'NPSN' => [['npsn' => '12'], 'npsn'],
    'reply-to' => [['mail_reply_to' => 'bukan-email'], 'mail_reply_to'],
    'social link' => [['social' => ['instagram' => 'bukan tautan']], 'social.instagram'],
    'unknown network' => [['social' => ['jaringan-lain' => 'https://contoh.test']], 'social'],
]);
