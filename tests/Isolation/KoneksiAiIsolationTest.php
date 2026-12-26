<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Ai\Models\AiConnection;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use Illuminate\Support\Facades\DB;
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

it('works on the central tables only, with no school current', function (string $method, string $path): void {
    $this->withoutVite();
    FakeAiConnector::on('Satu');
    $id = AiConnection::query()->sole()->id;
    $school = school('a');
    $before = koneksiAiTenantState();
    School::forgetCurrent();

    $this->actingAs(PlatformUser::factory()->twoFactor()->create(), 'platform')
        ->call($method, 'http://localhost/koneksi-ai'.str_replace('{id}', (string) $id, $path), [
            'name' => $path === '' ? 'Dua' : 'Satu', 'provider' => 'anthropic', 'model' => 'uji-baru', 'api_key' => 'kunci-uji-baru',
            'timeout_seconds' => 15, 'max_tokens' => 500, 'is_active' => true, 'ids' => [$id],
        ])
        ->assertStatus($method === 'GET' ? 200 : 302)->assertSessionHasNoErrors();

    expect(School::current())->toBeNull()
        ->and(DB::connection('central')->table('central_audit_logs')->whereNotNull('school_id')->exists())->toBeFalse();

    $school->makeCurrent();
    expect(koneksiAiTenantState())->toBe($before);
    School::forgetCurrent();
})->with('koneksi ai routes');

/**
 * @return array<string, int|bool>
 */
function koneksiAiTenantState(): array
{
    return [
        'table' => DB::connection('tenant')->getSchemaBuilder()->hasTable('ai_connections'),
        'settings' => DB::connection('tenant')->table('settings')->count(),
        'audit' => DB::connection('tenant')->table('audit_logs')->count(),
    ];
}
