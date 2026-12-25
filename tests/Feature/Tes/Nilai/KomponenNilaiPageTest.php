<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Tes\Enums\ComponentKind;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Platform\Modules\ModuleManager;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

/*
 * "Komponen Nilai" (`/pengaturan/nilai`, R15b; D-123, D-155): the list of one year and every change to it. The rules
 * themselves are tested in ScoreComponentsTest.
 */

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable(TesServiceProvider::KEY);
    $this->admin = StaffAccounts::make(SchoolRole::AdminSekolah);
});

/**
 * @param  array<string, mixed>  $data
 */
function knCall(User $staff, string $method, string $path = '', array $data = []): TestResponse
{
    School::forgetCurrent();
    $response = test()->actingAs($staff, 'web')->from('http://a.test/pengaturan/nilai')->call($method, 'http://a.test/pengaturan/nilai'.$path, $data);
    school('a');
    app()->instance('session.store', $response->baseRequest->session());

    return $response;
}

/** @return array<string, mixed> */
function knProps(TestResponse $response): array
{
    $props = [];
    $response->assertOk()->assertInertia(static function (Assert $page) use (&$props): Assert {
        $props = $page->component('Tes/NilaiKomponen')->toArray()['props'];

        return $page;
    });

    return $props;
}

/** @return array<string, mixed> */
function knInput(array $changes = []): array
{
    return [...['name' => 'Akademik', 'code' => 'akademik', 'kind' => 'score', 'min_score' => '0', 'max_score' => '87,5', 'weight' => '2', 'grade_options' => ''], ...$changes];
}

it('lists the components of the current year in order, with the actions of each', function (): void {
    [$session, [$budi]] = Scores::session(1, $this->admin->id);
    $year = $session->academic_year_id;
    $second = TestComponent::factory()->forYear($year)->grade('A', 'B')->create(['name' => 'Baca tulis', 'sort_order' => 2, 'is_active' => false]);
    $first = TestComponent::factory()->forYear($year)->weight('1.50')->create(['name' => 'Akademik', 'sort_order' => 1]);
    Scores::enter($session, $budi, [$first->id => '80'], $this->admin->id);

    $props = knProps(knCall($this->admin, 'GET'));

    expect($props['year']['id'])->toBe($year)
        ->and($props['years'][0])->toMatchArray(['id' => $year, 'current' => true, 'url' => '/pengaturan/nilai?tahun='.$year])
        ->and($props['actions'])->toBe(['store' => '/pengaturan/nilai/tambah?tahun='.$year, 'reorder' => '/pengaturan/nilai/urutkan?tahun='.$year])
        ->and(array_column($props['components'], 'name'))->toBe(['Akademik', 'Baca tulis'])
        ->and($props['components'][0])->toMatchArray(['kind' => 'score', 'min' => '0', 'max' => '100', 'weight' => '1,5', 'active' => true, 'used' => true])
        ->and($props['components'][1])->toMatchArray(['kind' => 'grade', 'options' => ['A', 'B'], 'weight' => '', 'active' => false, 'used' => false, 'actions' => [
            'update' => '/pengaturan/nilai/'.$second->id,
            'toggle' => '/pengaturan/nilai/'.$second->id.'/aktif',
            'destroy' => '/pengaturan/nilai/'.$second->id,
        ]]);
});

it('shows another year on request and explains a school without any year', function (): void {
    $this->assertNull(knProps(knCall($this->admin, 'GET'))['year']);

    AcademicYear::factory()->current()->create(['name' => 'Tahun Kini']);
    $other = AcademicYear::factory()->create(['name' => 'Tahun Lain']);
    TestComponent::factory()->forYear($other->id)->create(['name' => 'Milik Tahun Lain']);

    expect(knProps(knCall($this->admin, 'GET')))->toMatchArray(['components' => []])
        ->and(knProps(knCall($this->admin, 'GET', '?tahun='.$other->id)))
        ->year->name->toBe('Tahun Lain')
        ->components->toHaveCount(1);
});

it('adds a component to the year of the page', function (): void {
    AcademicYear::factory()->current()->create();
    $other = AcademicYear::factory()->create();

    $response = knCall($this->admin, 'POST', '/tambah?tahun='.$other->id, knInput())->assertRedirect('http://a.test/pengaturan/nilai?tahun='.$other->id);

    expect(StaffAccounts::flash($response))->toBe(['success' => 'Komponen Akademik sudah ditambahkan.'])
        ->and(TestComponent::query()->sole())
        ->academic_year_id->toBe($other->id)
        ->max_score->toBe('87.50')
        ->weight->toBe('2.00');
});

it('gives the messages of the fields back to the form', function (): void {
    AcademicYear::factory()->current()->create();

    knCall($this->admin, 'POST', '/tambah', knInput(['name' => '', 'max_score' => 'banyak']))->assertSessionHasErrors(['name', 'max_score']);
    knCall($this->admin, 'POST', '/tambah', knInput(['kind' => 'grade', 'grade_options' => 'A']))->assertSessionHasErrors('grade_options');

    expect(TestComponent::query()->count())->toBe(0);
});

