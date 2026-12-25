<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Tes\Models\TestComponent;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * Score components (`/pengaturan/nilai/**`, R15b) only reach the school of the host: years and components of another
 * school are not found, and nothing changes there.
 */
it('keeps each school\'s score components to itself', function (): void {
    school('b');
    resolve(ModuleManager::class)->enable('tes');
    // Ids that school A does not have, so a found row on A's host could only be B's.
    foreach (['academic_years', 'test_components'] as $table) {
        DB::connection('tenant')->statement("select setval('{$table}_id_seq', 900000)");
    }
    $yearB = AcademicYear::factory()->current()->create(['name' => 'Tahun Milik B']);
    $componentB = TestComponent::factory()->forYear($yearB->id)->create(['name' => 'Komponen Milik B', 'sort_order' => 7]);

    school('a');
    resolve(ModuleManager::class)->enable('tes');
    $yearA = AcademicYear::factory()->current()->create();
    $componentA = TestComponent::factory()->forYear($yearA->id)->create();
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $url = 'http://a.test/pengaturan/nilai';
    $input = ['name' => 'Diubah A', 'code' => 'diubah-a', 'kind' => 'score', 'min_score' => '0', 'max_score' => '10'];
    $this->actingAs($staff, 'web');

    $this->get($url)->assertOk()->assertDontSee('Milik B');
    $this->get("{$url}?tahun={$yearB->id}")->assertOk()->assertDontSee('Milik B')
        ->assertInertia(static fn (Assert $page): Assert => $page->where('year.id', $yearA->id)->has('components', 1));

    $this->post("{$url}/tambah?tahun={$yearB->id}", $input)->assertNotFound();
    $this->post("{$url}/urutkan?tahun={$yearB->id}", ['ids' => [$componentB->id]])->assertNotFound();
    $this->put("{$url}/{$componentB->id}", $input)->assertNotFound();
    $this->post("{$url}/{$componentB->id}/aktif", ['active' => false])->assertNotFound();
    $this->delete("{$url}/{$componentB->id}")->assertNotFound();
    $refused = $this->post("{$url}/urutkan?tahun={$yearA->id}", ['ids' => [$componentA->id, $componentB->id]]);
    expect(StaffAccounts::flash($refused))->toHaveKey('error');

    school('b');
    expect(TestComponent::query()->sole())->name->toBe('Komponen Milik B')->is_active->toBeTrue()->sort_order->toBe(7);
});
