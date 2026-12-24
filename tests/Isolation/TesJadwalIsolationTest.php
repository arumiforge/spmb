<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * Test scheduling (`/admin/tes/{ruang,kalender,sesi}/**`, R14) only reaches the school of the host: a room, holiday
 * or session id of another school is not found and nothing of it changes, and the lists show only the host's rows.
 */
it('keeps each school\'s rooms, holidays and sessions to itself', function (): void {
    school('a');
    resolve(ModuleManager::class)->enable('tes');
    $maxA = [
        'test_rooms' => (int) TestRoom::withTrashed()->max('id'),
        'test_holidays' => (int) TestHoliday::query()->max('id'),
        'test_sessions' => (int) TestSession::withTrashed()->max('id'),
    ];

    school('b');
    resolve(ModuleManager::class)->enable('tes');
    // Ids that school A does not have, so a found row on A's host could only be B's.
    foreach ($maxA as $table => $max) {
        $id = $max + 1000;
        DB::connection('tenant')->statement("select setval('{$table}_id_seq', {$id})");
    }
    $waveB = RegistrationWave::factory()->for(AcademicYear::factory()->current(), 'academicYear')->create();
    $roomB = TestRoom::factory()->create(['name' => 'Ruang Milik B']);
    $holidayB = TestHoliday::factory()->create(['date' => now()->addDays(5)->toDateString(), 'note' => 'Libur Milik B']);
    $sessionB = TestSession::factory()->forWave($waveB)->on(now()->addDays(3)->toDateString(), '08:00', '10:00')
        ->create(['room_id' => $roomB->id, 'label' => 'Sesi Milik B']);

    school('a');
    RegistrationWave::factory()->for(AcademicYear::factory()->current(), 'academicYear')->create();
    $roomA = TestRoom::factory()->create(['name' => 'Ruang Milik A']);
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $host = 'http://a.test/admin/tes';
    $room = ['name' => 'Diubah A', 'capacity' => 10];
    $session = ['test_date' => now()->addDays(3)->toDateString(), 'starts_at' => '13:00', 'ends_at' => '14:00', 'room_id' => $roomA->id, 'confirmed' => true];

    $this->actingAs($adminA, 'web')->put("{$host}/ruang/{$roomB->id}", $room)->assertNotFound();
    $this->actingAs($adminA, 'web')->put("{$host}/ruang/{$roomB->id}/status", ['active' => false])->assertNotFound();
    $this->actingAs($adminA, 'web')->delete("{$host}/ruang/{$roomB->id}")->assertNotFound();
    $this->actingAs($adminA, 'web')->delete("{$host}/kalender/libur/{$holidayB->id}")->assertNotFound();
    $this->actingAs($adminA, 'web')->put("{$host}/sesi/{$sessionB->id}", $session)->assertNotFound();
    $this->actingAs($adminA, 'web')->put("{$host}/sesi/{$sessionB->id}/status", ['active' => false])->assertNotFound();
    $this->actingAs($adminA, 'web')->delete("{$host}/sesi/{$sessionB->id}")->assertNotFound();

    // A's room id cannot point a new session at B's room, and B's room id is not one of A's rooms.
    $this->actingAs($adminA, 'web')->postJson("{$host}/sesi", ['room_id' => $roomB->id] + $session)
        ->assertJsonValidationErrors(['room_id']);

    // Adding on A's host only writes A's rows.
    $this->actingAs($adminA, 'web')->post("{$host}/ruang", ['name' => 'Ruang Baru A', 'capacity' => 20])->assertRedirect();
    $this->actingAs($adminA, 'web')->post("{$host}/kalender/libur", ['date' => now()->addDays(5)->toDateString(), 'note' => 'Libur A'])->assertRedirect();
    $this->actingAs($adminA, 'web')->post("{$host}/sesi", $session)->assertRedirect();

    $this->actingAs($adminA, 'web')->get("{$host}/ruang")->assertOk()->assertDontSee('Ruang Milik B')
        ->assertInertia(static fn (Assert $page): Assert => $page->has('rooms', 2));
    $this->actingAs($adminA, 'web')->get("{$host}/kalender?bulan=".now()->addDays(5)->format('Y-m'))->assertOk()
        ->assertDontSee('Libur Milik B')->assertDontSee('Sesi Milik B');
    $this->actingAs($adminA, 'web')->get("{$host}/sesi")->assertOk()->assertDontSee('Sesi Milik B')
        ->assertInertia(static fn (Assert $page): Assert => $page->has('sessions', 1));

    school('b');
    expect(TestRoom::query()->count())->toBe(1)
        ->and($roomB->refresh()->name)->toBe('Ruang Milik B')
        ->and($roomB->is_active)->toBeTrue()
        ->and(TestHoliday::query()->pluck('note')->all())->toBe(['Libur Milik B'])
        ->and(TestSession::query()->count())->toBe(1)
        ->and($sessionB->refresh()->is_active)->toBeTrue()
        ->and($sessionB->starts_at)->toBe('08:00');
});
