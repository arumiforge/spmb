<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Ai\Models\AiConnection;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use Tests\Feature\Asisten\FakeAiConnector;
use Tests\Support\StaffAccounts;

/**
 * Koneksi AI (`/koneksi-ai` @central, D-278): served on the central host for Platform Admins only; a school's host
 * and a school's staff session never reach the connections or their keys.
 */
dataset('koneksi ai routes', [
    'page' => ['GET', ''],
    'add' => ['POST', ''],
    'order' => ['PUT', '/urutan'],
    'change' => ['PUT', '/{id}'],
    'delete' => ['DELETE', '/{id}'],
    'test' => ['POST', '/{id}/tes'],
]);

it('is not served on a school host, nor to a school\'s staff', function (string $method, string $path): void {
    $fake = FakeAiConnector::on('Satu');
    $path = '/koneksi-ai'.str_replace('{id}', (string) AiConnection::query()->sole()->id, $path);
    $admin = PlatformUser::factory()->twoFactor()->create();
    school('a');
    $staff = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();

    $this->json($method, 'http://localhost'.$path)->assertUnauthorized();
    $this->actingAs($staff, 'web')->json($method, 'http://a.test'.$path)->assertNotFound();
    $this->actingAs($staff, 'web')->json($method, 'http://localhost'.$path)->assertUnauthorized();
    $this->actingAs($admin, 'platform')->json($method, 'http://a.test'.$path)->assertNotFound();

    expect($fake->calls)->toBe([])->and(AiConnection::query()->sole()->name)->toBe('Satu');
})->with('koneksi ai routes');
