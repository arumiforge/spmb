<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Form\FormField;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;

require_once __DIR__.'/Support.php';

/**
 * The public form engine (D-228, D-241) on the umum and demo presets: steps and rules from the published form,
 * staff and hidden fields kept out, custom fields, documents per method and statements per class.
 */
function formDraftFor(ApplicantForm $form, ?RegistrationMethod $method = RegistrationMethod::Mandiri, array $data = []): RegistrationDraft
{
    $wave = RegistrationWave::query()->first() ?? formOpenWave();

    return RegistrationDraft::query()->create([
        'token_hash' => RegistrationDraft::hashToken(bin2hex(random_bytes(8))),
        'academic_year_id' => $wave->academic_year_id,
        'wave_id' => $wave->id,
        'class_type_id' => ClassType::query()->value('id'),
        'form_definition_id' => $form->version?->id,
        'method' => $method,
        'locale' => 'id',
        'data' => $data,
        'expires_at' => now()->addMinutes(30),
    ]);
}

it('builds the standard steps with required and optional rules', function (string $preset): void {
    formSchool('a', $preset);
    $form = ApplicantForm::current();
    $draft = formDraftFor($form);
    $rules = $form->rulesForStep('student', $draft);

    expect($form->version)->not->toBeNull()
        ->and($form->stepKeys())->toBe(['student', 'parents', 'school', 'choices', 'check'])
        ->and($rules['full_name'])->toContain('required')
        ->and($rules['nik'])->toContain('nullable')
        ->and($rules['nik'])->toContain('digits:16')
        ->and($rules)->toHaveKey('province_code')
        ->and($form->rulesForStep('student', $draft, partial: true)['full_name'])->not->toContain('required')
        ->and(array_keys($form->rulesForAll($draft)))->toContain('contact_phone', 'class_type_id', 'statements');
})->with(['umum', 'demo']);

it('keeps staff and hidden fields out of the page and the answers, and adds custom fields', function (string $preset): void {
    formSchool('a', $preset);
    formPublish(formCustomDefinition());
    $form = ApplicantForm::current();
    $draft = formDraftFor($form);
    $keys = array_map(static fn (FormField $field): string => $field->key, $form->publicFields());
    $props = json_encode($form->toProps('id', $draft), JSON_THROW_ON_ERROR);

    expect($keys)->not->toContain('nik', 'kk_number')
        ->and($keys)->toContain('quran_juz', 'school_status')
        ->and($form->customKeys())->toBe(['quran_juz', 'school_status'])
        ->and($props)->not->toContain('"nik"')
        ->and($props)->not->toContain('kk_number')
        ->and($form->rulesForStep('student', $draft))->not->toHaveKey('nik')
        ->and($form->rulesForStep('school', $draft)['quran_juz'])->toContain('required')
        ->and($form->normalise('student', ['nik' => '3301010101010001', 'kk_number' => '1', 'full_name' => 'A']))->toBe(['full_name' => 'A']);

    $check = $form->check('school', $draft, ['origin_school_name' => 'SD Contoh', 'school_status' => 'luar']);

    expect($check['values'])->toBe([])
        ->and(array_keys($check['errors']))->toBe(['quran_juz', 'school_status'])
        ->and($check['errors']['quran_juz'][0])->toBe('Hafalan juz belum diisi.');
})->with(['umum', 'demo']);

it('normalises answers and gives friendly messages in the draft language', function (): void {
    formSchool('a', 'umum');
    $form = ApplicantForm::current();
    $draft = formDraftFor($form);

    $ok = $form->check('student', $draft, [...formStudentAnswers(), 'phone' => '+62 812-3456-7890']);

    expect($ok['errors'])->toBe([])
        ->and($ok['values']['full_name'])->toBe('Ahmad Fauzi')
        ->and($ok['values']['nisn'])->toBe('0123456789')
        ->and($ok['values']['phone'])->toBe('081234567890');

    $draft->update(['locale' => 'en']);
    $bad = $form->check('student', $draft, [...formStudentAnswers(), 'phone' => '12345', 'nisn' => '12']);

    expect($bad['errors']['phone'][0])->toContain('starting with 08')
        ->and($bad['errors']['nisn'][0])->toBe('NISN (national student number) must have 10 digits.');
});

