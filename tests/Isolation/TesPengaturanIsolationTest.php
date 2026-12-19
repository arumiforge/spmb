<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Platform\Settings\Contracts\SchoolSettings;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * "Pengaturan Tes" (`GET`/`PUT /pengaturan/tes`): the test settings belong to the school that saved them; another
 * school's page keeps showing its own values.
 */
it('keeps the test settings to the school that saved them', function (): void {
    school('b');
    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    school('a');
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $this->actingAs($adminA, 'web')->put('http://a.test/pengaturan/tes', [
        'eligible_statuses' => ['verified'],
        'schedule_visible' => false,
        'instructions' => ['id' => 'Petunjuk sekolah A'],
    ])->assertRedirect();

    $read = static fn (string $key): Closure => static fn (): mixed => resolve(SchoolSettings::class)->get($key);
    expect(school('a')->execute($read('tes.instructions')))->toBe(['id' => 'Petunjuk sekolah A'])
        ->and(school('b')->execute($read('tes.instructions')))->toBeNull()
        ->and(school('b')->execute($read('tes.eligible_statuses')))->toBe(['registered', 'verified'])
        ->and(school('b')->execute($read('tes.schedule_visible')))->toBeTrue();

    School::forgetCurrent();
    $this->actingAs($adminB, 'web')->get('http://b.test/pengaturan/tes')->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('values.schedule_visible', true)
            ->where('values.eligible_statuses', ['registered', 'verified'])
            ->where('values.instructions.id', ''));
});
