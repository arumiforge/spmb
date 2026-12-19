<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Staff\RegistrationDocumentsData;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Berkas\BerkasFixtures;
use Tests\Feature\Berkas\Staff\StaffBerkasFixtures as Fx;
use Tests\Support\StaffAccounts;

/**
 * The staff queue of documents (R13): who may open it, documents waiting for a check first, the filters, the search
 * and the documents of one registration opened beside the list.
 */
beforeEach(function (): void {
    school('a');
});

/**
 * Registration numbers of the queue page as the given staff member sees it.
 *
 * @return list<string>
 */
function berkasQueue(string $query = ''): array
{
    $staff = StaffAccounts::make(SchoolRole::Panitia);
    $response = test()->actingAs($staff, 'web')->get('http://a.test/admin/berkas'.$query)->assertOk();
    school('a');

    /** @var list<array{number: string}> $rows */
    $rows = $response->viewData('page')['props']['registrations']['data'];

    return array_map(static fn (array $row): string => $row['number'], $rows);
}

it('lets checking staff open the queue and keeps others and guests out', function (SchoolRole $role, int $status): void {
    $staff = StaffAccounts::make($role);

    $this->actingAs($staff, 'web')->get('http://a.test/admin/berkas')->assertStatus($status);
})->with([
    'admin sekolah' => [SchoolRole::AdminSekolah, 200],
    'panitia' => [SchoolRole::Panitia, 200],
    'bendahara' => [SchoolRole::Bendahara, 403],
    'pimpinan' => [SchoolRole::Pimpinan, 403],
    'petugas perlengkapan' => [SchoolRole::PetugasPerlengkapan, 403],
]);

it('sends guests to the sign-in page from every staff route', function (string $method, string $path): void {
    $type = Fx::uploadType();
    $registration = Fx::registration();
    $document = Fx::uploaded($registration, $type);
    $path = strtr($path, ['{r}' => (string) $registration->id, '{t}' => (string) $type->id, '{v}' => (string) $document->current_version_id]);

    $this->call($method, 'http://a.test'.$path)->assertRedirect('/masuk');
})->with([
    ['GET', '/admin/berkas'],
    ['GET', '/admin/berkas/{r}/tanda-terima'],
    ['GET', '/admin/berkas/versi/{v}'],
    ['POST', '/admin/berkas/{r}/jenis/{t}/periksa'],
    ['POST', '/admin/berkas/{r}/jenis/{t}/terima'],
    ['POST', '/admin/berkas/{r}/jenis/{t}/ganti'],
]);

it('keeps staff without the checking permission away from every action', function (string $path): void {
    $type = Fx::uploadType();
    $registration = Fx::registration();
    Fx::uploaded($registration, $type);
    $bendahara = StaffAccounts::make(SchoolRole::Bendahara);

    $this->actingAs($bendahara, 'web')->post(Fx::base($registration, $type).$path, [
        'verdict' => 'diterima',
        'file' => BerkasFixtures::file('a.pdf', BerkasFixtures::pdf()),
    ])->assertForbidden();
    $this->actingAs($bendahara, 'web')->get('http://a.test/admin/berkas/'.$registration->id.'/tanda-terima')->assertForbidden();
})->with(['/periksa', '/terima', '/ganti']);

it('puts registrations with documents waiting for a check first, the longest waiting on top', function (): void {
    $type = Fx::uploadType();
    $none = Fx::registration(registration: ['registration_number' => 'Q-NONE', 'registered_at' => now()->subDays(9)]);
    $late = Fx::registration(registration: ['registration_number' => 'Q-LATE']);
    $early = Fx::registration(registration: ['registration_number' => 'Q-EARLY']);
    $checked = Fx::registration(registration: ['registration_number' => 'Q-DONE', 'registered_at' => now()->subDays(5)]);
    Fx::registration(registration: ['registration_number' => 'Q-CANCELLED', 'status' => RegistrationStatus::Cancelled]);

    $this->travel(-3)->hours();
    Fx::uploaded($early, $type);
    $this->travelBack();
    Fx::uploaded($late, $type);
    Fx::uploaded($checked, $type, StudentDocumentStatus::Diterima);

    expect(berkasQueue())->toBe(['Q-EARLY', 'Q-LATE', 'Q-NONE', 'Q-DONE'])
        ->and($none->id)->toBeInt();

    $response = $this->actingAs(StaffAccounts::make(SchoolRole::Panitia), 'web')->get('http://a.test/admin/berkas')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Berkas/Staf/Antrean')
            ->where('registrations.data.0.waitingCount', 1)
            ->where('registrations.data.2.waitingCount', 0)
            ->where('registrations.data.2.waitingSince', null)
            ->where('opened', null)
            ->has('statusOptions', 4));
    expect($response->viewData('page')['props']['registrations']['data'][0]['waitingSince'])->toBeString();
});

