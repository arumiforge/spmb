<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Analitik\Models\AnalyticsBreakdown;
use App\Modules\Analitik\Models\AnalyticsDay;
use App\Platform\Settings\Contracts\SchoolSettings;
use Inertia\Testing\AssertableInertia;
use Tests\Support\StaffAccounts;

/**
 * Pengunjung situs (`/admin/pengunjung`) shows only the school's own visitor totals, its switch changes only the
 * school's own footer, and a Platform Admin session gets neither (D-165, D-265).
 */
dataset('pengunjung routes', [
    'page' => ['GET', '/admin/pengunjung'],
    'settings' => ['PUT', '/admin/pengunjung/pengaturan'],
]);

/** Visits in both schools on the same day; returns the admin of school B. */
function pengunjungTwoSchools(): User
{
    foreach (['a' => [70, 'sekolah-a.example'], 'b' => [4, 'sekolah-b.example']] as $key => [$visitors, $referrer]) {
        school($key)->makeCurrent();
        $date = now('Asia/Jakarta')->toDateString();
        AnalyticsDay::query()->create(['date' => $date, 'visitors' => $visitors, 'page_views' => $visitors * 2]);
        AnalyticsBreakdown::query()->toBase()
            ->insert(['date' => $date, 'dimension' => 'referrer', 'value' => $referrer, 'views' => $visitors]);
    }

    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    return $adminB;
}

function pengunjungCounter(string $key): bool
{
    school($key)->makeCurrent();
    app()->forgetScopedInstances();
    $on = resolve(SchoolSettings::class)->get('analytics.footer_counter');
    School::forgetCurrent();

    return $on === true;
}

it('shows only the school\'s own visitors', function (): void {
    $response = $this->actingAs(pengunjungTwoSchools(), 'web')->get('http://b.test/admin/pengunjung');

    $response->assertOk()->assertDontSee('sekolah-a.example')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('today', ['visitors' => 4, 'views' => 8])
            ->where('totals', ['visitors' => 4, 'views' => 8])
            ->where('breakdowns.1.rows.0.label', 'sekolah-b.example')
            ->count('breakdowns.1.rows', 1));
});

it('switches only the school\'s own footer counter', function (): void {
    $this->actingAs(pengunjungTwoSchools(), 'web')
        ->put('http://b.test/admin/pengunjung/pengaturan', ['footer_counter' => false])->assertRedirect();

    expect(pengunjungCounter('b'))->toBeFalse()->and(pengunjungCounter('a'))->toBeTrue();
});

it('gives a Platform Admin session nothing on a school host', function (string $method, string $path): void {
    pengunjungTwoSchools();
    $admin = PlatformUser::factory()->create();

    $this->actingAs($admin, 'platform')->json($method, 'http://a.test'.$path, ['footer_counter' => false])->assertUnauthorized();
    expect(pengunjungCounter('a'))->toBeTrue();
})->with('pengunjung routes');

it('serves no visitor numbers on the central host', function (string $method, string $path): void {
    $admin = PlatformUser::factory()->create();
    $response = $this->actingAs($admin, 'platform')->json($method, 'http://localhost'.$path, ['footer_counter' => false]);

    expect($response->status())->toBeIn([401, 403, 404]);
})->with('pengunjung routes');
