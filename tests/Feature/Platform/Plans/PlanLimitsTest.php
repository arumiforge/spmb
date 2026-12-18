<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Platform\Plans\Exceptions\PlanLimitExceeded;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use App\Platform\Plans\PlanPeriod;
use App\Tenancy\Exceptions\NoCurrentSchool;
use Illuminate\Database\QueryException;

function limits(): PlanLimits
{
    return resolve(PlanLimits::class);
}

it('gives a school without a plan the default limits', function (): void {
    school('a');

    expect(limits()->plan())->toBeNull()
        ->and(limits()->limit('applicants_per_year'))->toBeNull()
        ->and(limits()->limit(PlanLimitKey::StorageMb))->toBe(10240)
        ->and(limits()->modules())->toBeNull()
        ->and(limits()->allowsModule('contoh-satu'))->toBeTrue()
        ->and(limits()->allows('applicants_per_year', 100_000))->toBeTrue()
        ->and(limits()->allows('plan.languages', 'ar'))->toBeTrue()
        ->and(limits()->allows('support_access'))->toBeTrue();
});

it('reads the limits of the school plan', function (): void {
    $a = school('a');
    $plan = Plan::query()->create([
        'code' => 'kecil',
        'name' => 'Paket Kecil',
        'price' => 1_500_000,
        'period' => PlanPeriod::AcademicYear,
    ]);
    $plan->setLimit('applicants_per_year', 300);
    $plan->setLimit(PlanLimitKey::Languages, ['id']);
    $plan->setLimit(PlanLimitKey::SupportAccess, false);
    $plan->setLimit(PlanLimitKey::Modules, ['contoh-satu']);
    $a->forceFill(['plan_id' => $plan->id])->save();

    expect(limits()->plan()?->is($plan))->toBeTrue()
        ->and(limits()->limit('applicants_per_year'))->toBe(300)
        ->and(limits()->allows('applicants_per_year', 300))->toBeTrue()
        ->and(limits()->allows('applicants_per_year', 301))->toBeFalse()
        ->and(limits()->allows('languages', 'id'))->toBeTrue()
        ->and(limits()->allows('languages', 'en'))->toBeFalse()
        ->and(limits()->allows('support_access'))->toBeFalse()
        ->and(limits()->modules())->toBe(['contoh-satu'])
        ->and(limits()->allowsModule('contoh-dua'))->toBeFalse()
        // Keys the plan does not set keep their defaults.
        ->and(limits()->limit('storage_mb'))->toBe(10240);

    // Another school is not affected.
    school('b');
    expect(limits()->allows('applicants_per_year', 301))->toBeTrue();
});

it('refuses with a friendly message when a limit is reached', function (): void {
    $a = school('a');
    $plan = Plan::query()->create(['code' => 'kecil', 'name' => 'Paket Kecil']);
    $plan->setLimit('applicants_per_year', 10);
    $a->forceFill(['plan_id' => $plan->id])->save();

    limits()->assertAllows('applicants_per_year', 10);

    expect(fn () => limits()->assertAllows('applicants_per_year', 11))
        ->toThrow(PlanLimitExceeded::class, PlanLimitKey::ApplicantsPerYear->refusal());

    try {
        limits()->assertAllows('applicants_per_year', 11);
    } catch (PlanLimitExceeded $exception) {
        expect($exception->key)->toBe(PlanLimitKey::ApplicantsPerYear)
            ->and($exception->getMessage())->not->toContain('applicants');
    }
});

it('sees a plan change in the same request', function (): void {
    $a = school('a');
    $plan = Plan::query()->create(['code' => 'kecil', 'name' => 'Paket Kecil']);
    $plan->setLimit('applicants_per_year', 10);

    expect(limits()->limit('applicants_per_year'))->toBeNull();

    $a->forceFill(['plan_id' => $plan->id])->save();
    expect(limits()->limit('applicants_per_year'))->toBe(10);

    $plan->setLimit('applicants_per_year', 20);
    expect(limits()->limit('applicants_per_year'))->toBe(20);
});

it('reads limits of a given school without making it current', function (): void {
    $a = school('a', makeCurrent: false);
    $plan = Plan::query()->create(['code' => 'kecil', 'name' => 'Paket Kecil']);
    $plan->setLimit('staff_accounts', 5);
    $a->forceFill(['plan_id' => $plan->id])->save();

    expect(School::current())->toBeNull()
        ->and(limits()->limit('staff_accounts', $a))->toBe(5)
        ->and(fn (): mixed => limits()->limit('staff_accounts'))->toThrow(NoCurrentSchool::class);
});

it('rejects unknown limit keys and periods', function (): void {
    $plan = Plan::query()->create(['code' => 'kecil', 'name' => 'Paket Kecil']);

    expect(fn () => $plan->setLimit('murid_per_kelas', 30))->toThrow(InvalidArgumentException::class)
        ->and(fn () => Plan::query()->toBase()->insert([
            'id' => fake()->uuid(),
            'code' => 'aneh',
            'name' => 'Paket Aneh',
            'period' => 'weekly',
        ]))->toThrow(QueryException::class);
});
