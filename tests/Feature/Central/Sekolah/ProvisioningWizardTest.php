<?php

declare(strict_types=1);

use App\Central\Models\Domain;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Platform\Plans\Models\Plan;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * The provisioning wizard (`/sekolah/baru`): its options and the server checks before anything is created.
 */
beforeEach(function (): void {
    $this->withoutVite();
    $this->actor = PlatformUser::factory()->twoFactor()->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function wizardInput(array $overrides = []): array
{
    return [
        'name' => 'Contoh Sekolah',
        'slug' => 'contoh-sekolah',
        'preset' => null,
        'domain' => 'sekolah-baru.test',
        'extra_domains' => '',
        'admin_name' => 'Admin Contoh',
        'admin_email' => 'admin@sekolah-baru.test',
        'plan_id' => null,
        ...$overrides,
    ];
}

it('shows the presets and the active plans', function (): void {
    Plan::query()->create(['code' => 'paket-aktif', 'name' => 'Paket Aktif']);
    Plan::query()->create(['code' => 'paket-lama', 'name' => 'Paket Lama', 'active' => false]);

    $this->actingAs($this->actor, 'platform')->get('http://localhost/sekolah/baru')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Sekolah/Create')
            ->where('presets', fn ($presets): bool => in_array('umum', collect($presets)->all(), true))
            ->has('plans', 1)
            ->where('plans.0.name', 'Paket Aktif'));
});

it('refuses a central host, a taken or repeated host, and a taken, reserved or malformed code', function (array $overrides, string $field, string $message): void {
    school('a', makeCurrent: false);

    $this->actingAs($this->actor, 'platform')->from('http://localhost/sekolah/baru')
        ->post('http://localhost/sekolah', wizardInput($overrides))
        ->assertRedirect('http://localhost/sekolah/baru')
        ->assertSessionHasErrors([$field => $message]);

    expect(School::query()->where('slug', 'contoh-sekolah')->exists())->toBeFalse()
        ->and(Domain::query()->where('host', 'sekolah-baru.test')->exists())->toBeFalse();
})->with([
    'central host' => [['domain' => 'localhost'], 'domain', 'Domain localhost adalah domain portal pusat, bukan domain sekolah.'],
    'taken host' => [['domain' => 'A.test'], 'domain', 'Domain a.test sudah dipakai sekolah lain.'],
    'taken extra host' => [['extra_domains' => "www.sekolah-baru.test\na.test"], 'extra_domains', 'Domain a.test sudah dipakai sekolah lain.'],
    'repeated host' => [['extra_domains' => 'sekolah-baru.test'], 'extra_domains', 'Domain sekolah-baru.test ditulis dua kali.'],
    'malformed host' => [['domain' => 'bukan domain!'], 'domain', 'Periksa lagi penulisan domain bukan domain!.'],
    'missing host' => [['domain' => ''], 'domain', 'Isi domain utama.'],
    'taken code' => [['slug' => 'a'], 'slug', 'Kode ini sudah dipakai sekolah lain.'],
    'reserved code' => [['slug' => 'baru'], 'slug', 'Kode ini dipakai portal. Pilih kode lain.'],
    'malformed code' => [['slug' => 'Contoh_Sekolah'], 'slug', 'Pakai huruf kecil, angka, dan satu tanda minus di antaranya, paling panjang 40 huruf.'],
    'unknown preset' => [['preset' => 'tidak-ada'], 'preset', 'Pilih preset dari daftar.'],
    'unknown plan' => [['plan_id' => '999999'], 'plan_id', 'Pilih paket dari daftar.'],
    'missing admin email' => [['admin_email' => ''], 'admin_email', 'Isi email Super Admin.'],
    'malformed admin email' => [['admin_email' => 'bukan-email'], 'admin_email', 'Periksa lagi penulisan email.'],
]);
