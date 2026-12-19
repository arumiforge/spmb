<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Availability;

use App\Modules\Pendaftaran\Contracts\RegistrationGate;
use App\Modules\Pendaftaran\Enums\RegistrationChannel;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Numbering\RegistrationNumberStrategy;
use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Enums\WaveStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use App\Platform\Settings\Contracts\SchoolSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use LogicException;

/**
 * Whether the public registration form accepts a registration now (D-243). The checks run in this order and the first
 * failing one is the reason: `registration.online_open` is on; the RegistrationGate allows; an academic year is
 * current; an active wave of that year is open now (wave times are instants, entered in the school's time zone); the
 * wave is not full (D-047); `plan.applicants_per_year` is not reached (cancelled and deleted registrations do not
 * count, D-255); the number sequence has a free value.
 *
 * Wave quota (D-047): `close` counts the wave's registrations that are not cancelled (deleted ones never count)
 * against `quota`; `online_limit` counts only `channel = public` ones against `online_quota`; `none` never closes.
 * Classes have no quota in R11 (D-243): the class argument is accepted so a later class quota needs no new signature.
 *
 * lockForSubmit() repeats the checks inside the submit transaction with the year and wave rows locked, so two last
 * applicants cannot both pass a quota. Stateless (Octane-safe).
 *
 * forStaff() gives the rules of the staff backup form (R13, D-254): the online switch does not apply and a wave is
 * never full, because staff can always register at school (D-047). Every other check stays: the gate, a current year,
 * an open wave, the plan limit and the number sequence.
 */
final readonly class RegistrationAvailability
{
    public function __construct(
        private SchoolSettings $settings,
        private RegistrationGate $gate,
        private PlanLimits $limits,
        private RegistrationNumberStrategy $numbers,
        private SchoolTime $time,
        private bool $staff = false,
    ) {}

    /** The same checks for a registration staff enter through the backup form (R13, D-254). */
    public function forStaff(): self
    {
        return new self($this->settings, $this->gate, $this->limits, $this->numbers, $this->time, staff: true);
    }

    /** Whether this instance checks for the staff backup form. */
    public function isForStaff(): bool
    {
        return $this->staff;
    }

    /**
     * The form's state now. With `$wave`, that wave must be the open one; without, the first open active wave of the
     * current year that is not full is used. Quotas count per wave.
     */
    public function check(?RegistrationWave $wave = null): AvailabilityResult
    {
        return $this->evaluate($wave);
    }

    /**
     * check() again inside the caller's submit transaction, with the academic year and wave rows locked (`FOR
     * UPDATE`) until it ends. The result carries the locked wave.
     *
     * @throws LogicException when no transaction is open
     */
    public function lockForSubmit(RegistrationWave $wave): AvailabilityResult
    {
        if (RegistrationWave::query()->getConnection()->transactionLevel() === 0) {
            throw new LogicException('lockForSubmit() runs only inside the submit transaction.');
        }

        AcademicYear::query()->whereKey($wave->academic_year_id)->lockForUpdate()->first();
        $locked = RegistrationWave::query()->whereKey($wave->id)->lockForUpdate()->first();

        if (! $locked instanceof RegistrationWave) {
            return $this->evaluate(null, missingWave: true);
        }

        return $this->evaluate($locked);
    }

    /**
     * Whether the wave reached its quota (D-047); shown as "Penuh" (RegistrationWave::status(full: true)). Never for
     * staff: they can always register at school (D-047).
     */
    public function isFull(RegistrationWave $wave): bool
    {
        if ($this->staff) {
            return false;
        }

        return match ($wave->quota_mode) {
            QuotaMode::None => false,
            QuotaMode::OnlineLimit => $wave->online_quota !== null
                && $this->countInWave($wave, publicOnly: true) >= $wave->online_quota,
            QuotaMode::Close => $wave->quota !== null && $this->countInWave($wave, publicOnly: false) >= $wave->quota,
        };
    }

    /** The wave's derived status with its quota applied (D-121, D-243). */
    public function status(RegistrationWave $wave): WaveStatus
    {
        return $wave->status(now(), $this->isFull($wave));
    }

    private function evaluate(?RegistrationWave $chosen, bool $missingWave = false): AvailabilityResult
    {
        if (! $this->staff && $this->settings->get('registration.online_open') === false) {
            return AvailabilityResult::closed(ClosedReason::OnlineClosed);
        }

        if (! $this->gate->allows()) {
            return AvailabilityResult::closed(ClosedReason::Gate, message: $this->gate->reason());
        }

        $year = AcademicYear::current();

        if (! $year instanceof AcademicYear) {
            return AvailabilityResult::closed(ClosedReason::NoAcademicYear);
        }

        $now = CarbonImmutable::now();
        /** @var Collection<int, RegistrationWave> $waves */
        $waves = $year->waves()->active()->ordered()->get();
        $open = $waves->filter(
            fn (RegistrationWave $wave): bool => ! $missingWave
                && $wave->status($now) === WaveStatus::Open
                && (! $chosen instanceof RegistrationWave || $wave->id === $chosen->id),
        );

        if ($open->isEmpty()) {
            return AvailabilityResult::closed(ClosedReason::NoOpenWave, $this->nextOpening($waves, $now), year: $year);
        }

        // A chosen (and locked) wave is checked as passed in, not as loaded above.
        $candidates = $chosen instanceof RegistrationWave ? collect([$chosen]) : $open;
        $wave = $candidates->first(fn (RegistrationWave $wave): bool => ! $this->isFull($wave));

        if (! $wave instanceof RegistrationWave) {
            return AvailabilityResult::closed(
                ClosedReason::WaveFull,
                $this->nextOpening($waves, $now),
                year: $year,
                wave: $candidates->first(),
            );
        }

        // Cancelled and deleted registrations do not count toward the plan's yearly limit (D-255), as for quotas.
        $count = Registration::query()
            ->where('academic_year_id', $year->id)
            ->where('status', '!=', RegistrationStatus::Cancelled->value)
            ->count();

        if (! $this->limits->allows(PlanLimitKey::ApplicantsPerYear, $count + 1)) {
            return AvailabilityResult::closed(ClosedReason::PlanLimit, year: $year, wave: $wave);
        }

        if (! $this->numbers->hasNext($year)) {
            return AvailabilityResult::closed(ClosedReason::NumbersExhausted, year: $year, wave: $wave);
        }

        return AvailabilityResult::open($year, $wave);
    }

    private function countInWave(RegistrationWave $wave, bool $publicOnly): int
    {
        return Registration::query()
            ->where('wave_id', $wave->id)
            ->where('status', '!=', RegistrationStatus::Cancelled->value)
            ->when($publicOnly, fn ($query) => $query->where('channel', RegistrationChannel::Public->value))
            ->count();
    }

    /**
     * The earliest opening after now among the year's active waves, in the school's time zone.
     *
     * @param  Collection<int, RegistrationWave>  $waves
     */
    private function nextOpening(Collection $waves, CarbonImmutable $now): ?CarbonImmutable
    {
        $next = $waves
            ->filter(fn (RegistrationWave $wave): bool => $wave->opens_at->gt($now))
            ->min(fn (RegistrationWave $wave): int => $wave->opens_at->getTimestamp());

        return is_int($next) ? CarbonImmutable::createFromTimestamp($next, $this->time->zone()) : null;
    }
}
