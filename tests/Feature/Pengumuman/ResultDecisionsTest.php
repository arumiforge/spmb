<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Enums\ResultStatus;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Models\ResultOutcome;
use App\Modules\Pengumuman\Results\Decision;
use App\Modules\Pengumuman\Results\ResultDecisions;
use App\Modules\Pengumuman\Selection\ManualSelection;
use App\Modules\Pengumuman\Selection\SelectionStrategy;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use Tests\Support\Applicants;
use Tests\Support\Results;
use Tests\Support\StaffAccounts;

/*
 * The selection result of an applicant (R17, D-124, D-156): decided by staff as a draft, approved, attached to an
 * announcement, and opened again with a reason.
 */

beforeEach(function (): void {
    school('a');
    Results::outcomes();
    $this->by = StaffAccounts::make(SchoolRole::AdminSekolah)->id;
    $this->service = resolve(ResultDecisions::class);
});

it('gives every school three outcomes with its migration, of which only "Diterima" gives a place', function (): void {
    $rows = DB::connection('tenant')->transaction(function (): array {
        DB::connection('tenant')->statement('CREATE SCHEMA outcomes_probe');
        DB::connection('tenant')->statement('SET LOCAL search_path TO outcomes_probe');
        $default = DB::getDefaultConnection();
        DB::setDefaultConnection('tenant');
        (require database_path('migrations/tenant/2027_01_17_000100_create_result_outcomes_table.php'))->up();
        DB::setDefaultConnection($default);
        $rows = ResultOutcome::query()->ordered()->get()->map(static fn (ResultOutcome $row): array => [$row->code, $row->labelIn('id'), $row->is_placed])->all();
        DB::connection('tenant')->statement('DROP SCHEMA outcomes_probe CASCADE');

        return $rows;
    });

    expect($rows)->toBe([['diterima', 'Diterima', true], ['cadangan', 'Cadangan', false], ['tidak_diterima', 'Belum diterima', false]]);
});

it('saves one decision for many applicants as drafts', function (): void {
    [$first, $second] = Results::applicants(2);
    $year = Results::year($first);
    $other = ClassType::factory()->create();

    expect($this->service->decide($year, [$first->id, $second->id, $first->id], Results::decision(note: ' Selamat '), $this->by))
        ->toBe(['saved' => 2, 'unchanged' => 0, 'locked' => 0])
        ->and($this->service->decide($year, [$first->id, $second->id], Results::decision(note: 'Selamat'), $this->by))
        ->toBe(['saved' => 0, 'unchanged' => 2, 'locked' => 0]);

    $result = Results::of($first);
    expect($result?->only(['status', 'note', 'class_type_id', 'decided_by']))->toBe(['status' => PublicationStatus::Draft, 'note' => 'Selamat', 'class_type_id' => $first->class_type_id, 'decided_by' => $this->by])
        ->and($first->refresh()->result_status)->toBe(ResultStatus::None);

    $this->service->decide($year, [$first->id], Results::decision(classTypeId: $other->id), $this->by);
    expect(Results::of($first)?->class_type_id)->toBe($other->id);

    $this->service->decide($year, [$first->id], Results::decision('cadangan', $other->id), $this->by);
    expect(Results::of($first)?->class_type_id)->toBeNull();

    $log = AuditLog::query()->where('event', AuditEvent::ResultDecided)->where('auditable_id', $first->id)->orderByDesc('id')->firstOrFail();
    expect($log->new_values)->toBe(['result_outcome' => 'Cadangan'])->and($log->old_values)->toHaveKey('result_class', $other->name);
});

it('refuses an outcome that is off, a closed class, a long note and applicants outside the year', function (): void {
    [$first, $cancelled] = Results::applicants(2);
    $cancelled->update(['status' => RegistrationStatus::Cancelled]);
    $year = Results::year($first);
    $off = ResultOutcome::factory()->inactive()->create();
    $closed = ClassType::factory()->create(['is_active' => false]);
    $elsewhere = Applicants::registration(wave: RegistrationWave::factory()->create());
    $decide = fn (array $ids, Decision $decision): array => Results::errors(fn () => $this->service->decide($year, $ids, $decision, $this->by));

    expect($decide([$first->id], new Decision($off->id, null, null)))->toBe(['outcome_id' => trans('Pengumuman.errors.outcome')])
        ->and($decide([$first->id], Results::decision(classTypeId: $closed->id)))->toBe(['class_type_id' => trans('Pengumuman.errors.class')])
        ->and($decide([$first->id], Results::decision(note: str_repeat('a', 256))))->toBe(['note' => trans('Pengumuman.errors.tooLong', ['max' => '255'])])
        ->and($decide([], Results::decision()))->toBe(['ids' => trans('Pengumuman.errors.nothingChosen')])
        ->and($decide([$first->id, $cancelled->id], Results::decision()))->toBe(['ids' => trans('Pengumuman.errors.notInList')])
        ->and($decide([$first->id, $elsewhere->id], Results::decision()))->toBe(['ids' => trans('Pengumuman.errors.notInList')])
        ->and(AdmissionResult::query()->count())->toBe(0);
});

