<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\Announcement;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * The staff pages of announcements (`/admin/pengumuman/**`, R17) only reach the school of the host: another school's
 * announcements and waves do not exist there, and a new one lands in the host's school.
 */
it('keeps each school\'s announcements to itself', function (): void {
    school('b');
    resolve(ModuleManager::class)->enable('pengumuman');
    // Ids that school A does not have, so a found row on A's host could only be B's.
    foreach (['announcements', 'academic_years', 'registration_waves'] as $table) {
        DB::connection('tenant')->statement("select setval('{$table}_id_seq', 900000)");
    }
    $yearB = AcademicYear::factory()->current()->create();
    $waveB = RegistrationWave::factory()->create(['academic_year_id' => $yearB->id]);
    $b = Announcement::factory()->forYear($yearB->id)->create(['title' => ['id' => 'Pengumuman Milik B']]);

    school('a');
    resolve(ModuleManager::class)->enable('pengumuman');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $yearA = AcademicYear::factory()->current()->create();
    $a = Announcement::factory()->forYear($yearA->id)->create(['title' => ['id' => 'Pengumuman Milik A']]);
    School::forgetCurrent();

    $url = 'http://a.test/admin/pengumuman';
    $form = ['kind' => 'general', 'wave_id' => '', 'publish_at' => '', 'title' => ['id' => 'Baru di A'], 'body' => ['id' => 'Isi baru.']];
    $this->actingAs($admin, 'web');

    // The list and the form know only A's announcements and waves.
    $this->get($url)->assertOk()->assertDontSee('Milik B')
        ->assertInertia(static fn (Assert $page): Assert => $page->has('announcements.data', 1)->where('announcements.data.0.id', $a->id));
    $this->get($url.'/tambah')->assertOk()->assertInertia(static fn (Assert $page): Assert => $page->where('waves', []));
    $this->get("{$url}/{$a->id}")->assertOk()->assertDontSee('Milik B');
    $this->postJson($url.'/pratinjau', ['body' => 'Isi'])->assertOk();

    // B's announcement does not exist on A's host.
    $this->get("{$url}/{$b->id}")->assertNotFound();
    $this->get("{$url}/{$b->id}/ubah")->assertNotFound();
    foreach (['ubah' => $form, 'hapus' => [], 'setujui' => ['publish_at' => '2027-01-01T08:00'], 'terbitkan' => [], 'kembalikan' => ['reason' => 'Teks masih salah']] as $action => $data) {
        $this->post("{$url}/{$b->id}/{$action}", $data)->assertNotFound();
    }

    // B's wave is refused; a new announcement lands in A.
    $this->post($url.'/tambah', [...$form, 'wave_id' => (string) $waveB->id])->assertRedirect();
    school('a');
    expect(Announcement::query()->count())->toBe(1);
    School::forgetCurrent();
    $this->post($url.'/tambah', $form)->assertRedirect();

    school('a');
    expect(Announcement::query()->count())->toBe(2);
    school('b');
    expect(Announcement::query()->sole()->only(['id', 'status']))->toBe(['id' => $b->id, 'status' => PublicationStatus::Draft]);
});
