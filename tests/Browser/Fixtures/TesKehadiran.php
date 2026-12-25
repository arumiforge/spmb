<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Central\Models\School;
use App\Console\Commands\Testing\BrowserFixture;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Seats\SeatService;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * TESTING ONLY: a test day in the school (`--school`) for the attendance spec. Three new registrations (as
 * `petugas-registration` makes them): two with a seat in a session of today that has already ended (just after
 * midnight, so "the rest was absent" is open all day) and one with a seat in a session of yesterday.
 * Data (required): `word` — a unique word for the room and session names.
 *
 * Returns the ids and labels of both sessions and, per child, the id, number, name and card token.
 */
final class TesKehadiran implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        if (! School::current() instanceof School) {
            throw new RuntimeException('tes-kehadiran runs inside a school (--school).');
        }

        $word = is_string($data['word'] ?? null) && $data['word'] !== ''
            ? $data['word']
            : throw new RuntimeException('tes-kehadiran needs a word.');

        $people = [
            'first' => $this->child("Anak Hadir {$word}"),
            'second' => $this->child("Anak Sisa {$word}"),
            'guest' => $this->child("Anak Pindah {$word}"),
        ];

        $room = TestRoom::query()->create(['name' => "Ruang Hadir {$word}", 'capacity' => 10, 'is_active' => true]);
        $today = CarbonImmutable::now(resolve(SchoolTime::class)->zone());
        $current = $this->session($people['first'], $room, "Hari Ini {$word}", $today->toDateString());
        $earlier = $this->session($people['first'], $room, "Kemarin {$word}", $today->subDay()->toDateString());

        $seats = resolve(SeatService::class);
        $seats->place($people['first'], $current, null);
        $seats->place($people['second'], $current, null);
        $seats->place($people['guest'], $earlier, null);

        return [
            'session' => ['id' => $current->id, 'label' => $current->label],
            'earlier' => ['id' => $earlier->id, 'label' => $earlier->label],
            ...array_map(static fn (Registration $registration): array => [
                'id' => $registration->id,
                'number' => $registration->registration_number,
                'name' => $registration->student->full_name,
                'token' => resolve(CardTokenService::class)->tokenFor($registration)->token,
            ], $people),
        ];
    }

    private function child(string $name): Registration
    {
        $made = (new PetugasRegistration)(['name' => $name]);

        return Registration::query()->with('student')->whereKey($made['id'])->firstOrFail();
    }

    private function session(Registration $registration, TestRoom $room, string $label, string $date): TestSession
    {
        return TestSession::query()->create([
            'academic_year_id' => $registration->academic_year_id,
            'wave_id' => null,
            'test_date' => $date,
            'starts_at' => '00:00',
            'ends_at' => '00:01',
            'room_id' => $room->id,
            'quota' => 10,
            'label' => $label,
            'is_active' => true,
        ]);
    }
}
