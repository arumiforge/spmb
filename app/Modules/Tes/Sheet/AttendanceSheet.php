<?php

declare(strict_types=1);

namespace App\Modules\Tes\Sheet;

use App\Http\Frontend\SchoolBranding;
use App\Modules\Pendaftaran\Enums\Gender;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Support\DayLabel;
use App\Pdf\PdfDocument;
use App\Pdf\PdfOptions;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/**
 * Builds the attendance sheet of one test session (D-153): PdfDocument type `attendance`, A4 portrait. School
 * letterhead, session facts, the participants in seat order with room to sign, totals and the signature of the room
 * supervisor. Cancelled and deleted registrations are left out; a session without participants still gives a sheet.
 * It never shows NIK, NISN, KK or anything about income (D-126, D-161). Reading only: printing changes nothing.
 *
 * @phpstan-type SheetRow array{position: int, seat: int|null, number: string, name: string, gender: string, classType: string, note: string}
 */
final readonly class AttendanceSheet
{
    public const string TYPE = 'attendance';

    public function __construct(private SchoolSettings $settings, private SchoolTime $time) {}

    /** Day and room only: the name of the file says nothing about the participants. */
    public static function filename(TestSession $session): string
    {
        return Str::slug('daftar-hadir-'.$session->test_date->format('Y-m-d').'-'.$session->room->name).'.pdf';
    }

    public function build(TestSession $session): PdfDocument
    {
        $session->loadMissing(['room', 'wave', 'academicYear']);
        $rows = $this->rows($session);
        $male = count(array_filter($rows, static fn (array $row): bool => $row['gender'] === Gender::Male->value));
        $options = new PdfOptions(marginTop: 12.0, marginRight: 12.0, marginBottom: 10.0, marginLeft: 12.0);

        return new PdfDocument(
            type: self::TYPE,
            view: 'pdf::tes.attendance',
            data: [
                'school' => [
                    'name' => SchoolBranding::current()->name(),
                    'address' => $this->setting('school.identity.address'),
                    'contact' => implode(' · ', array_filter([
                        $this->setting('school.identity.phone'),
                        $this->setting('school.identity.email'),
                    ])),
                ],
                'year' => $session->academicYear->name,
                'facts' => $this->facts($session),
                'pages' => SheetPages::split($rows),
                'total' => ['total' => count($rows), 'male' => $male, 'female' => count($rows) - $male],
                'printedOn' => Date::now($this->time->zone())->settings(['locale' => 'id'])->translatedFormat('j F Y'),
            ],
            title: Copy::get('TesDaftarHadir.title', ['date' => $session->test_date->settings(['locale' => 'id'])->translatedFormat('j F Y')]),
            filename: self::filename($session),
            options: $options,
        );
    }

    /**
     * Label and value, two on a line.
     *
     * @return list<array{label: string, value: string}>
     */
    private function facts(TestSession $session): array
    {
        $clock = static fn (string $time): string => str_replace(':', '.', $time);
        $label = trim((string) $session->label);
        $values = [
            'date' => DayLabel::of($session->test_date),
            'room' => $session->room->name,
            'time' => $clock($session->starts_at).'–'.$clock($session->ends_at),
            'wave' => $session->wave?->translated('name', 'id') ?? Copy::get('TesDaftarHadir.waveAll'),
            ...($label === '' ? [] : ['session' => $label]),
        ];

        return array_map(
            static fn (string $key, string $value): array => ['label' => Copy::get('TesDaftarHadir.facts.'.$key), 'value' => $value],
            array_keys($values),
            array_values($values),
        );
    }

    /**
     * The participants in seat order, with the seat number staff see on the screen (gaps stay gaps).
     *
     * @return list<SheetRow>
     */
    private function rows(TestSession $session): array
    {
        return array_values(TestAssignment::query()
            ->where('session_id', $session->id)
            ->whereHas('registration', static fn (Builder $query) => $query->where('status', '!=', RegistrationStatus::Cancelled->value))
            ->with(['registration.student', 'registration.classType'])
            ->orderByRaw('seat_number asc nulls last')
            ->orderBy('id')
            ->get()
            ->values()
            ->map(fn (TestAssignment $seat, int $index): array => $this->row($seat, $seat->registration, $index + 1))
            ->all());
    }

    /**
     * @return SheetRow
     */
    private function row(TestAssignment $seat, Registration $registration, int $position): array
    {
        return [
            'position' => $position,
            'seat' => $seat->seat_number,
            'number' => $registration->registration_number,
            'name' => $registration->student->full_name,
            'gender' => $registration->student->gender->value,
            'classType' => (string) $registration->classType->translated('name', 'id'),
            'note' => in_array($seat->status, [AssignmentStatus::Present, AssignmentStatus::Absent, AssignmentStatus::Finished], true)
                ? $seat->status->label()
                : '',
        ];
    }

    private function setting(string $key): string
    {
        $value = $this->settings->get($key);

        return is_string($value) ? trim($value) : '';
    }
}
