<?php

declare(strict_types=1);

use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Enums\SchoolStatus;
use App\Platform\Plans\Models\Plan;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * The schools list (`/sekolah` on the central hosts): central data only, with search and a status filter.
 */
beforeEach(function (): void {
    $this->withoutVite();
    $this->actor = PlatformUser::factory()->twoFactor()->create();
});

it('lists schools with code, primary domain, status, plan and date', function (): void {
    school('a', makeCurrent: false);
    $b = school('b', makeCurrent: false);
    $plan = Plan::query()->create(['code' => 'paket-uji', 'name' => 'Paket Uji']);
    $b->forceFill(['plan_id' => $plan->id, 'status' => SchoolStatus::Suspended])->save();

    $this->actingAs($this->actor, 'platform')->get('http://localhost/sekolah')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Sekolah/Index')
            ->where('title', 'Sekolah')
            ->has('schools.data', 2)
            ->where('schools.data.0.slug', 'a')
            ->where('schools.data.0.domain', 'a.test')
            ->where('schools.data.0.status', 'active')
            ->where('schools.data.0.plan', null)
            ->where('schools.data.1.slug', 'b')
            ->where('schools.data.1.status', 'suspended')
            ->where('schools.data.1.plan', 'Paket Uji')
            ->missing('schools.data.0.database_name')
            ->has('statuses', 4));

    expect(School::current())->toBeNull();
});

it('filters by status and searches by name, code or domain', function (): void {
    school('a', makeCurrent: false);
    school('b', makeCurrent: false)->forceFill(['status' => SchoolStatus::Archived])->save();

    $this->actingAs($this->actor, 'platform')->get('http://localhost/sekolah?filter[status]=archived')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('schools.data', 1)
            ->where('schools.data.0.slug', 'b')
            ->where('schools.meta.filters.status', 'archived'));

    $this->actingAs($this->actor, 'platform')->get('http://localhost/sekolah?q=A.TEST')
        ->assertInertia(fn (Assert $page): Assert => $page->has('schools.data', 1)->where('schools.data.0.slug', 'a'));

    $this->actingAs($this->actor, 'platform')->get('http://localhost/sekolah?q=sekolah%20b')
        ->assertInertia(fn (Assert $page): Assert => $page->has('schools.data', 1)->where('schools.data.0.slug', 'b'));

    $this->actingAs($this->actor, 'platform')->get('http://localhost/sekolah?q=tidak-ada&filter[status]=bogus')
        ->assertInertia(fn (Assert $page): Assert => $page->has('schools.data', 0)->where('schools.meta.filters', []));
});

it('sends guests to the sign-in page and refuses a deactivated admin', function (): void {
    $this->get('http://localhost/sekolah')->assertRedirect();
    $this->get('http://localhost/sekolah/baru')->assertRedirect();

    $inactive = PlatformUser::factory()->twoFactor()->deactivated()->create();
    expect($this->actingAs($inactive, 'platform')->get('http://localhost/sekolah')->status())->not->toBe(200);
});
