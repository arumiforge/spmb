<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Berkas\BerkasFixtures;
use Tests\Feature\Berkas\Staff\StaffBerkasFixtures as Fx;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/../Feature/Pendaftaran/Submit/Support.php';

/**
 * The backup form (`/admin/pendaftar/tambah`, R13, D-254) only reaches the school of the host: the page lists that
 * school's classes and statements, a class id the school does not have is refused, and a saved registration lands in
 * that school's database only.
 */
it('keeps the backup form and what it saves to the school of the host', function (): void {
    kirimSchool('demo', 'b');
    school('b');
    ClassType::query()->update(['name' => 'Kelas Milik B']);
    ClassStatement::query()->update(['text' => 'Pernyataan Milik B']);
    $classB = (int) ClassType::query()->ordered()->value('id');
    School::forgetCurrent();

    $classA = kirimSchool('umum', 'a');
    school('a');
    $staffA = StaffAccounts::make(SchoolRole::Panitia);
    $foreign = max($classA, $classB) + 1000;
    School::forgetCurrent();

    $this->actingAs($staffA, 'web')->get('http://a.test/admin/pendaftar/tambah')
        ->assertOk()
        ->assertDontSee('Kelas Milik B')
        ->assertDontSee('Pernyataan Milik B');

    $answers = [];

    foreach (kirimAnswers($foreign) as $step) {
        $answers = [...$answers, ...$step];
    }

    unset($answers['statements']);

    $this->actingAs($staffA, 'web')->postJson('http://a.test/admin/pendaftar/tambah', ['answers' => $answers, 'statements' => ['data_benar']])
        ->assertJsonValidationErrors('answers.class_type_id');

    $this->actingAs($staffA, 'web')->postJson('http://a.test/admin/pendaftar/tambah', [
        'answers' => [...$answers, 'class_type_id' => $classA],
        'statements' => ['data_benar'],
    ])->assertRedirect();

    school('a');
    expect(Registration::query()->count())->toBe(1);
    school('b');
    expect(Registration::query()->count())->toBe(0);
});

/**
 * Files attached on the backup form (D-255 R7-7) land on the disk of the host's school only, and a document type of
 * another school is refused.
 */
it('keeps the files attached on the backup form to the school of the host', function (): void {
    kirimSchool('demo', 'b');
    school('b');
    Fx::uploadType(['code' => 'u_pengisi']); // Keeps the id of B's type above every id of school A.
    $typeB = Fx::uploadType(['code' => 'u_milik_b', 'name' => 'Berkas Milik B']);
    School::forgetCurrent();

    $classA = kirimSchool('umum', 'a');
    $schoolA = school('a');
    DocumentType::query()->update(['is_active' => false]);
    $typeA = Fx::uploadType(['code' => 'u_milik_a']);
    expect(DocumentType::query()->whereKey($typeB->id)->exists())->toBeFalse();
    $staffA = StaffAccounts::make(SchoolRole::Panitia);
    School::forgetCurrent();

    $answers = [];

    foreach (kirimAnswers($classA) as $step) {
        $answers = [...$answers, ...$step];
    }

    unset($answers['statements']);
    $data = ['answers' => $answers, 'statements' => ['data_benar'], 'method' => 'dibantu'];

    $this->actingAs($staffA, 'web')->get('http://a.test/admin/pendaftar/tambah')
        ->assertOk()
        ->assertDontSee('Berkas Milik B');

    $this->actingAs($staffA, 'web')->withHeader('Accept', 'application/json')->post('http://a.test/admin/pendaftar/tambah', [
        ...$data,
        'files' => [$typeB->id => BerkasFixtures::file('b.pdf', BerkasFixtures::pdf())],
    ])->assertJsonValidationErrors('files.'.$typeB->id);

    $this->actingAs($staffA, 'web')->withHeader('Accept', 'application/json')->post('http://a.test/admin/pendaftar/tambah', [
        ...$data,
        'files' => [$typeA->id => BerkasFixtures::file('a.pdf', BerkasFixtures::pdf())],
    ])->assertRedirect();

    school('a');
    $path = StudentDocumentVersion::query()->sole()->file_path;
    expect(Storage::disk(PrefixStorageTask::DISK)->path($path))->toStartWith(PrefixStorageTask::schoolRoot($schoolA->id).'/')
        ->and(Storage::disk(PrefixStorageTask::DISK)->exists($path))->toBeTrue();

    school('b');
    expect(Storage::disk(PrefixStorageTask::DISK)->exists($path))->toBeFalse()
        ->and(StudentDocumentVersion::query()->count())->toBe(0)
        ->and(Registration::query()->count())->toBe(0);
});
