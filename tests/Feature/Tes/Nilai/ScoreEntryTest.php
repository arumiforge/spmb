<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestResultVersion;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Models\TestSummary;
use App\Modules\Tes\Scores\ScoreApproval;
use App\Modules\Tes\Scores\ScoreEntry;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Audit\AuditEvent;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

/*
 * Entering test values per session (R15b, D-123, D-155) and the attendance that cannot be undone while values exist
 * (D-270).
 */

beforeEach(function (): void {
    school('a');
    $this->by = StaffAccounts::make(SchoolRole::PetugasTes)->id;
});

it('saves drafts with a version each, one event per applicant and the totals', function (): void {
    [$session, [$first, $second]] = Scores::session(2, $this->by);
    $academic = Scores::component($session, 'Akademik', '2');
    $interview = Scores::component($session, 'Wawancara', '1');
    $reading = Scores::gradeComponent($session, 'Baca tulis', 'A', 'B');

    $saved = resolve(ScoreEntry::class)->save($session, [
        $first->id => ['values' => [$academic->id => '87,5', $interview->id => 60, $reading->id => 'b'], 'note' => "  Datang\nterlambat "],
        $second->id => ['values' => [$academic->id => '100']],
    ], $this->by);

    expect([$saved->values, $saved->notes, $saved->registrations])->toBe([4, 1, 2]);

    $result = Scores::result($first, $academic);
    expect($result?->only(['score', 'grade', 'status', 'note', 'version', 'entered_by', 'session_id']))->toBe([
        'score' => '87.50', 'grade' => null, 'status' => ResultStatus::Draft, 'note' => 'Datang terlambat', 'version' => 1,
        'entered_by' => $this->by, 'session_id' => $session->id,
    ])
        ->and(Scores::result($first, $reading)?->grade)->toBe('B')
        ->and(TestResultVersion::query()->count())->toBe(4);

    $events = Scores::events($first);
    expect($events)->toHaveCount(1)
        ->and($events[0]->event)->toBe(AuditEvent::ScoreEntered)
        ->and($events[0]->old_values)->toEqual(['session_id' => $session->id, 'scores' => ['Akademik: –', 'Wawancara: –', 'Baca tulis: –'], 'score_note' => null])
        ->and($events[0]->new_values)->toEqual(['session_id' => $session->id, 'scores' => ['Akademik: 87,5', 'Wawancara: 60', 'Baca tulis: B'], 'score_note' => 'Datang terlambat'])
        ->and(Scores::events($second))->toHaveCount(1);

    $summary = TestSummary::query()->where('registration_id', $first->id)->sole();
    expect($summary->only(['total', 'weighted_total', 'status', 'published_at']))
        ->toBe(['total' => '147.50', 'weighted_total' => '78.33', 'status' => ResultStatus::Draft, 'published_at' => null]);
});

it('changes only what differs and clears a draft with an empty value', function (): void {
    [$session, [$registration]] = Scores::session(1, $this->by);
    $a = Scores::component($session, 'Akademik', '1');
    $b = Scores::component($session, 'Wawancara', '1');
    Scores::enter($session, $registration, [$a->id => '80', $b->id => '70'], $this->by);

    $same = resolve(ScoreEntry::class)->save($session, [$registration->id => ['values' => [$a->id => '80,00', $b->id => '70'], 'note' => '']], $this->by);
    expect([$same->values, $same->notes, $same->registrations])->toBe([0, 0, 0])
        ->and(TestResultVersion::query()->count())->toBe(2)
        ->and(Scores::events($registration))->toHaveCount(1);

    Scores::enter($session, $registration, [$a->id => ' ', $b->id => '70'], $this->by);

    expect(Scores::result($registration, $a)?->only(['score', 'version']))->toBe(['score' => null, 'version' => 2])
        ->and(Scores::result($registration, $b)?->version)->toBe(1)
        ->and(Scores::events($registration)[1]->new_values['scores'])->toBe(['Akademik: –'])
        ->and(TestSummary::query()->sole()->total)->toBe('70.00')
        ->and(TestResultVersion::query()->where('test_result_id', Scores::result($registration, $a)?->id)->orderBy('version')->pluck('score')->all())->toBe(['80.00', null]);
});

