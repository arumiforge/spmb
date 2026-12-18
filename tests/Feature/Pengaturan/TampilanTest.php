<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * "Tampilan" (`/pengaturan/tampilan`, `pengaturan.sekolah`): brand colour, art accent and the branding images. Images
 * are png/jpg/webp only, stored on the school's own disk as `branding/<suffix>-<random>.<ext>`; the setting keeps
 * that relative path and a replaced image is deleted.
 */
afterEach(function (): void {
    foreach (['a', 'b'] as $key) {
        school($key);
        Storage::disk('school')->deleteDirectory('branding');
    }
});

it('shows the look page with colour, images and cover photos', function (): void {
    schoolSetting('a', 'school.branding.brand_color', '#0f766e');
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/tampilan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengaturan/Tampilan')
            ->where('title', 'Tampilan')
            ->has('breadcrumbs', 2)
            ->where('values.brand_color', '#0f766e')
            ->has('images', 6)
            ->where('images.0.slot', 'logo-persegi')
            ->where('images.0.url', null)
            ->where('images.0.uploadUrl', '/pengaturan/tampilan/gambar/logo-persegi')
            ->where('hero.max', 6)
            ->where('hero.photos', [])
            ->where('action', '/pengaturan/tampilan'));
});

it('lets only people with pengaturan.sekolah in', function (string $method, string $path): void {
    school('a');
    $panitia = StaffAccounts::make(SchoolRole::Panitia);

    $this->actingAs($panitia, 'web')->call($method, 'http://a.test'.$path)->assertForbidden();
})->with([
    'page' => ['GET', '/pengaturan/tampilan'],
    'save' => ['PUT', '/pengaturan/tampilan'],
    'upload' => ['POST', '/pengaturan/tampilan/gambar/logo-persegi'],
    'remove' => ['DELETE', '/pengaturan/tampilan/gambar/logo-persegi'],
]);

it('sends a guest to the sign-in page', function (): void {
    school('a');

    $this->get('http://a.test/pengaturan/tampilan')->assertRedirect('http://a.test/masuk');
    $this->post('http://a.test/pengaturan/tampilan/gambar/logo-persegi')->assertRedirect('http://a.test/masuk');
});

it('saves the brand colour and art accent with an audit row each', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/tampilan', ['brand_color' => '#123abc', 'art_accent' => 'hijau'])
        ->assertRedirect('/pengaturan/tampilan');

    school('a');
    expect(resolve(SchoolSettings::class)->get('school.branding.brand_color'))->toBe('#123abc')
        ->and(resolve(SchoolSettings::class)->get('school.branding.art_accent'))->toBe('hijau')
        ->and(AuditLog::query()->where('event', 'setting_changed')->pluck('auditable_id')->all())
        ->toEqualCanonicalizing(['school.branding.brand_color', 'school.branding.art_accent']);
});

it('refuses a colour the catalogue does not accept and an unknown accent', function (array $input, string $field): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->putJson('http://a.test/pengaturan/tampilan', $input)->assertJsonValidationErrors($field);
})->with([
    'colour' => [['brand_color' => 'biru'], 'brand_color'],
    'accent' => [['art_accent' => 'ungu'], 'art_accent'],
]);

it('stores an upload on this school\'s disk and deletes the replaced file', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')
        ->post('http://a.test/pengaturan/tampilan/gambar/logo-persegi', ['file' => UploadedFile::fake()->image('logo.png', 64, 64)])
        ->assertRedirect()->assertSessionHasNoErrors();

    school('a');
    $first = resolve(SchoolSettings::class)->get('school.branding.logo_square');
    expect($first)->toBeString()->toMatch('#^branding/logo_square-[a-z0-9]{16}\.png$#')
        ->and(Storage::disk('school')->exists($first))->toBeTrue()
        ->and(AuditLog::query()->where('event', 'setting_changed')->where('auditable_id', 'school.branding.logo_square')->count())->toBe(1);

    $this->actingAs($admin, 'web')
        ->post('http://a.test/pengaturan/tampilan/gambar/logo-persegi', ['file' => UploadedFile::fake()->image('baru.jpg', 64, 64)])
        ->assertRedirect();

    school('a');
    $second = resolve(SchoolSettings::class)->get('school.branding.logo_square');
    expect($second)->toMatch('#^branding/logo_square-[a-z0-9]{16}\.jpg$#')
        ->and(Storage::disk('school')->exists($second))->toBeTrue()
        ->and(Storage::disk('school')->exists($first))->toBeFalse();

    school('b');
    expect(Storage::disk('school')->exists($second))->toBeFalse();
});

