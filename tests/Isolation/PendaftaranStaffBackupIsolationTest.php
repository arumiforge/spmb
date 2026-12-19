<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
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