it('fails the whole save when one value is wrong', function (string $typed): void {
    [$session, [$first, $second]] = Scores::session(2, $this->by);
    $score = Scores::component($session, 'Akademik');
    $grade = Scores::gradeComponent($session, 'Sikap', 'A', 'B');

    $errors = Scores::errors(fn () => resolve(ScoreEntry::class)->save($session, [
        $first->id => ['values' => [$score->id => '90', $grade->id => 'A']],
        $second->id => ['values' => [$score->id => $typed, $grade->id => 'Z']],
    ], $this->by));

    expect(array_keys($errors))->toBe(["rows.{$second->id}.values.{$score->id}", "rows.{$second->id}.values.{$grade->id}"])
        ->and($errors["rows.{$second->id}.values.{$score->id}"])->toContain('0 sampai 100')
        ->and($errors["rows.{$second->id}.values.{$grade->id}"])->toContain('A, B')
        ->and(TestResult::query()->count())->toBe(0)
        ->and(TestSummary::query()->count())->toBe(0)
        ->and(Scores::events($first))->toBe([]);
})->with(['100,01', '-1', '90,123', 'sembilan']);

it('takes values only of applicants recorded present or finished', function (?AssignmentStatus $status, bool $allowed): void {
    [$session, [$registration]] = Scores::session(1, $this->by, $status);
    $component = Scores::component($session, 'Akademik');
    $save = fn () => Scores::enter($session, $registration, [$component->id => '80'], $this->by);

    if ($allowed) {
        $save();
        expect(Scores::result($registration, $component)?->score)->toBe('80.00');
    } else {
        expect(Scores::errors($save))->toBe(['rows.'.$registration->id => __('Nilai.errors.notPresent')])
            ->and(TestResult::query()->exists())->toBeFalse();
    }
})->with([
    'pending' => [null, false],
    'absent' => [AssignmentStatus::Absent, false],
    'present' => [AssignmentStatus::Present, true],
    'finished' => [AssignmentStatus::Finished, true],
]);

it('refuses applicants of another session, cancelled ones and unknown ones', function (): void {
    [$session, [$registration]] = Scores::session(1, $this->by);
    $component = Scores::component($session, 'Akademik');
    $other = TestSession::factory()->for($session->academicYear, 'academicYear')->create();
    $row = ['values' => [$component->id => '80']];
    $entry = resolve(ScoreEntry::class);

    expect(Scores::errors(fn () => $entry->save($other, [$registration->id => $row], $this->by)))->toBe(['rows.'.$registration->id => __('Nilai.errors.notSeated')])
        ->and(Scores::errors(fn () => $entry->save($session, [999999 => $row], $this->by)))->toBe(['rows.999999' => __('Nilai.errors.gone')]);

    $registration->newQuery()->whereKey($registration->id)->toBase()->update(['status' => RegistrationStatus::Cancelled->value]);
    expect(Scores::errors(fn () => $entry->save($session, [$registration->id => $row], $this->by)))->toBe(['rows.'.$registration->id => __('Nilai.errors.gone')]);
});

it('refuses components that are off or belong to another year', function (): void {
    [$session, [$registration]] = Scores::session(1, $this->by);
    $off = Scores::component($session, 'Lama');
    $off->update(['is_active' => false]);
    $foreign = Scores::component(TestSession::factory()->create(), 'Tahun lain');

    $errors = Scores::errors(fn () => Scores::enter($session, $registration, [$off->id => '80', $foreign->id => '80'], $this->by));

    expect(array_values($errors))->toBe([__('Nilai.errors.component'), __('Nilai.errors.component')]);
});

