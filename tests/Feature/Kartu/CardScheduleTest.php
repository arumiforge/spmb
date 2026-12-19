<?php

declare(strict_types=1);

use App\Modules\Kartu\Cards\CardDocument;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusSchedule;
use App\Modules\Pendaftaran\Models\Registration;
use App\Pdf\PdfHtml;
use Tests\Support\Applicants;

/*
 * The "Jadwal Tes" line on the registration card (D-062): read through the StatusSchedule contract, shown only when the
 * applicant has a seat the school has made visible; nothing when the test module is off.
 */

/** @return array{schedule: string|null, html: string, locale: string} the card's schedule line, its HTML and the locale the contract saw */
function kartuScheduleCard(): array
{
    $registration = Applicants::registration(['full_name' => 'Budi Jadwal Kartu']);
    $card = resolve(CardTokenService::class)->tokenFor($registration);
    $document = resolve(CardDocument::class)->build($registration, $card);

    return [
        'schedule' => $document->data['schedule'],
        'html' => resolve(PdfHtml::class)->render($document),
        'locale' => app()->getLocale(),
    ];
}

/** @param array<string, mixed>|null $seat */
function kartuFakeSchedule(?array $seat): object
{
    $fake = new class($seat) implements StatusSchedule
    {
        public ?string $seenLocale = null;

        /** @param array<string, mixed>|null $seat */
        public function __construct(private readonly ?array $seat) {}

        public function forApplicant(Registration $registration): ?array
        {
            $this->seenLocale = app()->getLocale();

            /** @var array{scheduled: bool, visible: bool, date: string|null, dateLabel: string|null, time: string|null, room: string|null, location: string|null, status: string|null, statusLabel: string|null, instructions: string|null}|null */
            return $this->seat;
        }
    };

    app()->instance(StatusSchedule::class, $fake);

    return $fake;
}

/** @return array<string, mixed> */
function kartuScheduleSeat(bool $scheduled = true, bool $visible = true): array
{
    return [
        'scheduled' => $scheduled,
        'visible' => $visible,
        'date' => '2027-07-05',
        'dateLabel' => 'Senin, 5 Juli 2027',
        'time' => '08.00–10.00',
        'room' => 'Ruang Contoh 1',
        'location' => null,
        'status' => 'scheduled',
        'statusLabel' => 'Terjadwal',
        'instructions' => null,
    ];
}

beforeEach(function (): void {
    school('a');
    app()->forgetInstance(StatusSchedule::class);
    unset(app()[StatusSchedule::class]);
});

it('shows no schedule line when the test module does not bind the contract', function (): void {
    $card = kartuScheduleCard();

    expect($card['schedule'])->toBeNull()
        ->and($card['html'])->not->toContain('Jadwal Tes');
});

it('shows the schedule line for a visible seat, read in Indonesian', function (): void {
    app()->setLocale('en');
    $fake = kartuFakeSchedule(kartuScheduleSeat());

    $card = kartuScheduleCard();

    expect($card['schedule'])->toBe('Senin, 5 Juli 2027, 08.00–10.00, Ruang Contoh 1')
        ->and($card['html'])->toContain('Jadwal Tes')->toContain('Senin, 5 Juli 2027, 08.00–10.00, Ruang Contoh 1')
        ->and($fake->seenLocale)->toBe('id')
        ->and($card['locale'])->toBe('en');
});

it('shows no schedule line without a visible seat', function (?array $seat): void {
    kartuFakeSchedule($seat);

    $card = kartuScheduleCard();

    expect($card['schedule'])->toBeNull()
        ->and($card['html'])->not->toContain('Jadwal Tes');
})->with([
    'module off' => [null],
    'not scheduled' => [kartuScheduleSeat(scheduled: false)],
    'not visible' => [kartuScheduleSeat(visible: false)],
]);
