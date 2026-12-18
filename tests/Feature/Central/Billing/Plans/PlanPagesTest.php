<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Platform\Audit\Models\CentralAuditLog;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\Models\PlanLimit;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanPeriod;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * The "Paket" pages (R9, D-230): list, add, change, retire and offer again; a plan is never deleted and a retired
 * plan is not offered to new schools or plan changes. Platform Admin only.
 */
beforeEach(function (): void {
    $this->actor = PlatformUser::factory()->twoFactor()->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function a1PlanPayload(array $overrides = []): array
{
    return array_replace_recursive([
        'code' => 'lengkap',
        'name' => 'Paket Lengkap',
        'description' => 'Semua modul.',
        'price' => '2500000',
        'period' => 'yearly',
        'sort_order' => 2,
        'limits' => [
            'modules' => null,
            'applicants_per_year' => 800,
            'staff_accounts' => null,
            'whatsapp_per_month' => 3000,
            'storage_mb' => 20480,
            'pdf_engines' => null,
            'ai_answers_per_day' => 300,
            'domains' => 2,
            'languages' => ['id', 'en'],
            'support_access' => false,
        ],
    ], $overrides);
}

function a1PagesPlan(string $code = 'dasar', bool $retired = false): Plan
{
    return Plan::query()->create([
        'code' => $code,
        'name' => 'Paket '.ucfirst($code),
        'price' => '1200000',
        'period' => PlanPeriod::Yearly,
        'active' => ! $retired,
        'retired_at' => $retired ? now() : null,
    ]);
}

it('lists plans with price, period and the number of schools', function (): void {
    $plan = a1PagesPlan();
    a1PagesPlan('lama', retired: true);
    school('a', makeCurrent: false)->forceFill(['plan_id' => $plan->id])->save();

    $this->actingAs($this->actor, 'platform')->get('http://localhost/paket')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Paket/Index')
            ->has('plans', 2)
            ->where('plans.0.code', 'dasar')
            ->where('plans.0.schools', 1)
            ->where('plans.0.retired', false)
            ->where('plans.1.code', 'lama')
            ->where('plans.1.retired', true));
});

it('adds a plan with every limit and an audit row', function (): void {
    $this->actingAs($this->actor, 'platform')->get('http://localhost/paket/baru')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Paket/Form')
            ->where('plan', null)
            ->has('limitFields', count(PlanLimitKey::cases())));

    $response = $this->actingAs($this->actor, 'platform')->post('http://localhost/paket', a1PlanPayload())
        ->assertRedirect('/paket');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Paket Paket Lengkap sudah ditambahkan.');

    $plan = Plan::query()->where('code', 'lengkap')->firstOrFail();
    $limits = $plan->limits->mapWithKeys(fn (PlanLimit $limit): array => [$limit->key->value => $limit->value])->all();

    expect($plan->price)->toBe('2500000.00')
        ->and($plan->sort_order)->toBe(2)
        ->and($plan->isRetired())->toBeFalse()
        ->and($limits)->toHaveCount(count(PlanLimitKey::cases()))
        ->and($limits['plan.modules'])->toBeNull()
        ->and($limits['plan.applicants_per_year'])->toBe(800)
        ->and($limits['plan.languages'])->toBe(['id', 'en'])
        ->and($limits['plan.support_access'])->toBeFalse();

    $audit = CentralAuditLog::query()->where('auditable_id', $plan->id)->where('event', 'created')->sole();
    expect($audit->new_values['code'] ?? null)->toBe('lengkap')
        ->and($audit->actor_id)->toBe((string) $this->actor->id);
});

it('changes a plan and its limits, auditing only what changed', function (): void {
    $this->actingAs($this->actor, 'platform')->post('http://localhost/paket', a1PlanPayload());
    $plan = Plan::query()->where('code', 'lengkap')->firstOrFail();

    $this->actingAs($this->actor, 'platform')->get("http://localhost/paket/{$plan->id}/ubah")
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->where('plan.code', 'lengkap')->where('limits.domains', 2));

    $this->actingAs($this->actor, 'platform')
        ->put("http://localhost/paket/{$plan->id}", a1PlanPayload(['name' => 'Lengkap Plus', 'limits' => ['domains' => null]]))
        ->assertRedirect('/paket');

    $plan->refresh();
    expect($plan->name)->toBe('Lengkap Plus')
        ->and($plan->limits->firstWhere('key', PlanLimitKey::Domains)?->value)->toBeNull();

    $audit = CentralAuditLog::query()->where('auditable_id', $plan->id)->where('event', 'updated')->sole();
    expect(array_keys($audit->new_values ?? []))->toEqualCanonicalizing(['name', 'limit.domains']);
});

