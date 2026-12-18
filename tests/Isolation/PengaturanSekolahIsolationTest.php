<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * The school settings pages (`/pengaturan/sekolah`, `/pengaturan/tampilan` with its image routes,
 * `/pengaturan/bahasa-waktu`) and the public brand images (`/aset/merek/{file}`) only read and change the school of
 * the host: settings, files on the `school` disk and the served images stay with their own school.
 */
afterEach(function (): void {
    foreach (['a', 'b'] as $key) {
        school($key);
        Storage::disk('school')->deleteDirectory('branding');
    }
});

it('keeps each school\'s identity, look and languages to itself', function (): void {
    schoolSetting('b', 'school.identity.short_name', 'Sekolah Milik B');
    school('b');
    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    school('a');
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($adminA, 'web')->put('http://a.test/pengaturan/sekolah', ['short_name' => 'Sekolah Milik A'])->assertRedirect();
    $this->actingAs($adminA, 'web')->put('http://a.test/pengaturan/tampilan', ['brand_color' => '#111111'])->assertRedirect();
    $this->actingAs($adminA, 'web')->put('http://a.test/pengaturan/bahasa-waktu', ['languages' => ['id', 'en'], 'timezone' => 'Asia/Jayapura'])->assertRedirect();

    $this->actingAs($adminB, 'web')->get('http://b.test/pengaturan/sekolah')
        ->assertOk()
        ->assertDontSee('Sekolah Milik A')
        ->assertInertia(fn (Assert $page): Assert => $page->where('values.short_name', 'Sekolah Milik B'));
    $this->actingAs($adminB, 'web')->get('http://b.test/pengaturan/bahasa-waktu')
        ->assertInertia(fn (Assert $page): Assert => $page->where('values.languages', ['id'])->where('values.timezone', 'Asia/Jakarta'));

    school('b');
    $settings = resolve(SchoolSettings::class);
    expect($settings->get('school.identity.short_name'))->toBe('Sekolah Milik B')
        ->and($settings->get('school.branding.brand_color'))->not->toBe('#111111')
        ->and($settings->get('school.languages'))->toBe(['id']);

    school('a');
    expect(resolve(SchoolSettings::class)->get('school.identity.short_name'))->toBe('Sekolah Milik A');
});

it('keeps uploaded brand images on the school\'s own disk and serves them only on its own host', function (): void {
    school('b');
    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    school('a');
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($adminA, 'web')
        ->post('http://a.test/pengaturan/tampilan/gambar/logo-persegi', ['file' => UploadedFile::fake()->image('logo.png', 16, 16)])
        ->assertRedirect();
    $this->actingAs($adminA, 'web')
        ->post('http://a.test/pengaturan/tampilan/gambar/foto-sampul', ['file' => UploadedFile::fake()->image('foto.jpg', 16, 16)])
        ->assertRedirect();

    school('a');
    $logo = (string) resolve(SchoolSettings::class)->get('school.branding.logo_square');
    $photo = basename((string) resolve(SchoolSettings::class)->get('school.branding.hero_photos')[0]);
    expect(Storage::disk('school')->exists($logo))->toBeTrue();

    $this->get('http://a.test/aset/merek/'.basename($logo))->assertOk();
    $this->get('http://b.test/aset/merek/'.basename($logo))->assertNotFound();

    // School B cannot remove school A's images: its own slot is empty and A's photo is not on its list.
    $this->actingAs($adminB, 'web')->delete('http://b.test/pengaturan/tampilan/gambar/logo-persegi')->assertRedirect();
    $this->actingAs($adminB, 'web')->delete('http://b.test/pengaturan/tampilan/gambar/foto-sampul/'.$photo)->assertNotFound();

    school('b');
    expect(Storage::disk('school')->exists($logo))->toBeFalse()
        ->and(resolve(SchoolSettings::class)->get('school.branding.logo_square'))->toBeNull();

    school('a');
    expect(Storage::disk('school')->exists($logo))->toBeTrue()
        ->and(Storage::disk('school')->exists('branding/'.$photo))->toBeTrue()
        ->and(resolve(SchoolSettings::class)->get('school.branding.logo_square'))->toBe($logo);
});
