<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pendaftaran\Availability\AvailabilityResult;
use App\Modules\Pendaftaran\Availability\ClosedReason;
use App\Modules\Pendaftaran\Availability\RegistrationAvailability;
use App\Modules\Pendaftaran\Contracts\RegistrationGate;
use App\Modules\Pendaftaran\Enums\RegistrationChannel;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationCounter;
use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Enums\WaveStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use App\Platform\Settings\Contracts\SchoolSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\Applicants;

beforeEach(function (): void {
    school('a');
});

function availability(): RegistrationAvailability
{
    return resolve(RegistrationAvailability::class);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function availabilityWave(array $attributes = [], ?AcademicYear $year = null): RegistrationWave
{
    $year ??= AcademicYear::current() ?? AcademicYear::factory()->current()->create();
    $number = (int) RegistrationWave::withTrashed()->where('academic_year_id', $year->id)->max('number') + 1;

    return RegistrationWave::factory()->number($number)->for($year, 'academicYear')->create($attributes);
}

/**
 * @param  array<string, mixed>  $registration
 */
function availabilityApplicant(RegistrationWave $wave, array $registration = []): Registration
{
    $class = ClassType::query()->first() ?? ClassType::factory()->create();

    return Applicants::registration(['nik' => null, 'nisn' => null], ['channel' => RegistrationChannel::Public, ...$registration], $wave, $class);
}

function availabilityPlanLimit(int $applicants): void
{
    $school = School::current();
    assert($school instanceof School);
    $plan = Plan::query()->create(['code' => 'pendaftar-'.$applicants, 'name' => 'Pendaftar '.$applicants]);
    $plan->setLimit(PlanLimitKey::ApplicantsPerYear, $applicants);
    $school->forceFill(['plan_id' => $plan->id])->save();
    resolve(PlanLimits::class)->flush();
}

it('is open with the current year and its open wave', function (): void {
    $wave = availabilityWave();
    $result = availability()->check();

    expect($result->open)->toBeTrue()
        ->and($result->reason)->toBeNull()
        ->and($result->message)->toBeNull()
        ->and($result->wave?->id)->toBe($wave->id)
        ->and($result->academicYear?->id)->toBe($wave->academic_year_id);
});

it('closes when online registration is switched off, before any other check', function (): void {
    resolve(SchoolSettings::class)->set('registration.online_open', false);

    $result = availability()->check();

    expect($result->open)->toBeFalse()
        ->and($result->reason)->toBe(ClosedReason::OnlineClosed)
        ->and($result->message)->toBe(__('PendaftaranAturan.closed.online_closed'));
});

it('closes when the subscription gate refuses, with the gate\'s own text', function (?string $reason, string $expected): void {
    availabilityWave();
    app()->instance(RegistrationGate::class, new readonly class($reason) implements RegistrationGate
    {
        public function __construct(private ?string $text) {}

        public function allows(): bool
        {
            return false;
        }

        public function reason(): ?string
        {
            return $this->text;
        }
    });

    $result = availability()->check();

    expect($result->reason)->toBe(ClosedReason::Gate)
        ->and($result->message)->toBe($expected === 'default' ? __('PendaftaranAturan.closed.gate') : $expected);
})->with([
    'own text' => ['Langganan sekolah sedang berhenti.', 'Langganan sekolah sedang berhenti.'],
    'no text' => [null, 'default'],
]);

it('closes without a current academic year', function (): void {
    AcademicYear::factory()->create();

    expect(availability()->check()->reason)->toBe(ClosedReason::NoAcademicYear);
});

it('closes when no active wave is open now, naming the next opening', function (): void {
    availabilityWave(['opens_at' => now()->subWeeks(3), 'closes_at' => now()->subWeek()]);
    availabilityWave(['opens_at' => now()->addDays(2)->startOfMinute(), 'closes_at' => now()->addWeeks(2)]);
    availabilityWave(['opens_at' => now()->addDay()->startOfMinute(), 'closes_at' => now()->addWeeks(2), 'is_active' => false]);
    availabilityWave(['opens_at' => now()->subDay(), 'closes_at' => now()->addDay(), 'is_active' => false]);

    $result = availability()->check();

    expect($result->reason)->toBe(ClosedReason::NoOpenWave)
        ->and($result->nextOpening?->equalTo(now()->addDays(2)->startOfMinute()))->toBeTrue()
        ->and($result->nextOpening?->getTimezone()->getName())->toBe('Asia/Jakarta');
});

it('ignores the waves of other years', function (): void {
    availabilityWave();
    availabilityWave([], AcademicYear::factory()->create());
    AcademicYear::query()->update(['is_current' => false]);
    AcademicYear::factory()->current()->create();

    expect(availability()->check()->reason)->toBe(ClosedReason::NoOpenWave);
});

it('opens and closes at local midnight in the school\'s time zone', function (): void {
    resolve(SchoolSettings::class)->set('school.timezone', 'Asia/Jayapura');
    $time = resolve(SchoolTime::class);
    availabilityWave([
        'opens_at' => $time->toUtc('2027-06-01 00:00'),
        'closes_at' => $time->toUtc('2027-06-30 23:59'),
    ]);

    // 2027-06-01 00:00 WIT is 2027-05-31 15:00 UTC.
    $this->travelTo(CarbonImmutable::parse('2027-05-31 14:59:59', 'UTC'));
    $before = availability()->check();

    expect($before->reason)->toBe(ClosedReason::NoOpenWave)
        ->and($before->nextOpening?->format('Y-m-d H:i e'))->toBe('2027-06-01 00:00 Asia/Jayapura')
        ->and($before->nextOpeningMessage())->toBe('Pendaftaran berikutnya dibuka 1 Juni 2027 pukul 00.00 WIT.');

    $this->travelTo(CarbonImmutable::parse('2027-05-31 15:00:00', 'UTC'));
    expect(availability()->check()->open)->toBeTrue();

    $this->travelTo(CarbonImmutable::parse('2027-06-30 14:59:00', 'UTC'));
    expect(availability()->check()->open)->toBeTrue();

    $this->travelTo(CarbonImmutable::parse('2027-06-30 15:00:00', 'UTC'));
    $after = availability()->check();
    expect($after->reason)->toBe(ClosedReason::NoOpenWave)
        ->and($after->nextOpening)->toBeNull()
        ->and($after->nextOpeningMessage())->toBeNull();
});

it('closes a wave in close mode when its registrations reach the quota', function (): void {
    $wave = availabilityWave(['quota_mode' => QuotaMode::Close, 'quota' => 2]);
    availabilityApplicant($wave);
    availabilityApplicant($wave, ['status' => RegistrationStatus::Cancelled]);
    availabilityApplicant($wave, ['channel' => RegistrationChannel::Admin])->delete();

    expect(availability()->isFull($wave))->toBeFalse()
        ->and(availability()->check()->open)->toBeTrue();

    availabilityApplicant($wave, ['channel' => RegistrationChannel::Admin]);
    $result = availability()->check();

    expect(availability()->isFull($wave))->toBeTrue()
        ->and(availability()->status($wave))->toBe(WaveStatus::Closed)
        ->and($result->reason)->toBe(ClosedReason::WaveFull)
        ->and($result->wave?->id)->toBe($wave->id);
});

it('counts only online registrations against the online quota', function (): void {
    $wave = availabilityWave(['quota_mode' => QuotaMode::OnlineLimit, 'quota' => 3, 'online_quota' => 1]);
    availabilityApplicant($wave, ['channel' => RegistrationChannel::Admin]);
    availabilityApplicant($wave, ['channel' => RegistrationChannel::Admin]);
    availabilityApplicant($wave, ['channel' => RegistrationChannel::Admin]);
    availabilityApplicant($wave, ['status' => RegistrationStatus::Cancelled]);

    expect(availability()->isFull($wave))->toBeFalse();

    availabilityApplicant($wave);

    expect(availability()->isFull($wave))->toBeTrue()
        ->and(availability()->check()->reason)->toBe(ClosedReason::WaveFull);
});

it('never closes a wave without a quota mode or quota', function (QuotaMode $mode, ?int $quota, ?int $online): void {
    $wave = availabilityWave(['quota_mode' => $mode, 'quota' => $quota, 'online_quota' => $online]);
    availabilityApplicant($wave);
    availabilityApplicant($wave);

    expect(availability()->isFull($wave))->toBeFalse()
        ->and(availability()->status($wave))->toBe(WaveStatus::Open);
})->with([
    'none with numbers' => [QuotaMode::None, 1, 1],
    'close without quota' => [QuotaMode::Close, null, null],
    'online limit without online quota' => [QuotaMode::OnlineLimit, 1, null],
]);

it('moves on to another open wave when one is full and names the next opening when all are', function (): void {
    $full = availabilityWave(['quota_mode' => QuotaMode::Close, 'quota' => 1]);
    availabilityApplicant($full);
    $later = availabilityWave(['opens_at' => now()->addMonth()->startOfMinute(), 'closes_at' => now()->addMonths(2)]);

    $result = availability()->check();

    expect($result->reason)->toBe(ClosedReason::WaveFull)
        ->and($result->nextOpening?->equalTo($later->opens_at))->toBeTrue();

    $open = availabilityWave();

    expect(availability()->check()->wave?->id)->toBe($open->id);
});

it('checks the wave the applicant chose', function (): void {
    $first = availabilityWave();
    $closed = availabilityWave(['opens_at' => now()->addDay(), 'closes_at' => now()->addWeek()]);
    $full = availabilityWave(['quota_mode' => QuotaMode::Close, 'quota' => 1]);
    availabilityApplicant($full);

    expect(availability()->check(wave: $first)->wave?->id)->toBe($first->id)
        ->and(availability()->check($closed)->reason)->toBe(ClosedReason::NoOpenWave)
        ->and(availability()->check(wave: $full)->reason)->toBe(ClosedReason::WaveFull);
});

it('closes when the plan\'s applicants per year are reached, without cancelled or deleted ones (D-255)', function (): void {
    $wave = availabilityWave();
    availabilityPlanLimit(2);
    availabilityApplicant($wave);
    availabilityApplicant($wave, ['status' => RegistrationStatus::Cancelled]);
    availabilityApplicant($wave, ['channel' => RegistrationChannel::Admin])->delete();

    expect(availability()->check()->open)->toBeTrue()
        ->and(availability()->forStaff()->check()->open)->toBeTrue();

    availabilityApplicant($wave, ['channel' => RegistrationChannel::Admin]);

    expect(availability()->check()->reason)->toBe(ClosedReason::PlanLimit)
        ->and(availability()->forStaff()->check()->reason)->toBe(ClosedReason::PlanLimit);
});

it('closes when the number pattern has no free value left', function (): void {
    $wave = availabilityWave();
    resolve(SchoolSettings::class)->set('registration.number.format', 'A-{00}');
    RegistrationCounter::query()->create(['scope' => 'year:'.$wave->academic_year_id, 'last_number' => 99]);

    $result = availability()->check();

    expect($result->reason)->toBe(ClosedReason::NumbersExhausted)
        ->and($result->message)->toBe(__('PendaftaranAturan.closed.numbers_exhausted'));
});

it('repeats the checks inside the submit transaction with the wave locked', function (): void {
    $wave = availabilityWave(['quota_mode' => QuotaMode::Close, 'quota' => 1]);

    $open = DB::connection('tenant')->transaction(fn (): AvailabilityResult => availability()->lockForSubmit($wave));

    expect($open->open)->toBeTrue()
        ->and($open->wave?->id)->toBe($wave->id);

    availabilityApplicant($wave);
    $full = DB::connection('tenant')->transaction(fn (): AvailabilityResult => availability()->lockForSubmit($wave));

    expect($full->reason)->toBe(ClosedReason::WaveFull);

    $wave->update(['is_active' => false]);
    $off = DB::connection('tenant')->transaction(fn (): AvailabilityResult => availability()->lockForSubmit($wave));

    expect($off->reason)->toBe(ClosedReason::NoOpenWave);

    $wave->delete();
    $gone = DB::connection('tenant')->transaction(fn (): AvailabilityResult => availability()->lockForSubmit($wave));

    expect($gone->reason)->toBe(ClosedReason::NoOpenWave);
});

it('lets staff in while online registration is switched off', function (): void {
    $wave = availabilityWave();
    resolve(SchoolSettings::class)->set('registration.online_open', false);

    $staff = availability()->forStaff()->check();

    expect(availability()->check()->reason)->toBe(ClosedReason::OnlineClosed)
        ->and(availability()->isForStaff())->toBeFalse()
        ->and(availability()->forStaff()->isForStaff())->toBeTrue()
        ->and($staff->open)->toBeTrue()
        ->and($staff->wave?->id)->toBe($wave->id);
});

it('never counts a wave in online limit mode as full for staff', function (): void {
    $wave = availabilityWave(['quota_mode' => QuotaMode::OnlineLimit, 'quota' => 1, 'online_quota' => 1]);
    availabilityApplicant($wave);
    availabilityApplicant($wave, ['channel' => RegistrationChannel::Admin]);

    $locked = DB::connection('tenant')->transaction(fn (): AvailabilityResult => availability()->forStaff()->lockForSubmit($wave));

    expect(availability()->isFull($wave))->toBeTrue()
        ->and(availability()->check()->reason)->toBe(ClosedReason::WaveFull)
        ->and(availability()->forStaff()->isFull($wave))->toBeFalse()
        ->and(availability()->forStaff()->check()->wave?->id)->toBe($wave->id)
        ->and($locked->open)->toBeTrue();
});

it('never counts a wave in close mode as full for staff (D-047)', function (): void {
    $wave = availabilityWave(['quota_mode' => QuotaMode::Close, 'quota' => 1]);
    availabilityApplicant($wave, ['channel' => RegistrationChannel::Admin]);

    expect(availability()->check()->reason)->toBe(ClosedReason::WaveFull)
        ->and(availability()->forStaff()->isFull($wave))->toBeFalse()
        ->and(availability()->forStaff()->check()->wave?->id)->toBe($wave->id);
});

it('keeps every other closing rule for staff', function (): void {
    $wave = availabilityWave();
    availabilityApplicant($wave, ['channel' => RegistrationChannel::Admin]);
    availabilityPlanLimit(1);

    expect(availability()->forStaff()->check()->reason)->toBe(ClosedReason::PlanLimit);

    $wave->update(['is_active' => false]);

    expect(availability()->forStaff()->check()->reason)->toBe(ClosedReason::NoOpenWave);

    AcademicYear::query()->update(['is_current' => false]);

    expect(availability()->forStaff()->check()->reason)->toBe(ClosedReason::NoAcademicYear);
});

it('locks only inside a transaction', function (): void {
    availability()->lockForSubmit(availabilityWave());
})->throws(LogicException::class);

it('has a friendly message for every reason in every language', function (string $locale): void {
    app()->setLocale($locale);

    foreach (ClosedReason::cases() as $reason) {
        expect($reason->message())->not->toBe('PendaftaranAturan.closed.'.$reason->value)->not->toBe('');
    }
})->with(['id', 'en', 'ar']);
