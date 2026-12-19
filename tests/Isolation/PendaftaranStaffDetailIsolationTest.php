<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use Illuminate\Support\Facades\DB;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/**
 * The staff registration page and its changes (`/admin/pendaftar/{registration}/**`, R13, D-251) only reach the
 * school of the host: a registration id of another school is not found, and nothing of it changes.
 */
it('keeps each school\'s registrations to itself on the detail page and its changes', function (): void {
    school('a');
    $maxA = (int) Registration::withTrashed()->max('id');
    school('b');
    // An id that school A does not have, so a found row on A's host could only be B's.
    $id = max($maxA, (int) Registration::withTrashed()->max('id')) + 1000;
    DB::connection('tenant')->statement("select setval('registrations_id_seq', {$id})");
    $registrationB = Applicants::registration(student: ['full_name' => 'Murid Milik B']);
    school('a');
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);
    $mine = Applicants::registration(student: ['full_name' => 'Murid Milik A']);

    $base = 'http://a.test/admin/pendaftar/'.$registrationB->id;
    $reason = ['reason' => 'Uji pemisahan sekolah'];

    $this->actingAs($adminA, 'web')->get($base)->assertNotFound();
    $this->actingAs($adminA, 'web')->put($base, [...$reason, 'answers' => ['full_name' => 'Diubah A']])->assertNotFound();
    $this->actingAs($adminA, 'web')->put($base.'/kelas-gelombang', [...$reason, 'class_type_id' => $mine->class_type_id, 'wave_id' => $mine->wave_id])->assertNotFound();
    $this->actingAs($adminA, 'web')->post($base.'/batal', $reason)->assertNotFound();
    $this->actingAs($adminA, 'web')->post($base.'/pulihkan', $reason)->assertNotFound();
    $this->actingAs($adminA, 'web')->delete($base, $reason)->assertNotFound();

    $this->actingAs($adminA, 'web')->get('http://a.test/admin/pendaftar/'.$mine->id)->assertOk()->assertDontSee('Murid Milik B');

    school('b');
    $fresh = Registration::query()->with('student')->findOrFail($registrationB->id);
    expect($fresh->student->full_name)->toBe('Murid Milik B')
        ->and($fresh->status)->toBe(RegistrationStatus::Registered)
        ->and(RegistrationHistory::query()->where('registration_id', $registrationB->id)->exists())->toBeFalse();
});
