<?php

declare(strict_types=1);

use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusCard;
use App\Modules\Pendaftaran\Applicant\Status\StatusController;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Pendaftaran\Applicant\StatusFixtures;
use Tests\Support\Applicants;

/**
 * The applicant's status page (`GET /cek-status/data`, D-246): only with an applicant session, areas in a fixed
 * order, documents still to send with an upload button, a summary with masked numbers and nothing about income.
 */
beforeEach(function (): void {
    school('a');
});

/**
 * @return array<string, mixed>
 */
function statusProps(Registration $registration, string $path = '/cek-status/data'): array
{
    $response = StatusFixtures::as($registration)->get('http://a.test'.$path)->assertOk();
    school('a');

    /** @var array<string, mixed> $props */
    $props = $response->viewData('page')['props'];

    return $props;
}

it('shows the registration of the applicant session with its areas in order', function (): void {
    $registration = Applicants::registration(['full_name' => 'Ayu Contoh', 'address' => 'Jalan Mawar 1', 'rt' => '3', 'rw' => '4']);

    StatusFixtures::as($registration)->get('http://a.test/cek-status/data')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pendaftaran/CekStatus/Data')
            ->where('registration.number', $registration->registration_number)
            ->where('registration.name', 'Ayu Contoh')
            ->where('registration.cancelled', false)
            ->where('areas.0.key', 'progress')
            ->where('areas.0.status.value', 'registered')
            ->where('areas.1.key', 'documents')
            ->where('areas.2.key', 'schedule')
            ->where('areas.3.key', 'announcements')
            ->has('areas', 4)
            ->where('actions.edit', 'http://a.test/cek-status/ubah')
            ->where('newLink', null)
            ->etc());
});

it('masks identity numbers and never shows income, occupation or education', function (): void {
    $registration = Applicants::registration(['nik' => '3319012345678901', 'kk_number' => '3319019876543210']);
    $props = statusProps($registration);
    $summary = collect($props['summary'])->keyBy('key');
    $json = json_encode($props, JSON_THROW_ON_ERROR);

    expect($summary['nik']['value'])->toBe('••••••••••••8901')
        ->and($summary['kk_number']['value'])->toBe('••••••••••••3210')
        ->and($summary['nisn']['value'])->toEndWith('0001')
        ->and($summary['father_name']['value'])->toBe('Bapak Contoh')
        ->and($json)->not->toContain('3319012345678901')
        ->and($json)->not->toContain('3319019876543210')
        ->and($json)->not->toContain('income')
        ->and($json)->not->toContain('occupation')
        ->and($json)->not->toContain('education')
        ->and($json)->not->toContain('penghasilan');
});

it('lists the documents still to send with an upload button for upload types', function (): void {
    $registration = Applicants::registration();
    $missing = StatusFixtures::uploadType(['name' => 'Akta kelahiran', 'sort_order' => 1]);
    $rejected = StatusFixtures::uploadType(['name' => 'Kartu keluarga', 'sort_order' => 2]);
    $accepted = StatusFixtures::uploadType(['name' => 'Rapor', 'sort_order' => 3]);
    $paper = DocumentType::factory()->paper()->create(['name' => 'Surat asli', 'sort_order' => 4]);
    StatusFixtures::uploadType(['name' => 'Nanti saja', 'due_self' => 'reregistration', 'due_assisted' => 'reregistration']);

    StudentDocument::query()->create(['registration_id' => $registration->id, 'student_id' => $registration->student_id, 'document_type_id' => $rejected->id, 'status' => StudentDocumentStatus::Ditolak, 'note' => 'Fotonya buram.']);
    StudentDocument::query()->create(['registration_id' => $registration->id, 'student_id' => $registration->student_id, 'document_type_id' => $accepted->id, 'status' => StudentDocumentStatus::Diterima]);

    $rows = collect(statusProps($registration)['areas'])->firstWhere('key', 'documents')['rows'];

    expect(array_column($rows, 'name'))->toBe(['Akta kelahiran', 'Kartu keluarga', 'Surat asli'])
        ->and($rows[0]['canUpload'])->toBeTrue()
        ->and($rows[0]['id'])->toBe((string) $missing->id)
        ->and($rows[0]['uploadUrl'])->toBe('http://a.test/cek-status/berkas/'.$missing->id)
        ->and($rows[0]['note'])->toBeNull()
        ->and($rows[1]['note'])->toBe('Fotonya buram.')
        ->and($rows[1]['again'])->toBeTrue()
        ->and($rows[2]['canUpload'])->toBeFalse()
        ->and($rows[2]['uploadUrl'])->toBeNull()
        ->and($rows[2]['id'])->toBe((string) $paper->id);
});

