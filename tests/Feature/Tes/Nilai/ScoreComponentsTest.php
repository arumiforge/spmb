<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Tes\Enums\ComponentKind;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSummary;
use App\Modules\Tes\Scores\ScoreComponents;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Tests\Support\Applicants;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

/*
 * The components of a year's test (R15b, D-123, D-155): checks per field, what is fixed once values exist, order,
 * switching off, deleting, and the totals of the year after each change.
 */

beforeEach(function (): void {
    school('a');
});

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function componentInput(array $changes = []): array
{
    return [
        'name' => 'Akademik', 'code' => 'akademik', 'kind' => 'score', 'min_score' => '0', 'max_score' => '100',
        'weight' => '', 'grade_options' => '', ...$changes,
    ];
}

it('adds a number and a choice at the end of the list', function (): void {
    $year = AcademicYear::factory()->current()->create();
    $service = resolve(ScoreComponents::class);
    $score = $service->create($year->id, componentInput(['code' => ' Akademik ', 'max_score' => '87,5', 'weight' => '2,25']));
    $grade = $service->create($year->id, componentInput(['code' => 'baca-tulis', 'name' => 'Baca tulis', 'kind' => 'grade', 'grade_options' => 'A, B ,C', 'weight' => '3']));

    expect($score->refresh()->only(['code', 'min_score', 'max_score', 'weight', 'grade_options', 'sort_order', 'is_active']))
        ->toBe(['code' => 'akademik', 'min_score' => '0.00', 'max_score' => '87.50', 'weight' => '2.25', 'grade_options' => null, 'sort_order' => 10, 'is_active' => true])
        ->and($grade->refresh()->kind)->toBe(ComponentKind::Grade)
        ->and($grade->only(['min_score', 'max_score', 'weight', 'grade_options', 'sort_order']))
        ->toBe(['min_score' => null, 'max_score' => null, 'weight' => null, 'grade_options' => ['A', 'B', 'C'], 'sort_order' => 20])
        ->and(AuditLog::query()->where('auditable_type', $score->getMorphClass())->where('event', AuditEvent::Created)->count())->toBe(2);
});

it('refuses wrong fields and stores nothing', function (array $changes, string $field): void {
    $year = AcademicYear::factory()->current()->create();
    TestComponent::factory()->forYear($year->id)->create(['code' => 'dipakai']);

    $errors = Scores::errors(fn () => resolve(ScoreComponents::class)->create($year->id, componentInput($changes)));

    expect(array_keys($errors))->toBe([$field])
        ->and($errors[$field])->not->toStartWith('Nilai.')
        ->and(TestComponent::query()->count())->toBe(1);
})->with([
    'no name' => [['name' => '  '], 'name'],
    'long name' => [['name' => str_repeat('a', 81)], 'name'],
    'name as list' => [['name' => ['x']], 'name'],
    'code with space' => [['code' => 'baca tulis'], 'code'],
    'code taken' => [['code' => 'DIPAKAI'], 'code'],
    'unknown kind' => [['kind' => 'lain'], 'kind'],
    'no minimum' => [['min_score' => ''], 'min_score'],
    'too large' => [['max_score' => '10000'], 'max_score'],
    'range upside down' => [['min_score' => '100', 'max_score' => '100'], 'max_score'],
    'weight zero' => [['weight' => '0'], 'weight'],
    'weight too large' => [['weight' => '1000'], 'weight'],
    'one choice' => [['kind' => 'grade', 'grade_options' => 'A'], 'grade_options'],
    'double choice' => [['kind' => 'grade', 'grade_options' => 'A,a'], 'grade_options'],
    'long choice' => [['kind' => 'grade', 'grade_options' => ['A', str_repeat('b', 31)]], 'grade_options'],
]);

it('takes choices of two words', function (): void {
    $year = AcademicYear::factory()->current()->create();

    $component = resolve(ScoreComponents::class)->create($year->id, componentInput(['kind' => 'grade', 'grade_options' => 'Sangat baik, Baik, Perlu dibimbing']));

    expect($component->grade_options)->toBe(['Sangat baik', 'Baik', 'Perlu dibimbing']);
});

