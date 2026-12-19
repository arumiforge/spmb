<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Berkas\Staff\StaffBerkasFixtures;
use Tests\Support\StaffAccounts;

/**
 * The Berkas tab of the staff registration page (D-251, D-253): the documents panel of the Berkas module, with the
 * action links only for staff who may check documents and never for a cancelled registration.
 */
beforeEach(function (): void {
    school('a');
});

/**
 * @param  array<int, mixed>  $documents
 * @return array<string, mixed>
 */
function detailDocument(array $documents, string $code): array
{
    $row = collect($documents)->firstWhere('code', $code);
    expect($row)->toBeArray();

    /** @var array<string, mixed> $row */
    return $row;
}

it('sends the documents panel with action links to staff who check documents', function (): void {
    $upload = StaffBerkasFixtures::uploadType(['code' => 'pasfoto']);
    $paper = StaffBerkasFixtures::paperType(['code' => 'akta_kertas']);
    $registration = StaffBerkasFixtures::registration();
    StaffBerkasFixtures::uploaded($registration, $upload);

    $this->actingAs(StaffAccounts::make(SchoolRole::Panitia), 'web')
        ->get("http://a.test/admin/pendaftar/{$registration->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pendaftaran/Staf/Pendaftar/Detail', false)
            ->where('documents.registrationId', $registration->id)
            ->where('documents.cancelled', false)
            ->where('documents.permissions', ['verify' => true, 'view' => true])
            ->where('documents.documents', function ($documents) use ($registration, $upload, $paper): bool {
                $rows = collect($documents)->all();
                $file = detailDocument($rows, 'pasfoto');
                $sheet = detailDocument($rows, 'akta_kertas');

                return $file['status'] === 'diunggah'
                    && $file['urls']['verify'] === "/admin/berkas/{$registration->id}/jenis/{$upload->id}/periksa"
                    && is_string($file['file']['previewUrl'])
                    && $sheet['urls']['receive'] === "/admin/berkas/{$registration->id}/jenis/{$paper->id}/terima";
            })
            ->where('t.BerkasStaf.panel.groupUpload', fn ($line): bool => is_string($line) && $line !== ''));
});

it('lets staff who may only look see the documents without action links', function (): void {
    $upload = StaffBerkasFixtures::uploadType(['code' => 'pasfoto']);
    $registration = StaffBerkasFixtures::registration();
    StaffBerkasFixtures::uploaded($registration, $upload);

    $this->actingAs(StaffAccounts::make(SchoolRole::Pimpinan), 'web')
        ->get("http://a.test/admin/pendaftar/{$registration->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('documents.permissions', ['verify' => false, 'view' => true])
            ->where('documents.documents', function ($documents): bool {
                $file = detailDocument(collect($documents)->all(), 'pasfoto');

                return $file['urls'] === ['verify' => null, 'receive' => null, 'replace' => null]
                    && is_string($file['file']['previewUrl']);
            }));
});

it('sends no action links for a cancelled registration', function (): void {
    $upload = StaffBerkasFixtures::uploadType(['code' => 'pasfoto']);
    StaffBerkasFixtures::paperType(['code' => 'akta_kertas']);
    $registration = StaffBerkasFixtures::registration(registration: ['status' => RegistrationStatus::Cancelled]);
    StaffBerkasFixtures::uploaded($registration, $upload);

    $this->actingAs(StaffAccounts::make(SchoolRole::AdminSekolah), 'web')
        ->get("http://a.test/admin/pendaftar/{$registration->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('documents.cancelled', true)
            ->where('documents.receiptUrl', null)
            ->where('documents.documents', fn ($documents): bool => collect($documents)->isNotEmpty()
                && collect($documents)->every(
                    fn ($row): bool => $row['urls'] === ['verify' => null, 'receive' => null, 'replace' => null],
                )));
});

it('returns to the registration page after a document action and lists it in the history', function (): void {
    $paper = StaffBerkasFixtures::paperType(['code' => 'akta_kertas', 'name' => 'Akta kertas']);
    $registration = StaffBerkasFixtures::registration();
    $page = "http://a.test/admin/pendaftar/{$registration->id}?tab=berkas";
    $staff = StaffAccounts::make(SchoolRole::Panitia);

    $this->actingAs($staff, 'web')
        ->from($page)
        ->post("http://a.test/admin/berkas/{$registration->id}/jenis/{$paper->id}/terima", ['receipt_note' => 'Asli'])
        ->assertRedirect($page);
    school('a');

    $this->actingAs($staff, 'web')->get($page)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('history', fn ($history): bool => collect($history)->contains(
                fn ($row): bool => $row['area'] === 'berkas' && $row['title'] === 'Berkas Akta kertas'
                    && $row['from'] === 'Belum ada' && $row['to'] === 'Diterima' && $row['by'] === $staff->name,
            ) && collect($history)->contains(fn ($row): bool => $row['area'] === 'document_status'
                && $row['title'] === 'Kelengkapan berkas' && is_string($row['to']) && $row['to'] !== 'document_status'))
            ->where('documents.documents', fn ($documents): bool => detailDocument(collect($documents)->all(), 'akta_kertas')['status'] === 'diterima'));
});
