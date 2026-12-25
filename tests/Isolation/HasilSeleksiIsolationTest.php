<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Models\ResultOutcome;
use App\Modules\Pengumuman\Results\ResultDecisions;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\Results;
use Tests\Support\StaffAccounts;

/**
 * Hasil Seleksi (`/admin/hasil-seleksi/**`) and its settings (`/pengaturan/hasil-seleksi/**`, R17) only reach the school
 * of the host: applicants, results, outcomes and announcements of another school are not found or refused.
 */
it('keeps each school\'s selection results and outcomes to itself', function (): void {
    school('b');
    // Ids that school A does not have, so a found row on A's host could only be B's.
    foreach (['registrations', 'announcements', 'result_outcomes', 'admission_results', 'class_types'] as $table) {
        DB::connection('tenant')->statement("select setval('{$table}_id_seq', 900000)");
    }
    Results::outcomes();
    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    [$personB] = Results::applicants(1);
    $personB->student->forceFill(['full_name' => 'Pendaftar Milik B'])->save();
    $outcomeB = Results::outcome('diterima');
    $yearB = Results::year($personB);
    $decisions = resolve(ResultDecisions::class);
    $decisions->decide($yearB, [$personB->id], Results::decision(), $adminB->id);
    $decisions->approve($yearB, [$personB->id], $adminB->id);
    $announcementB = Announcement::factory()->forYear($yearB->id)->result()->live()->create(['title' => ['id' => 'Hasil Milik B']]);
    $snapshot = static fn (): array => [
        AdmissionResult::query()->orderBy('id')->get()->toArray(),
        ResultOutcome::query()->orderBy('id')->get()->toArray(),
        resolve(SchoolSettings::class)->get('results.note'),
    ];
    $beforeB = $snapshot();

    school('a');
    Results::outcomes();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    [$personA] = Results::applicants(1);
    $yearA = Results::year($personA);
    $decisions->decide($yearA, [$personA->id], Results::decision(), $admin->id);
    $decisions->approve($yearA, [$personA->id], $admin->id);
    $outcomeA = Results::outcome('cadangan');
    $beforeA = $snapshot();
    School::forgetCurrent();

    $list = 'http://a.test/admin/hasil-seleksi';
    $settings = 'http://a.test/pengaturan/hasil-seleksi';
    $this->actingAs($admin, 'web');

    /** @return list<string> the fields with an error */
    $errors = static fn (TestResponse $response): array => array_keys($response->baseRequest->session()->get('errors')['default']['messages'] ?? []);

    // Lists, filters and options know only A's rows.
    foreach ([$list, $list.'?filter[kelas]='.$personB->class_type_id, $list.'?filter[pengumuman]='.$announcementB->id, $list.'?q=Milik', $settings] as $url) {
        $this->get($url)->assertOk()->assertDontSee('Milik B')->assertDontSee($personB->registration_number.'"');
    }
    expect($this->get($list)->inertiaProps('results.data'))->toHaveCount(1)
        ->and($this->get($list)->inertiaProps('options.announcements'))->toBe([]);

    // B's ids are refused, also mixed with A's; nothing of A changes either.
    $both = [$personA->id, $personB->id];
    $this->post($list.'/tetapkan', ['ids' => $both, 'outcome_id' => $outcomeA->id]);
    expect($errors($this->post($list.'/tetapkan', ['ids' => [$personA->id], 'outcome_id' => $outcomeB->id])))->toBe(['outcome_id']);
    $this->post($list.'/setujui', ['ids' => $both]);
    expect($errors($this->post($list.'/lampirkan', ['ids' => [$personA->id], 'announcement_id' => $announcementB->id])))->toBe(['announcement_id']);
    $this->post($list.'/buka', ['id' => $personB->id, 'reason' => 'Kelas salah dipilih']);

    // B's outcomes do not exist on A's host.
    $this->put($settings.'/'.$outcomeB->id, ['label' => ['id' => 'Diubah']])->assertNotFound();
    $this->post($settings.'/'.$outcomeB->id.'/aktif', ['active' => false])->assertNotFound();
    $this->delete($settings.'/'.$outcomeB->id)->assertNotFound();
    $this->post($settings.'/urutkan', ['ids' => [$outcomeB->id, $outcomeA->id]]);

    school('a');
    expect($snapshot())->toEqual($beforeA);
    School::forgetCurrent();

    // A's own changes stay in A.
    $this->post($settings.'/tambah', ['label' => ['id' => 'Hanya di A']])->assertRedirect();
    $this->post($settings.'/catatan', ['note' => ['id' => 'Catatan milik A']])->assertRedirect();
    school('a');
    expect(ResultOutcome::query()->where('code', 'hanya_di_a')->exists())->toBeTrue();
    school('b');
    expect($snapshot())->toEqual($beforeB);
});