it('checks the plan fields and limits', function (): void {
    a1PagesPlan('lengkap');

    $this->actingAs($this->actor, 'platform')->post('http://localhost/paket', a1PlanPayload([
        'code' => 'Lengkap',
        'price' => '12.5',
        'period' => 'weekly',
        'limits' => ['applicants_per_year' => -1, 'languages' => ['xx'], 'support_access' => 'maybe'],
    ]))->assertSessionHasErrors([
        'code' => 'Kode ini sudah dipakai paket lain.',
        'price' => 'Tulis harga sebagai angka bulat tanpa titik, paling besar 999999999999.',
        'period' => 'Pilih periode dari daftar.',
        'limits.applicants_per_year' => 'Tulis angka bulat 0 atau lebih, atau kosongkan untuk tanpa batas.',
        'limits.languages.0' => 'Pilih dari daftar.',
        'limits.support_access' => 'Pilih dari daftar.',
    ]);

    $empty = a1PlanPayload(['code' => 'baru']);
    $empty['limits']['languages'] = [];
    $this->actingAs($this->actor, 'platform')->post('http://localhost/paket', $empty)
        ->assertSessionHasErrors(['limits.languages' => 'Pilih paling sedikit satu, atau centang "Semua".']);

    expect(Plan::query()->count())->toBe(1);
});

it('retires a plan and offers it again, never deleting it', function (): void {
    $plan = a1PagesPlan();

    $this->actingAs($this->actor, 'platform')->post("http://localhost/paket/{$plan->id}/pensiunkan")->assertRedirect('/paket');
    $plan->refresh();
    expect($plan->isRetired())->toBeTrue()
        ->and($plan->retired_at)->not->toBeNull()
        ->and(Plan::choosable()->pluck('id')->all())->not->toContain($plan->id);

    $this->actingAs($this->actor, 'platform')->post("http://localhost/paket/{$plan->id}/pakai-lagi")->assertRedirect('/paket');
    $plan->refresh();
    expect($plan->isRetired())->toBeFalse()
        ->and(Plan::choosable()->pluck('id')->all())->toContain($plan->id)
        ->and(CentralAuditLog::query()->where('auditable_id', $plan->id)->where('event', 'updated')->count())->toBe(2);
});

it('does not offer a retired plan in the school wizard', function (): void {
    $active = a1PagesPlan();
    $retired = a1PagesPlan('lama', retired: true);

    $this->actingAs($this->actor, 'platform')->get('http://localhost/sekolah/baru')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->has('plans', 1)->where('plans.0.id', $active->id));

    $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah', ['plan_id' => $retired->id])
        ->assertSessionHasErrors('plan_id');
});

it('lets only a Platform Admin in', function (string $method, string $path): void {
    $plan = a1PagesPlan();
    $path = str_replace('{plan}', $plan->id, $path);
    $this->json($method, 'http://localhost'.$path, a1PlanPayload())->assertUnauthorized();

    school('a');
    $staff = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();
    $this->actingAs($staff, 'web')->json($method, 'http://localhost'.$path, a1PlanPayload())->assertUnauthorized();

    $allowed = $this->actingAs($this->actor, 'platform')->call($method, 'http://localhost'.$path, a1PlanPayload(['code' => 'izin']));
    expect($allowed->status())->toBeIn([200, 302]);
})->with([
    ['GET', '/paket'],
    ['GET', '/paket/baru'],
    ['POST', '/paket'],
    ['GET', '/paket/{plan}/ubah'],
    ['PUT', '/paket/{plan}'],
    ['POST', '/paket/{plan}/pensiunkan'],
    ['POST', '/paket/{plan}/pakai-lagi'],
]);
