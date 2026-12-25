<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Central\Models\School;
use App\Console\Commands\Testing\BrowserFixture;
use App\Models\User;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Enums\ComponentKind;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Scores\ScoreComponents;
use App\Modules\Tes\Seats\SeatService;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * TESTING ONLY: a session of today with recorded attendance in the school (`--school`), for the score spec: two
 * children present and one absent, plus one number component (0–100, with a weight) and one choice in the current year.
 * Data (required): `word` — a unique word for the names; `staff` — the username of who recorded the attendance.
 *
 * Returns the session, the names of the components and, per child, the id, number and name.
 */
final class TesNilai implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        if (! School::current() instanceof School) {
            throw new RuntimeException('tes-nilai runs inside a school (--school).');
        }

        $word = $this->text($data, 'word');
        $staff = User::query()->where('username', $this->text($data, 'staff'))->firstOrFail();

        $people = [
            'first' => $this->child("Anak Nilai {$word}"),
            'second' => $this->child("Anak Kedua {$word}"),
            'absent' => $this->child("Anak Absen {$word}"),
        ];

        $session = TestSession::query()->create([
            'academic_year_id' => $people['first']->academic_year_id,
            'wave_id' => null,
            'test_date' => CarbonImmutable::now(resolve(SchoolTime::class)->zone())->toDateString(),
            'starts_at' => '00:00',
            'ends_at' => '00:01',
            'room_id' => TestRoom::query()->create(['name' => "Ruang Nilai {$word}", 'capacity' => 10, 'is_active' => true])->id,
            'quota' => 10,
            'label' => "Sesi Nilai {$word}",
            'is_active' => true,
        ]);
        $seats = resolve(SeatService::class);

        foreach ($people as $key => $registration) {
            $seats->place($registration, $session, null);
            $seats->record($registration, $key === 'absent' ? AssignmentStatus::Absent : AssignmentStatus::Present, $staff->id, $session);
        }

        // Switched off, so a run before this one (or a retry) leaves no extra boxes behind.
        TestComponent::query()->where('academic_year_id', $session->academic_year_id)->update(['is_active' => false]);
        $components = resolve(ScoreComponents::class);
        $components->create($session->academic_year_id, [
            'name' => "Akademik {$word}",
            'code' => "akademik-{$word}",
            'kind' => ComponentKind::Score->value,
            'min_score' => '0',
            'max_score' => '100',
            'weight' => '2',
        ]);
        $components->create($session->academic_year_id, [
            'name' => "Baca {$word}",
            'code' => "baca-{$word}",
            'kind' => ComponentKind::Grade->value,
            'grade_options' => ['Lancar', 'Cukup', 'Belum'],
        ]);

        return [
            'session' => ['id' => $session->id, 'label' => $session->label],
            'score' => "Akademik {$word}",
            'grade' => "Baca {$word}",
            ...array_map(static fn (Registration $registration): array => [
                'id' => $registration->id,
                'number' => $registration->registration_number,
                'name' => $registration->student->full_name,
            ], $people),
        ];
    }

    private function child(string $name): Registration
    {
        $made = (new PetugasRegistration)(['name' => $name]);

        return Registration::query()->with('student')->whereKey($made['id'])->firstOrFail();
    }

    /** @param  array<string, mixed>  $data */
    private function text(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) && $data[$key] !== ''
            ? $data[$key]
            : throw new RuntimeException("tes-nilai needs a {$key}.");
    }
}
