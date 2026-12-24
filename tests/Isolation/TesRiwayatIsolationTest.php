<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestScheduleChange;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Modules\ModuleManager;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/**
 * The log of test schedule changes (`GET /admin/tes/riwayat-jadwal`, R14) shows only the changes of the host's
 * school, also when the search names an applicant of another school.
 */
it('shows each school only its own schedule changes', function (): void {
    $staff = [];

    foreach (['a' => 'Ahmad Milik A', 'b' => 'Budi Milik B'] as $key => $name) {
        school($key);
        resolve(ModuleManager::class)->enable('tes');
        $session = TestSession::factory()->on('2027-03-10', '08:00', '10:00')
            ->create(['room_id' => TestRoom::factory()->create(['name' => "Ruang Milik {$key}"])->id]);
        TestScheduleChange::factory()->for(Applicants::registration(student: ['full_name' => $name]))
            ->create(['to_session_id' => $session->id, 'reason' => "Alasan Milik {$key}"]);
        $staff[$key] = StaffAccounts::make(SchoolRole::Panitia);
    }

    foreach (['a' => ['Ahmad Milik A', 'b', 'Budi'], 'b' => ['Budi Milik B', 'a', 'Ahmad']] as $key => [$own, $other, $search]) {
        School::forgetCurrent();
        $url = "http://{$key}.test/admin/tes/riwayat-jadwal";

        $this->actingAs($staff[$key], 'web')->get($url)->assertOk()
            ->assertDontSee("Alasan Milik {$other}")
            ->assertDontSee("Ruang Milik {$other}")
            ->assertInertia(static fn (Assert $page): Assert => $page
                ->has('changes', 1)
                ->where('changes.0.applicant.name', $own)
                ->where('changes.0.reason', "Alasan Milik {$key}"));

        School::forgetCurrent();
        $this->actingAs($staff[$key], 'web')->get("{$url}?q={$search}")->assertOk()
            ->assertInertia(static fn (Assert $page): Assert => $page->has('changes', 0));
    }
});
