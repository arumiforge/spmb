<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use Illuminate\Support\Facades\Date;
use Tests\Support\SignInSession;

require_once __DIR__.'/../Form/Support.php';

/**
 * The drafts API end to end on both presets (R11, D-241): start after the class choice, save every step of the
 * standard form with valid answers, and the draft has no problems left, so it can be sent.
 */
beforeEach(function (): void {
    SignInSession::boot($this);
});

/**
 * Opens registration in school `a` on `$preset` and returns its classes by code with their required statements.
 *
 * @return array<string, array{id: int, statements: list<string>}>
 */
function presetFlowSchool(string $preset): array
{
    formSchool('a', $preset);

    if ($preset === 'demo') {
        test()->travelTo(Date::parse('2027-01-10 03:00', 'UTC'));
    } else {
        formOpenWave();
    }

    $form = ApplicantForm::current();
    $classes = [];

    foreach (ClassType::query()->ordered()->get() as $class) {
        $classes[(string) $class->code] = [
            'id' => (int) $class->id,
            'statements' => array_values(array_map(
                static fn (ClassStatement $statement): string => (string) $statement->code,
                array_filter($form->statements((int) $class->id), static fn (ClassStatement $statement): bool => $statement->is_required),
            )),
        ];
    }

    School::forgetCurrent();

    return $classes;
}

/**
 * Valid answers per step of the standard form.
 *
 * @param  list<string>  $statements
 * @return array<string, array<string, mixed>>
 */
function presetFlowAnswers(int $classId, array $statements): array
{
    return [
        'student' => formStudentAnswers(),
        'parents' => ['mother_name' => 'Ibu Contoh', 'contact_phone' => '0812 3456 7890', 'contact_phone_owner' => 'mother'],
        'school' => ['origin_school_name' => 'SD Contoh', 'graduation_year' => 2027],
        'choices' => ['class_type_id' => $classId],
        'check' => ['statements' => $statements],
    ];
}

it('takes a draft through every step until nothing is missing', function (string $preset, string $classCode): void {
    $classes = presetFlowSchool($preset);
    $class = $classes[$classCode] ?? throw new RuntimeException("Class {$classCode} is missing on preset {$preset}.");

    expect($class['statements'])->not->toBeEmpty();

    formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $class['id'], 'method' => 'mandiri', 'locale' => 'id'])
        ->assertCreated()
        ->assertJsonPath('draft.step', 'student');

    $answers = presetFlowAnswers($class['id'], $class['statements']);
    $keys = array_keys($answers);

    foreach ($keys as $index => $step) {
        $response = formSend('PUT', "http://a.test/daftar/draf/langkah/{$step}", ['answers' => $answers[$step]])->assertOk();

        if (isset($keys[$index + 1])) {
            $response->assertJsonPath('draft.step', $keys[$index + 1]);
        }
    }

    $problems = school('a')->execute(static function (): array {
        $draft = RegistrationDraft::query()->sole();

        return ApplicantForm::forDraft($draft)->problems($draft);
    });

    expect($problems)->toBe([]);
})->with([
    'umum, the one class' => ['umum', '1'],
    'demo, the regular class' => ['demo', '1'],
    'demo, the class with its own statement' => ['demo', '2'],
]);

it('lists what is still missing while a step was only autosaved', function (string $preset): void {
    $class = presetFlowSchool($preset)['1'] ?? throw new RuntimeException('Class 1 is missing.');

    formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $class['id'], 'method' => 'mandiri', 'locale' => 'id'])->assertCreated();
    formSend('PUT', 'http://a.test/daftar/draf/langkah/student', ['autosave' => true, 'answers' => ['full_name' => 'Siti']])->assertOk();

    $problems = school('a')->execute(static function (): array {
        $draft = RegistrationDraft::query()->sole();

        return ApplicantForm::forDraft($draft)->problems($draft);
    });

    expect($problems)->toHaveKeys(['nisn', 'birth_date', 'contact_phone', 'origin_school_name'])
        ->not->toHaveKey('full_name');
})->with(['umum', 'demo']);