it('changes only drafts', function (): void {
    [$session, [$registration]] = Scores::session(1, $this->by);
    $approved = Scores::component($session, 'Akademik');
    $draft = Scores::component($session, 'Wawancara');
    Scores::enter($session, $registration, [$approved->id => '80'], $this->by);
    resolve(ScoreApproval::class)->approve([(int) Scores::result($registration, $approved)?->id], $this->by);

    $field = 'rows.'.$registration->id;
    expect(Scores::errors(fn () => Scores::enter($session, $registration, [$approved->id => '90', $draft->id => '70'], $this->by)))->toBe([$field.'.values.'.$approved->id => __('Nilai.errors.locked')])
        ->and(Scores::errors(fn () => Scores::enter($session, $registration, [$draft->id => '70'], $this->by, 'Catatan')))->toBe([$field.'.note' => __('Nilai.errors.noteLocked')]);

    // The unchanged approved value may be sent along.
    Scores::enter($session, $registration, [$approved->id => '80', $draft->id => '70'], $this->by);

    expect(Scores::result($registration, $approved)?->only(['score', 'status', 'version']))->toBe(['score' => '80.00', 'status' => ResultStatus::Approved, 'version' => 2])
        ->and(Scores::result($registration, $draft)?->score)->toBe('70.00');
});

it('keeps one note for the applicant on every result', function (): void {
    [$session, [$registration]] = Scores::session(1, $this->by);
    $a = Scores::component($session, 'Akademik');
    $b = Scores::component($session, 'Wawancara');
    $field = 'rows.'.$registration->id.'.note';

    expect(Scores::errors(fn () => Scores::enter($session, $registration, [], $this->by, 'Tenang')))->toBe([$field => __('Nilai.errors.noteNeedsScore')])
        ->and(Scores::errors(fn () => Scores::enter($session, $registration, [$a->id => '80'], $this->by, str_repeat('a', 256))))->toHaveKey($field);

    Scores::enter($session, $registration, [$a->id => '80'], $this->by, 'Tenang');
    Scores::enter($session, $registration, [$b->id => '70'], $this->by);
    expect(TestResult::query()->pluck('note')->all())->toBe(['Tenang', 'Tenang']);

    Scores::enter($session, $registration, [], $this->by, 'Sangat tenang');
    $events = Scores::events($registration);
    expect(TestResult::query()->pluck('note')->unique()->all())->toBe(['Sangat tenang'])
        ->and(end($events)->new_values)->toEqual(['session_id' => $session->id, 'scores' => [], 'score_note' => 'Sangat tenang']);
});

it('refuses anything that is not a sheet', function (array $rows): void {
    [$session] = Scores::session(1, $this->by);

    expect(array_keys(Scores::errors(fn () => resolve(ScoreEntry::class)->save($session, $rows, $this->by))))->toBe(['rows']);
})->with([
    'nothing' => [[]],
    'text key' => [['x' => ['values' => []]]],
    'row is text' => [[1 => 'x']],
    'values are text' => [[1 => ['values' => 'x']]],
    'value is a list' => [[1 => ['values' => [1 => ['80']]]]],
    'component is text' => [[1 => ['values' => ['x' => '80']]]],
    'note is a list' => [[1 => ['note' => ['x']]]],
]);

it('keeps the attendance while the applicant has a value (D-270)', function (AssignmentStatus $to): void {
    [$session, [$registration]] = Scores::session(1, $this->by);
    $component = Scores::component($session, 'Akademik');
    Scores::enter($session, $registration, [$component->id => '80'], $this->by);
    $seats = resolve(SeatService::class);

    expect(Scores::errors(fn () => $seats->record($registration, $to, $this->by, $session)))->toBe([SeatService::ERROR_KEY => __('TesKursi.errors.hasScores')])
        ->and(TestAssignment::query()->sole()->status)->toBe(AssignmentStatus::Present);

    // Present and finished stay free to change; an emptied draft no longer holds the attendance.
    $seats->record($registration, AssignmentStatus::Finished, $this->by, $session);
    Scores::enter($session, $registration, [$component->id => ''], $this->by);
    $seats->record($registration, $to, $this->by, $session);

    expect(TestAssignment::query()->sole()->status)->toBe($to);
})->with([AssignmentStatus::Pending, AssignmentStatus::Absent]);