it('allows the same code in another year', function (): void {
    $service = resolve(ScoreComponents::class);
    $service->create(AcademicYear::factory()->current()->create()->id, componentInput());
    $service->create(AcademicYear::factory()->create()->id, componentInput());

    expect(TestComponent::query()->count())->toBe(2);
});

it('fixes kind, range and choices once values exist, but not name, code and weight', function (): void {
    $registration = Applicants::registration();
    $component = TestComponent::factory()->forYear($registration->academic_year_id)->weight('1')->create();
    TestResult::factory()->for($registration)->for($component, 'component')->score('80')->create();
    $service = resolve(ScoreComponents::class);

    foreach ([['max_score' => '90'], ['min_score' => '1'], ['kind' => 'grade', 'grade_options' => 'A,B']] as $changes) {
        expect(Scores::errors(fn () => $service->update($component, componentInput($changes))))->toHaveKey('kind');
    }

    $service->update($component, componentInput(['name' => 'Tes tulis', 'code' => 'tulis', 'weight' => '3', 'max_score' => '100,00']));

    expect($component->refresh()->only(['name', 'code', 'weight', 'max_score']))
        ->toBe(['name' => 'Tes tulis', 'code' => 'tulis', 'weight' => '3.00', 'max_score' => '100.00']);
});

it('recomputes the year when a weight, a switch or the list changes', function (): void {
    $registration = Applicants::registration();
    $year = $registration->academic_year_id;
    $first = TestComponent::factory()->forYear($year)->weight('1')->create(['code' => 'satu', 'name' => 'Satu']);
    $second = TestComponent::factory()->forYear($year)->weight('1')->create(['code' => 'dua', 'name' => 'Dua']);
    TestResult::factory()->for($registration)->for($first, 'component')->score('80')->create();
    TestResult::factory()->for($registration)->for($second, 'component')->score('50')->create();
    $service = resolve(ScoreComponents::class);
    $totals = static fn (): array => TestSummary::query()->where('registration_id', $registration->id)->sole()->only(['total', 'weighted_total']);

    $service->update($first, componentInput(['name' => 'Satu', 'code' => 'satu', 'weight' => '2']));
    expect($totals())->toBe(['total' => '130.00', 'weighted_total' => '70.00']);

    $service->setActive($second, false);
    expect($totals())->toBe(['total' => '80.00', 'weighted_total' => '80.00'])
        ->and($second->refresh()->is_active)->toBeFalse();

    $service->setActive($second, true);
    expect($totals())->toBe(['total' => '130.00', 'weighted_total' => '70.00']);
});

it('deletes an unused component and keeps one with values', function (): void {
    $registration = Applicants::registration();
    [$used, $unused] = TestComponent::factory()->forYear($registration->academic_year_id)->count(2)->create()->all();
    TestResult::factory()->for($registration)->for($used, 'component')->create();
    $service = resolve(ScoreComponents::class);

    expect(Scores::errors(fn () => $service->delete($used))['row'])->toContain($used->name);
    $service->delete($unused);

    expect(TestComponent::query()->pluck('id')->all())->toBe([$used->id]);
});

it('orders the whole list or nothing', function (): void {
    $year = AcademicYear::factory()->current()->create();
    [$a, $b, $c] = TestComponent::factory()->forYear($year->id)->count(3)->create()->all();
    $other = TestComponent::factory()->create();
    $service = resolve(ScoreComponents::class);

    foreach ([[$a->id, $b->id], [$a->id, $b->id, $other->id], [$a->id, $b->id, $b->id]] as $ids) {
        expect(Scores::errors(fn () => $service->reorder($year->id, $ids)))->toHaveKey('ids');
    }

    $service->reorder($year->id, [$c->id, $a->id, $b->id]);

    expect(TestComponent::query()->ofYear($year->id)->pluck('id')->all())->toBe([$c->id, $a->id, $b->id]);
});

it('tells apart who changed what in the history', function (): void {
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah);
    $this->actingAs($staff);
    $component = TestComponent::factory()->create();
    resolve(ScoreComponents::class)->setActive($component, false);

    $log = AuditLog::query()->where('auditable_type', $component->getMorphClass())->where('event', AuditEvent::Updated)->sole();

    expect($log->new_values)->toBe(['is_active' => false]);
});
