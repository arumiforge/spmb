<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestResultVersion;
use App\Modules\Tes\Models\TestSummary;
use App\Modules\Tes\Scores\ScoreApproval;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

/*
 * Approving values, opening them again with a reason and the committee's note (R15b, D-123, D-155, D-271).
 */

beforeEach(function (): void {
    school('a');
    $this->by = StaffAccounts::make(SchoolRole::AdminSekolah)->id;
});

it('approves drafts with a version each, one event per applicant and the summary status', function (): void {
    [$session, [$first, $second]] = Scores::session(2, $this->by);
    $a = Scores::component($session, 'Akademik', '1');
    $b = Scores::component($session, 'Wawancara', '1');
    Scores::enter($session, $first, [$a->id => '80', $b->id => '70'], $this->by);
    Scores::enter($session, $second, [$a->id => '60'], $this->by);
    $ids = TestResult::query()->orderBy('id')->pluck('id')->all();

    expect(resolve(ScoreApproval::class)->approve([...$ids, $ids[0]], $this->by))->toBe(3);

    $result = Scores::result($first, $a);
    expect($result?->only(['status', 'approved_by', 'version', 'published_at']))->toBe(['status' => ResultStatus::Approved, 'approved_by' => $this->by, 'version' => 2, 'published_at' => null])
        ->and($result?->approved_at)->not->toBeNull()
        ->and(TestResultVersion::query()->count())->toBe(6)
        ->and(TestSummary::query()->where('registration_id', $first->id)->sole()->status)->toBe(ResultStatus::Approved)
        ->and(TestSummary::query()->where('registration_id', $second->id)->sole()->status)->toBe(ResultStatus::Draft);

    $events = Scores::events($first);
    expect($events)->toHaveCount(2)
        ->and($events[1]->event)->toBe(AuditEvent::ScoreApproved)
        ->and($events[1]->new_values)->toBe(['scores' => ['Akademik: 80', 'Wawancara: 70']]);
});

it('approves nothing when one value cannot be approved', function (): void {
    [$session, [$registration]] = Scores::session(1, $this->by);
    $good = Scores::component($session, 'Akademik');
    $empty = Scores::component($session, 'Wawancara');
    $off = Scores::component($session, 'Lama');
    Scores::enter($session, $registration, [$good->id => '80', $empty->id => '70', $off->id => '60'], $this->by);
    Scores::enter($session, $registration, [$empty->id => ''], $this->by);
    $off->update(['is_active' => false]);
    $id = static fn ($component): int => (int) Scores::result($registration, $component)?->id;
    $approval = resolve(ScoreApproval::class);
    $name = $registration->student->full_name;

    foreach ([[$empty, 'noValue'], [$off, 'inactive']] as [$component, $key]) {
        expect(Scores::errors(fn () => $approval->approve([$id($good), $id($component)], $this->by)))
            ->toBe(['results' => __('Nilai.errors.'.$key, ['component' => $component->name, 'name' => $name])]);
    }

    expect(Scores::errors(fn () => $approval->approve([$id($good), 999999], $this->by)))->toBe(['results' => __('Nilai.errors.notFound')])
        ->and(Scores::errors(fn () => $approval->approve([], $this->by)))->toBe(['results' => __('Nilai.errors.nothingChosen')])
        ->and(TestResult::query()->where('status', ResultStatus::Approved)->exists())->toBeFalse();

    $approval->approve([$id($good)], $this->by);
    expect(Scores::errors(fn () => $approval->approve([$id($good)], $this->by)))
        ->toBe(['results' => __('Nilai.errors.notDraft', ['component' => 'Akademik', 'name' => $name])]);
});

it('opens approved and published values again with the reason', function (ResultStatus $status): void {
    [$session, [$registration]] = Scores::session(1, $this->by);
    $component = Scores::component($session, 'Akademik');
    Scores::enter($session, $registration, [$component->id => '80'], $this->by);
    $result = Scores::result($registration, $component);
    $result?->fill(['status' => $status, 'approved_by' => $this->by, 'approved_at' => now(), 'published_at' => $status === ResultStatus::Published ? now() : null])->save();

    expect(resolve(ScoreApproval::class)->reopen([(int) $result?->id], '  Salah ketik  ', $this->by))->toBe(1)
        ->and($result?->refresh()->only(['score', 'status', 'approved_by', 'approved_at', 'published_at', 'version']))
        ->toBe(['score' => '80.00', 'status' => ResultStatus::Draft, 'approved_by' => null, 'approved_at' => null, 'published_at' => null, 'version' => 2])
        ->and(TestResultVersion::query()->latest('id')->first()?->reason)->toBe('Salah ketik');

    $events = Scores::events($registration);
    expect(end($events)->event)->toBe(AuditEvent::ScoreReopened)
        ->and(end($events)->new_values)->toEqual(['scores' => ['Akademik: 80'], 'score_reason' => 'Salah ketik'])
        ->and(TestSummary::query()->sole()->status)->toBe(ResultStatus::Draft);
})->with([ResultStatus::Approved, ResultStatus::Published]);

it('needs a reason of 5 to 255 characters and an approved value', function (): void {
    [$session, [$registration]] = Scores::session(1, $this->by);
    $component = Scores::component($session, 'Akademik');
    Scores::enter($session, $registration, [$component->id => '80'], $this->by);
    $ids = [(int) Scores::result($registration, $component)?->id];
    $approval = resolve(ScoreApproval::class);

    foreach (['', '  abcd ', str_repeat('a', 256)] as $reason) {
        expect(Scores::errors(fn () => $approval->reopen($ids, $reason, $this->by)))->toHaveKey('reason');
    }

    expect(Scores::errors(fn () => $approval->reopen($ids, 'Salah ketik', $this->by)))->toHaveKey('results');
});

it('refuses values of a cancelled registration', function (): void {
    [$session, [$registration]] = Scores::session(1, $this->by);
    $component = Scores::component($session, 'Akademik');
    Scores::enter($session, $registration, [$component->id => '80'], $this->by);
    $registration->newQuery()->whereKey($registration->id)->toBase()->update(['status' => RegistrationStatus::Cancelled->value]);

    expect(Scores::errors(fn () => resolve(ScoreApproval::class)->approve([(int) Scores::result($registration, $component)?->id], $this->by)))
        ->toBe(['results' => __('Nilai.errors.gone')]);
});

it('keeps the committee note through later totals and logs its change once', function (): void {
    [$session, [$registration]] = Scores::session(1, $this->by);
    $component = Scores::component($session, 'Akademik');
    $approval = resolve(ScoreApproval::class);

    expect($approval->recommend($registration, ' Perlu pendampingan '))->toBeTrue()
        ->and($approval->recommend($registration, 'Perlu pendampingan'))->toBeFalse()
        ->and(Scores::errors(fn () => $approval->recommend($registration, str_repeat('a', 256))))->toHaveKey('recommendation');

    Scores::enter($session, $registration, [$component->id => '80'], $this->by);
    $summary = TestSummary::query()->sole();

    expect($summary->only(['recommendation', 'total']))->toBe(['recommendation' => 'Perlu pendampingan', 'total' => '80.00'])
        ->and(AuditLog::query()->where('auditable_id', (string) $registration->id)->where('event', AuditEvent::Updated)->get()
            ->filter(static fn (AuditLog $log): bool => array_key_exists('recommendation', $log->new_values ?? []))->count())->toBe(1);

    $approval->recommend($registration, '');
    expect($summary->refresh()->recommendation)->toBeNull();
});