it('approves drafts, and an approved result is changed only after it is opened again', function (): void {
    [$first, $second] = Results::applicants(2);
    $year = Results::year($first);
    $this->service->decide($year, [$first->id], Results::decision(), $this->by);

    expect($this->service->approve($year, [$first->id, $second->id], $this->by))->toBe(['approved' => 1, 'skipped' => 1, 'published' => 0])
        ->and($this->service->decide($year, [$first->id], Results::decision('cadangan'), $this->by))->toBe(['saved' => 0, 'unchanged' => 0, 'locked' => 1])
        ->and(Results::of($first)?->approved_by)->toBe($this->by)
        ->and($first->refresh()->result_status)->toBe(ResultStatus::None);

    expect(Results::errors(fn () => $this->service->reopen($year, $first->id, 'x')))->toHaveKey('reason')
        ->and($this->service->reopen($year, $first->id, 'Salah pilih hasil'))->toBeFalse()
        ->and(Results::of($first)?->only(['status', 'approved_by', 'approved_at']))->toBe(['status' => PublicationStatus::Draft, 'approved_by' => null, 'approved_at' => null])
        ->and(Results::errors(fn () => $this->service->reopen($year, $first->id, 'Salah pilih hasil')))->toBe(['result' => trans('Pengumuman.errors.resultIsDraft')])
        ->and(Results::events($first))->toContain(AuditEvent::ResultDecided, AuditEvent::ResultApproved, AuditEvent::ResultReopened);
});

it('attaches only approved results, and only to a result announcement of the year', function (): void {
    [$approved, $draft, $none] = Results::applicants(3);
    $year = Results::year($approved);
    AdmissionResult::factory()->accepted($approved)->approved()->create();
    AdmissionResult::factory()->accepted($draft)->create();
    $announcement = Announcement::factory()->forYear($year->id)->result()->scheduled()->create();
    $general = Announcement::factory()->forYear($year->id)->create();
    $elsewhere = Announcement::factory()->result()->create();
    $all = [$approved->id, $draft->id, $none->id];

    foreach ([$general, $elsewhere] as $wrong) {
        expect(Results::errors(fn () => $this->service->attach($year, $wrong->id, $all)))->toBe(['announcement_id' => trans('Pengumuman.errors.announcement')]);
    }

    expect($this->service->attach($year, $announcement->id, $all))->toBe(['attached' => 1, 'draft' => 1, 'none' => 1, 'shown' => 0, 'published' => 0])
        ->and(Results::of($approved)?->status)->toBe(PublicationStatus::Approved)
        ->and(Results::of($approved)?->announcement_id)->toBe($announcement->id)
        ->and($approved->refresh()->result_status)->toBe(ResultStatus::None);
});

it('announces at once in a public announcement and never moves a result that is shown', function (): void {
    [$first] = Results::applicants(1);
    $year = Results::year($first);
    AdmissionResult::factory()->accepted($first)->approved()->create();
    $live = Announcement::factory()->forYear($year->id)->result()->live()->create();
    $next = Announcement::factory()->forYear($year->id)->result()->create();

    expect($this->service->attach($year, $live->id, [$first->id])['published'])->toBe(1)
        ->and($first->refresh()->result_status)->toBe(ResultStatus::Published)
        ->and($this->service->attach($year, $next->id, [$first->id]))->toMatchArray(['attached' => 0, 'shown' => 1])
        ->and(Results::of($first)?->announcement_id)->toBe($live->id);

    // Opened again it is hidden, but stays in the announcement and is announced again on approval.
    expect($this->service->reopen($year, $first->id, 'Kelasnya keliru'))->toBeTrue()
        ->and($first->refresh()->result_status)->toBe(ResultStatus::None)
        ->and($this->service->approve($year, [$first->id], $this->by))->toBe(['approved' => 1, 'skipped' => 0, 'published' => 1])
        ->and(Results::of($first)?->status)->toBe(PublicationStatus::Published);
});

it('leaves every decision to staff', function (): void {
    [$first] = Results::applicants(1);
    $strategy = resolve(SelectionStrategy::class);

    expect($strategy)->toBeInstanceOf(ManualSelection::class)
        ->and($strategy->suggestions(Results::year($first), [$first->id]))->toBe([])
        ->and(AdmissionResult::query()->count())->toBe(0);
});
