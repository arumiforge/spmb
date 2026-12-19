<?php

declare(strict_types=1);

use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Tests\Feature\Berkas\BerkasFixtures;
use Tests\Feature\Pendaftaran\Applicant\StatusFixtures;
use Tests\Support\Applicants;

/**
 * An applicant's access reaches only their own registration (D-246): another registration of the same school is
 * never shown, corrected or given files, whatever the request carries, and the page carries nothing the applicant
 * may not see (income, occupation, education, full NIK/KK).
 */
beforeEach(function (): void {
    school('a');
});

/**
 * @return array{Registration, Registration}
 */
function twoApplicants(): array
{
    $first = Applicants::registration(['full_name' => 'Pendaftar Pertama', 'address' => 'Alamat pertama']);

    return [
        $first,
        Applicants::registration([
            'full_name' => 'Pendaftar Kedua',
            'address' => 'Alamat kedua',
            'nik' => '3300000000007777',
            'nisn' => '0140000777',
            'kk_number' => '3300000000008888',
        ], wave: RegistrationWave::query()->findOrFail($first->wave_id)),
    ];
}

it('shows only the own registration', function (): void {
    [$mine, $other] = twoApplicants();
    StatusFixtures::uploadType(['name' => 'Akta kelahiran']);

    foreach (['cek-status/data', 'cek-status/ubah', 'cek-status/data?registration='.$other->id, 'cek-status/ubah?id='.$other->id] as $path) {
        $content = (string) StatusFixtures::as($mine)->get('http://a.test/'.$path)->assertOk()->getContent();
        school('a');

        expect($content)->not->toContain('Pendaftar Kedua')
            ->and($content)->not->toContain('Alamat kedua')
            ->and($content)->not->toContain((string) $other->registration_number)
            ->and($content)->not->toContain('7777')
            ->and($content)->not->toContain('8888');
    }
});

it('never corrects or gives files to another registration', function (): void {
    [$mine, $other] = twoApplicants();
    $type = StatusFixtures::uploadType();

    StatusFixtures::as($mine)->put('http://a.test/cek-status/ubah', [
        'locale' => 'id',
        'address' => 'Alamat diubah',
        'contact_phone' => '081234567890',
        'contact_phone_owner' => 'mother',
        'registration_id' => $other->id,
        'student_id' => $other->student_id,
        'id' => $other->id,
    ])->assertRedirect('http://a.test/cek-status/data');
    school('a');
    StatusFixtures::as($mine)->post('http://a.test/cek-status/berkas/'.$type->id, [
        'locale' => 'id',
        'file' => BerkasFixtures::file('akta.pdf', BerkasFixtures::pdf()),
        'registration_id' => $other->id,
    ])->assertRedirect('http://a.test/cek-status/data');
    school('a');

    expect(Student::query()->findOrFail($mine->student_id)->address)->toBe('Alamat diubah')
        ->and(Student::query()->findOrFail($other->student_id)->address)->toBe('Alamat kedua')
        ->and(StudentDocument::query()->pluck('registration_id')->all())->toBe([$mine->id]);
});

it('carries no income, occupation, education or full numbers in the page', function (): void {
    [$mine] = twoApplicants();
    Guardian::query()->where('student_id', $mine->student_id)->update(['phone' => '081299990000']);

    foreach (['cek-status/data', 'cek-status/ubah'] as $path) {
        $content = (string) StatusFixtures::as($mine)->get('http://a.test/'.$path)->assertOk()->getContent();
        school('a');

        expect($content)->not->toContain('3300000000000001')
            ->and($content)->not->toContain('3300000000000002')
            ->and($content)->not->toContain('081299990000')
            ->and($content)->not->toContain('income')
            ->and($content)->not->toContain('penghasilan')
            ->and($content)->not->toContain('occupation')
            ->and($content)->not->toContain('education');
    }
});

it('opens no staff page with an applicant\'s access', function (): void {
    [$mine] = twoApplicants();

    foreach (['dasbor', 'pengaturan/nomor-pendaftaran'] as $path) {
        $response = StatusFixtures::as($mine)->get('http://a.test/'.$path);
        school('a');

        expect($response->isRedirect())->toBeTrue()
            ->and((string) $response->headers->get('Location'))->not->toContain($path);
    }
});
