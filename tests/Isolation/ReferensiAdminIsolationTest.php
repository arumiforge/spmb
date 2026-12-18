<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Models\User;
use App\Modules\Referensi\Models\OriginSchoolLocal;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * The school's own origin-school list (`/admin/referensi/sekolah`, all five routes) only ever shows and changes
 * the rows of the school of the host: another school's row is missing from the list and answers 404.
 */
function isolatedOriginSchool(string $key, string $name): OriginSchoolLocal
{
    school($key);
    $row = new OriginSchoolLocal;
    $row->forceFill([
        'name' => $name,
        'level' => 'sd',
        'province_code' => '33',
        'province_name' => 'Jawa Tengah',
        'regency_code' => '33.04',
        'regency_name' => 'Kabupaten Banjarnegara',
        'district_code' => '33.04.01',
        'district_name' => 'Susukan',
        'is_active' => true,
    ])->save();

    return $row;
}

/** @return array<string, string> */
function isolatedOriginForm(string $name): array
{
    return [
        'name' => $name,
        'level' => 'sd',
        'province_code' => '33',
        'regency_code' => '33.04',
        'district_code' => '33.04.01',
    ];
}

it('keeps each school\'s origin-school list to itself', function (): void {
    $this->withoutVite();
    Gate::define('referensi.kelola', fn (): bool => true);

    $a = isolatedOriginSchool('a', 'SD Contoh Milik A');
    $userA = User::factory()->create();
    isolatedOriginSchool('b', 'SD Contoh Milik B');
    $b = isolatedOriginSchool('b', 'MI Contoh Milik B');
    $userB = User::factory()->create();
    School::forgetCurrent();

    $this->actingAs($userA)->get('http://a.test/admin/referensi/sekolah')
        ->assertOk()
        ->assertDontSee('SD Contoh Milik B')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('schools.data', 1)
            ->where('schools.data.0.name', 'SD Contoh Milik A'));

    $this->actingAs($userB)->get('http://b.test/admin/referensi/sekolah')
        ->assertOk()
        ->assertDontSee('SD Contoh Milik A')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('schools.data', 2)
            ->where('schools.data.0.name', 'MI Contoh Milik B'));

    // School B's second row has an id school A does not have: from school A's host it does not exist.
    $foreign = $b->id;
    expect($foreign)->not->toBe($a->id);
    $this->actingAs($userA)->put('http://a.test/admin/referensi/sekolah/'.$foreign, isolatedOriginForm('Diubah A'))
        ->assertNotFound();
    $this->actingAs($userA)->post('http://a.test/admin/referensi/sekolah/'.$foreign.'/nonaktifkan')->assertNotFound();
    $this->actingAs($userA)->post('http://a.test/admin/referensi/sekolah/'.$foreign.'/aktifkan')->assertNotFound();

    // The same name in the same district is fine in another school: duplicates are checked per school.
    $this->actingAs($userB)->post('http://b.test/admin/referensi/sekolah', isolatedOriginForm('SD Contoh Milik A'))
        ->assertRedirect();

    // Changes made through school A's host stay in school A.
    $this->actingAs($userA)->put('http://a.test/admin/referensi/sekolah/'.$a->id, isolatedOriginForm('SD Contoh A Baru'))
        ->assertRedirect();
    $this->actingAs($userA)->post('http://a.test/admin/referensi/sekolah/'.$a->id.'/nonaktifkan')->assertRedirect();
    $this->actingAs($userA)->post('http://a.test/admin/referensi/sekolah/'.$a->id.'/aktifkan')->assertRedirect();

    school('a');
    expect(OriginSchoolLocal::query()->pluck('name')->all())->toBe(['SD Contoh A Baru']);
    school('b');
    expect(OriginSchoolLocal::query()->orderBy('id')->pluck('name')->all())
        ->toBe(['SD Contoh Milik B', 'MI Contoh Milik B', 'SD Contoh Milik A'])
        ->and(OriginSchoolLocal::query()->where('is_active', false)->count())->toBe(0);
});
