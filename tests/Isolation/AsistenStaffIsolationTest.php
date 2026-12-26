<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use Tests\Support\StaffAccounts;

/**
 * Tanya Asisten for staff (`/admin/asisten`) shows and changes only the school's own settings and question log, and a
 * Platform Admin session gets nothing (D-165, D-282).
 */
dataset('asisten staff routes', [
    'page' => ['GET', '/admin/asisten'],
    'question log' => ['GET', '/admin/asisten/pertanyaan'],
    'settings' => ['PUT', '/admin/asisten/pengaturan'],
    'picture' => ['POST', '/admin/asisten/gambar'],
    'remove picture' => ['DELETE', '/admin/asisten/gambar'],
    'add a choice' => ['POST', '/admin/asisten/pilihan'],
    'order of the choices' => ['PUT', '/admin/asisten/pilihan/urutan'],
    'built-in choices' => ['DELETE', '/admin/asisten/pilihan'],
    'change a choice' => ['PUT', '/admin/asisten/pilihan/bawaan-biaya'],
    'delete a choice' => ['DELETE', '/admin/asisten/pilihan/bawaan-biaya'],
]);

it('gives a Platform Admin session nothing on a school host or the central host', function (string $method, string $path): void {
    school('a');
    School::forgetCurrent();
    $admin = PlatformUser::factory()->create();

    $this->actingAs($admin, 'platform')->json($method, 'http://a.test'.$path)->assertUnauthorized();
    expect($this->actingAs($admin, 'platform')->json($method, 'http://localhost'.$path)->status())->toBeIn([401, 403, 404]);
})->with('asisten staff routes');

it('refuses staff without the permission, and guests', function (string $method, string $path): void {
    school('a');
    $committee = StaffAccounts::make(SchoolRole::Panitia);
    School::forgetCurrent();

    $this->json($method, 'http://a.test'.$path)->assertUnauthorized();
    $this->actingAs($committee, 'web')->json($method, 'http://a.test'.$path)->assertForbidden();
})->with('asisten staff routes');