it('filters by document type, status and wave and finds a number or a name', function (): void {
    $kk = Fx::uploadType();
    $akta = Fx::uploadType();
    $waveOne = Fx::wave();
    $waveTwo = Fx::wave();
    $ani = Fx::registration(['full_name' => 'Ani Lestari'], ['registration_number' => 'F-ANI'], $waveOne);
    $budi = Fx::registration(['full_name' => 'Budi Santoso'], ['registration_number' => 'F-BUDI'], $waveTwo);
    Fx::registration(['full_name' => 'Citra Dewi'], ['registration_number' => 'F-CITRA'], $waveOne);
    Fx::uploaded($ani, $kk);
    Fx::uploaded($budi, $akta, StudentDocumentStatus::Ditolak);

    expect(berkasQueue('?filter[jenis]='.$kk->id))->toBe(['F-ANI'])
        ->and(berkasQueue('?filter[status]=ditolak'))->toBe(['F-BUDI'])
        ->and(berkasQueue('?filter[jenis]='.$kk->id.'&filter[status]=ditolak'))->toBe([])
        ->and(berkasQueue('?filter[gelombang]='.$waveOne->id))->toBe(['F-ANI', 'F-CITRA'])
        ->and(berkasQueue('?q=f-bu'))->toBe(['F-BUDI'])
        ->and(berkasQueue('?q=citra'))->toBe(['F-CITRA'])
        ->and(berkasQueue('?filter[status]=belum-ada'))->toHaveCount(3);
});

it('opens the documents of one registration beside the list', function (): void {
    $type = Fx::uploadType(['code' => 'kk']);
    $paper = Fx::paperType(['code' => 'skl']);
    $registration = Fx::registration(['full_name' => 'Ani Lestari']);
    Fx::uploaded($registration, $type);
    $panitia = StaffAccounts::make(SchoolRole::Panitia);

    $this->actingAs($panitia, 'web')->get('http://a.test/admin/berkas?buka='.$registration->id)
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('opened.id', $registration->id)
            ->where('opened.name', 'Ani Lestari')
            ->where('opened.documentStatus', 'incomplete')
            ->where('opened.panel.permissions', ['verify' => true, 'view' => true])
            ->where('opened.panel.receiptUrl', null)
            ->where('opened.panel.documents.0.code', 'kk')
            ->where('opened.panel.documents.0.status', 'diunggah')
            ->where('opened.panel.documents.0.urls.receive', null)
            ->where('opened.panel.documents.0.urls.verify', '/admin/berkas/'.$registration->id.'/jenis/'.$type->id.'/periksa')
            ->where('opened.panel.documents.1.code', 'skl')
            ->where('opened.panel.documents.1.status', 'belum')
            ->where('opened.panel.documents.1.file', null)
            ->where('opened.panel.documents.1.urls.verify', null)
            ->where('opened.panel.documents.1.urls.receive', '/admin/berkas/'.$registration->id.'/jenis/'.$paper->id.'/terima'));
});

it('gives viewing staff the documents without any action', function (): void {
    $type = Fx::uploadType();
    $registration = Fx::registration();
    Fx::uploaded($registration, $type);
    school('a');
    $data = resolve(RegistrationDocumentsData::class)->for($registration, StaffAccounts::make(SchoolRole::Pimpinan));

    expect($data['permissions'])->toBe(['verify' => false, 'view' => true])
        ->and($data['documents'][0]['urls'])->toBe(['verify' => null, 'receive' => null, 'replace' => null])
        ->and($data['documents'][0]['file']['previewUrl'] ?? null)->toStartWith('/admin/berkas/versi/');
});

it('lists the document types of the presets', function (string $preset): void {
    resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($preset), school('a', makeCurrent: false));
    school('a');
    $registration = Fx::registration();
    $data = resolve(RegistrationDocumentsData::class)->for($registration, StaffAccounts::make(SchoolRole::Panitia));

    expect(array_column($data['documents'], 'code'))->toEqualCanonicalizing(['kk', 'akta', 'foto', 'sk-aktif', 'rapor-skl'])
        ->and(berkasQueue())->toBe([$registration->registration_number]);
})->with(['umum', 'demo']);