it('keeps valid answers on autosave and drops the others', function (): void {
    formSchool('a', 'umum');
    $form = ApplicantForm::current();
    $draft = formDraftFor($form);

    $result = $form->check('student', $draft, ['full_name' => 'Siti', 'nisn' => '12', 'birth_date' => '2999-01-01'], partial: true);

    expect($result['values'])->toHaveKey('full_name', 'Siti')
        ->and($result['values'])->not->toHaveKeys(['nisn', 'birth_date'])
        ->and(array_keys($result['errors']))->toBe(['birth_date', 'nisn']);
});

it('asks the guardian only when the family says there is one', function (): void {
    formSchool('a', 'umum');
    $form = ApplicantForm::current();
    $draft = formDraftFor($form);
    $parents = ['contact_phone' => '081234567890', 'contact_phone_owner' => 'mother', 'guardian_name' => str_repeat('x', 300)];

    expect($form->check('parents', $draft, [...$parents, 'has_guardian' => false])['errors'])->toBe([])
        ->and($form->check('parents', $draft, [...$parents, 'has_guardian' => 'ya'])['errors'])->toHaveKey('guardian_name');
});

it('lists the documents of the method and the statements of the class', function (): void {
    formSchool('a', 'demo');
    $form = ApplicantForm::current();
    $self = array_map(static fn (DocumentType $type): string => $type->code, $form->documentTypes(RegistrationMethod::Mandiri));
    $assisted = array_map(static fn (DocumentType $type): string => $type->code, $form->documentTypes(RegistrationMethod::Dibantu));
    $draft = formDraftFor($form);

    expect($self)->not->toContain('kk')
        ->and($assisted)->toContain('kk')
        ->and(count($assisted))->toBeGreaterThan(count($self));

    $check = $form->check('check', $draft, ['statements' => []]);

    expect($check['errors'])->toHaveKey('statements')
        ->and($form->check('check', $draft, ['statements' => ['data_benar']])['errors'])->toBe([])
        ->and($form->check('check', $draft, ['statements' => []], partial: true)['errors'])->toBe([]);
});

it('never asks about income, occupation or education', function (string $preset): void {
    formSchool('a', $preset);
    $form = ApplicantForm::current();
    $props = mb_strtolower(json_encode($form->toProps('id', formDraftFor($form)), JSON_THROW_ON_ERROR));
    $keys = implode(' ', array_map(static fn (FormField $field): string => $field->key, $form->fields()));

    foreach (['income', 'salary', 'occupation', 'job', 'education', 'penghasilan', 'pekerjaan', 'pendidikan'] as $word) {
        expect($keys)->not->toContain($word)
            ->and($props)->not->toContain($word);
    }
})->with(['umum', 'demo']);

it('shows the page texts in the request language with lookups for regions and schools', function (): void {
    formSchool('a', 'demo');
    $form = ApplicantForm::current();
    $draft = formDraftFor($form);
    $english = $form->toProps('en', $draft);
    $indonesian = $form->toProps('id', $draft);
    $address = collect($english['steps'][0]['sections'][1]['fields'])->keyBy('key');
    $school = $english['steps'][2]['sections'][0]['fields'][0];

    expect($english['steps'][0]['sections'][0]['fields'][0]['key'])->toBe('full_name')
        ->and($english['steps'][0]['sections'][0]['fields'][0]['required'])->toBeTrue()
        ->and($english['steps'][0]['sections'][0]['fields'][0]['label'])->not->toBe($indonesian['steps'][0]['sections'][0]['fields'][0]['label'])
        ->and($address['regency']['lookup'])->toMatchArray(['search' => '/wilayah/cari', 'level' => 2, 'code_key' => 'regency_code'])
        ->and($school['lookup']['search'])->toBe('/sekolah-asal/cari');
});