it('hides upload buttons when uploads are off or the registration is cancelled', function (string $case): void {
    $registration = Applicants::registration(registration: $case === 'cancelled' ? ['status' => RegistrationStatus::Cancelled] : []);
    StatusFixtures::uploadType();

    if ($case === 'off') {
        resolve(SchoolSettings::class)->set('status_page.uploads_enabled', false);
    }

    $props = statusProps($registration);
    $rows = collect($props['areas'])->firstWhere('key', 'documents')['rows'];

    expect($rows[0]['canUpload'])->toBeFalse()
        ->and($rows[0]['uploadUrl'])->toBeNull();

    if ($case === 'cancelled') {
        expect($props['registration']['cancelled'])->toBeTrue()
            ->and($props['areas'][0]['cancelled'])->toBeTrue()
            ->and($props['actions']['edit'])->toBeNull();
    }
})->with(['off', 'cancelled']);

it('shows the card area only when the card module answers', function (): void {
    $registration = Applicants::registration();

    expect(collect(statusProps($registration)['areas'])->pluck('key')->all())->not->toContain('card');

    app()->instance(StatusCard::class, new class implements StatusCard
    {
        public function forApplicant(Registration $registration): array
        {
            return ['available' => true, 'url' => 'http://a.test/kartu-contoh', 'reason' => null];
        }
    });

    $card = collect(statusProps($registration)['areas'])->firstWhere('key', 'card');

    expect($card['available'])->toBeTrue()
        ->and($card['url'])->toBe('http://a.test/kartu-contoh');
});

it('shows a new private link once', function (): void {
    $registration = Applicants::registration();

    $response = StatusFixtures::as($registration, [StatusController::NEW_LINK_FLASH => 'http://a.test/tautan/contoh'])
        ->get('http://a.test/cek-status/data')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('newLink', 'http://a.test/tautan/contoh')
            ->where('actions.newLink', Route::has('cek-status.tautan-baru') ? route('cek-status.tautan-baru') : null)
            ->where('actions.signOut', Route::has('cek-status.keluar') ? route('cek-status.keluar') : null)
            ->etc());
    school('a');

    expect($response->baseRequest->session()->get('_flash.old'))->toContain(StatusController::NEW_LINK_FLASH)
        ->and(statusProps($registration)['newLink'])->toBeNull();
});

it('is in three languages', function (string $prefix): void {
    $registration = Applicants::registration();
    resolve(SchoolSettings::class)->set('school.languages', ['id', 'en', 'ar']);

    StatusFixtures::as($registration)->get('http://a.test'.$prefix.'/cek-status/data')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('locale', $prefix === '' ? 'id' : ltrim($prefix, '/'))
            ->etc());
})->with(['' => '', 'en' => '/en', 'ar' => '/ar']);

it('lets nobody in without an applicant session', function (): void {
    Applicants::registration(['full_name' => 'Ayu Contoh']);
    StatusFixtures::statusRoute();

    $response = StatusFixtures::as(null)->get('http://a.test/cek-status/data')->assertRedirect('http://a.test/cek-status');

    expect((string) $response->getContent())->not->toContain('Ayu Contoh');
});