it('removes an image and its file', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $this->actingAs($admin, 'web')
        ->post('http://a.test/pengaturan/tampilan/gambar/ikon-tab', ['file' => UploadedFile::fake()->image('ikon.webp', 32, 32)]);

    school('a');
    $path = resolve(SchoolSettings::class)->get('school.branding.favicon');
    expect($path)->toBeString();

    $this->actingAs($admin, 'web')->delete('http://a.test/pengaturan/tampilan/gambar/ikon-tab')->assertRedirect();

    school('a');
    expect(resolve(SchoolSettings::class)->get('school.branding.favicon'))->toBeNull()
        ->and(Storage::disk('school')->exists((string) $path))->toBeFalse();
});

it('refuses SVG, other files and files that are too large', function (UploadedFile $file): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')
        ->post('http://a.test/pengaturan/tampilan/gambar/logo-persegi', ['file' => $file], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('file');

    school('a');
    expect(resolve(SchoolSettings::class)->get('school.branding.logo_square'))->toBeNull()
        ->and(Storage::disk('school')->allFiles('branding'))->toBe([]);
})->with([
    'svg' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
    // A real file, so the content (not the name) decides the type, as for a browser upload.
    'svg named png' => function (): UploadedFile {
        $path = tempnam(sys_get_temp_dir(), 'svg');
        file_put_contents((string) $path, '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"/>');

        return new UploadedFile((string) $path, 'logo.png', null, null, true);
    },
    'pdf' => fn (): UploadedFile => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'),
    'too large' => fn (): UploadedFile => UploadedFile::fake()->image('logo.png')->size(3000),
]);

it('answers 404 for an unknown image slot', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')
        ->post('http://a.test/pengaturan/tampilan/gambar/lain', ['file' => UploadedFile::fake()->image('x.png')])
        ->assertNotFound();
});

it('adds cover photos up to the catalogue limit and removes one', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    foreach (range(1, 6) as $number) {
        $this->actingAs($admin, 'web')
            ->post('http://a.test/pengaturan/tampilan/gambar/foto-sampul', ['file' => UploadedFile::fake()->image('foto-'.$number.'.jpg', 80, 40)])
            ->assertRedirect();
    }

    $this->actingAs($admin, 'web')
        ->post('http://a.test/pengaturan/tampilan/gambar/foto-sampul', ['file' => UploadedFile::fake()->image('foto-7.jpg', 80, 40)], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors(['file' => 'Foto sampul sudah 6. Hapus satu foto dulu sebelum menambah.']);

    school('a');
    $photos = resolve(SchoolSettings::class)->get('school.branding.hero_photos');
    expect($photos)->toHaveCount(6)
        ->and(Storage::disk('school')->allFiles('branding'))->toHaveCount(6);

    $file = basename((string) $photos[0]);
    $this->actingAs($admin, 'web')->delete('http://a.test/pengaturan/tampilan/gambar/foto-sampul/'.$file)->assertRedirect();
    $this->actingAs($admin, 'web')->delete('http://a.test/pengaturan/tampilan/gambar/foto-sampul/'.$file)->assertNotFound();

    school('a');
    expect(resolve(SchoolSettings::class)->get('school.branding.hero_photos'))->toHaveCount(5)
        ->and(Storage::disk('school')->exists((string) $photos[0]))->toBeFalse();
});