it('refuses a year that does not exist', function (): void {
    knCall($this->admin, 'POST', '/tambah', knInput())->assertNotFound();
    AcademicYear::factory()->current()->create();
    knCall($this->admin, 'POST', '/tambah?tahun=99999', knInput())->assertNotFound();
    knCall($this->admin, 'POST', '/urutkan?tahun=99999', ['ids' => [1]])->assertNotFound();
});

it('changes a component, but not the kind of one that has values', function (): void {
    [$session, [$budi]] = Scores::session(1, $this->admin->id);
    $component = Scores::component($session, 'Lama');
    $input = knInput(['name' => 'Baru', 'code' => 'baru', 'max_score' => '100']);

    $response = knCall($this->admin, 'PUT', '/'.$component->id, $input);
    expect(StaffAccounts::flash($response))->toBe(['success' => 'Komponen Baru sudah disimpan.']);

    Scores::enter($session, $budi, [$component->id => '80'], $this->admin->id);
    knCall($this->admin, 'PUT', '/'.$component->id, [...$input, 'kind' => 'grade', 'grade_options' => 'A, B'])->assertSessionHasErrors('kind');
    knCall($this->admin, 'PUT', '/'.$component->id, [...$input, 'name' => 'Nama Lain'])->assertSessionHasNoErrors();

    expect($component->refresh())->name->toBe('Nama Lain')->kind->toBe(ComponentKind::Score);
});

it('switches a component off and on again', function (): void {
    $year = AcademicYear::factory()->current()->create();
    $component = TestComponent::factory()->forYear($year->id)->create(['name' => 'Akademik']);

    $off = knCall($this->admin, 'POST', "/{$component->id}/aktif", ['active' => false]);
    expect(StaffAccounts::flash($off))->toBe(['success' => 'Komponen Akademik tidak dipakai lagi di lembar nilai.'])
        ->and($component->refresh()->is_active)->toBeFalse();

    knCall($this->admin, 'POST', "/{$component->id}/aktif", ['active' => true]);
    expect($component->refresh()->is_active)->toBeTrue();
    knCall($this->admin, 'POST', "/{$component->id}/aktif")->assertSessionHasErrors('active');
});

it('saves the order, or says why not', function (): void {
    $year = AcademicYear::factory()->current()->create();
    $one = TestComponent::factory()->forYear($year->id)->create(['sort_order' => 1]);
    $two = TestComponent::factory()->forYear($year->id)->create(['sort_order' => 2]);

    $response = knCall($this->admin, 'POST', '/urutkan?tahun='.$year->id, ['ids' => [$two->id, $one->id]]);
    expect(StaffAccounts::flash($response))->toBe(['success' => 'Urutan komponen sudah disimpan.'])
        ->and(TestComponent::query()->ofYear($year->id)->pluck('id')->all())->toBe([$two->id, $one->id]);

    $refused = knCall($this->admin, 'POST', '/urutkan?tahun='.$year->id, ['ids' => [$one->id]])->assertRedirect();
    expect(StaffAccounts::flash($refused))->toHaveKey('error');
});

it('deletes an unused component only', function (): void {
    [$session, [$budi]] = Scores::session(1, $this->admin->id);
    $used = Scores::component($session, 'Dipakai');
    $unused = Scores::component($session, 'Baru');
    Scores::enter($session, $budi, [$used->id => '80'], $this->admin->id);

    expect(StaffAccounts::flash(knCall($this->admin, 'DELETE', '/'.$used->id)->assertRedirect()))->toHaveKey('error')
        ->and(StaffAccounts::flash(knCall($this->admin, 'DELETE', '/'.$unused->id)))->toBe(['success' => 'Komponen Baru sudah dihapus.'])
        ->and(TestComponent::query()->pluck('id')->all())->toBe([$used->id]);
});

it('is closed to staff who only enter values', function (): void {
    $year = AcademicYear::factory()->current()->create();
    $component = TestComponent::factory()->forYear($year->id)->create(['name' => 'Tetap']);
    $staff = StaffAccounts::make([], [TesServiceProvider::SCORE_ENTRY]);

    knCall($staff, 'GET')->assertForbidden();
    knCall($staff, 'POST', '/tambah', knInput())->assertForbidden();
    knCall($staff, 'POST', '/urutkan', ['ids' => [$component->id]])->assertForbidden();
    knCall($staff, 'PUT', '/'.$component->id, knInput())->assertForbidden();
    knCall($staff, 'POST', "/{$component->id}/aktif", ['active' => false])->assertForbidden();
    knCall($staff, 'DELETE', '/'.$component->id)->assertForbidden();

    expect(TestComponent::query()->sole())->name->toBe('Tetap')->is_active->toBeTrue();
});
