<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/**
 * The staff page of one registration (`/admin/pendaftar/{id}`, D-251): answers labelled by the form, history,
 * possible duplicates and the change tools only for staff who may change.
 */
beforeEach(function (): void {
    school('a');
});

it('shows the answers, the summary and the history', function (): void {
    $registration = Applicants::registration(student: ['full_name' => 'Aisyah Putri']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    RegistrationHistory::query()->create([
        'registration_id' => $registration->id,
        'area' => 'status',
        'from_value' => null,
        'to_value' => RegistrationStatus::Registered->value,
        'reason' => null,
    ]);

    $this->actingAs($admin, 'web')->get("http://a.test/admin/pendaftar/{$registration->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pendaftaran/Staf/Pendaftar/Detail', false)
            ->where('title', 'Aisyah Putri')
            ->where('breadcrumbs.0.label', 'Data Pendaftar')
            ->where('breadcrumbs.1.label', 'Aisyah Putri')
            ->where('registration.number', $registration->registration_number)
            ->where('registration.status', 'registered')
            ->where('sections', fn ($sections): bool => collect($sections)->flatMap(fn ($section) => $section['items'])
                ->contains(fn ($item): bool => $item['key'] === 'full_name' && $item['value'] === 'Aisyah Putri'))
            ->where('sections', fn ($sections): bool => collect($sections)->flatMap(fn ($section) => $section['items'])
                ->contains(fn ($item): bool => $item['key'] === 'nik' && $item['value'] === '3300000000000001'))
            ->where('history.0.title', 'Status pendaftaran')
            ->where('history.0.to', 'Terdaftar')
            ->where('abilities.edit', true)
            ->where('abilities.delete', true)
            ->where('values.full_name', 'Aisyah Putri')
            ->has('form.steps')
            ->has('placement.waves', 1)
            ->has('documents.documents'));
});

it('hides the change tools but shows personal numbers in full to staff who may only look', function (): void {
    $registration = Applicants::registration();
    $leader = StaffAccounts::make(SchoolRole::Pimpinan);

    $this->actingAs($leader, 'web')->get("http://a.test/admin/pendaftar/{$registration->id}")
        ->assertOk()
        ->assertSee('3300000000000001')
        ->assertSee('0140000001')
        ->assertSee('3300000000000002')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('abilities.edit', false)
            ->where('abilities.delete', false)
            ->where('form', null)
            ->where('values', null)
            ->where('placement', null)
            ->where('sections', fn ($sections): bool => collect($sections)->flatMap(fn ($section) => $section['items'])
                ->contains(fn ($item): bool => $item['key'] === 'nik' && $item['value'] === '3300000000000001')));
});

it('notes possible duplicates with links to them', function (): void {
    $first = Applicants::registration(student: ['full_name' => 'Budi Santoso']);
    $second = Applicants::registration(student: ['full_name' => 'Budi Santoso'], wave: $first->wave);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get("http://a.test/admin/pendaftar/{$second->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('duplicates.registrations.0.id', $first->id)
            ->where('duplicates.registrations.0.url', "http://a.test/admin/pendaftar/{$first->id}")
            ->where('duplicates.matches', fn ($matches): bool => collect($matches)->contains('NIK yang sama')));
});

it('never sends occupation, education, income or dependants', function (): void {
    $registration = Applicants::registration();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->get("http://a.test/admin/pendaftar/{$registration->id}")->assertOk();
    $props = json_encode($response->viewData('page')['props'], JSON_THROW_ON_ERROR);

    foreach (['income', 'occupation', 'education', 'dependants', 'penghasilan', 'pekerjaan', 'pendidikan', 'tanggungan'] as $word) {
        expect(mb_strtolower($props))->not->toContain($word);
    }
});

it('lets only staff with the view permission open the page', function (SchoolRole $role, int $status): void {
    $registration = Applicants::registration();
    $user = StaffAccounts::make($role);

    $this->actingAs($user, 'web')->get("http://a.test/admin/pendaftar/{$registration->id}")->assertStatus($status);
})->with([
    'admin sekolah' => [SchoolRole::AdminSekolah, 200],
    'panitia' => [SchoolRole::Panitia, 200],
    'bendahara' => [SchoolRole::Bendahara, 200],
    'petugas tes' => [SchoolRole::PetugasTes, 403],
]);

it('sends guests to the sign-in page', function (): void {
    $registration = Applicants::registration();

    $this->get("http://a.test/admin/pendaftar/{$registration->id}")->assertRedirect();
});

it('does not find a deleted registration', function (): void {
    $registration = Applicants::registration();
    $registration->delete();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get("http://a.test/admin/pendaftar/{$registration->id}")->assertNotFound();
});
