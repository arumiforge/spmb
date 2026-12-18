<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Form\FieldRules;
use App\Modules\Pendaftaran\Form\FormField;
use App\Modules\Pengaturan\Enums\FieldMode;
use App\Modules\Pengaturan\Enums\FieldType;

/**
 * Server rules of one public form field (D-228): required unless optional or autosaving, type rules from the
 * catalogue hints, and the companions of region and school answers.
 */
it('requires a required field except on autosave', function (): void {
    $field = new FormField('nisn', FieldType::Digits, FieldMode::Required, false, ['id' => 'NISN'], hints: ['digits' => 10]);

    expect(FieldRules::for($field, false)['nisn'])->toBe(['required', 'string', 'digits:10'])
        ->and(FieldRules::for($field, true)['nisn'])->toBe(['nullable', 'string', 'digits:10']);
});

it('checks phones, dates and text length', function (): void {
    $phone = FieldRules::for(new FormField('contact_phone', FieldType::Phone, FieldMode::Required, false, ['id' => 'HP']), false);
    $date = FieldRules::for(new FormField('birth_date', FieldType::Date, FieldMode::Optional, false, ['id' => 'Lahir'], hints: ['past_date' => true]), false);
    $text = FieldRules::for(new FormField('birth_place', FieldType::Text, FieldMode::Optional, false, ['id' => 'Tempat'], hints: ['max' => 60]), false);

    expect($phone['contact_phone'])->toContain('regex:'.FieldRules::PHONE_PATTERN)
        ->and($date['birth_date'])->toContain('nullable', 'date_format:Y-m-d', 'before:today')
        ->and($text['birth_place'])->toContain('max:60');
});

it('adds the code of a region and the reference of a school', function (): void {
    $region = FieldRules::for(new FormField('district', FieldType::Region, FieldMode::Optional, false, ['id' => 'Kecamatan']), false);
    $school = FieldRules::for(new FormField('origin_school_name', FieldType::School, FieldMode::Required, false, ['id' => 'Sekolah']), false);

    expect(array_keys($region))->toBe(['district', 'district_code'])
        ->and(array_keys($school))->toBe(['origin_school_name', 'origin_school_reference_id', 'origin_school_npsn', 'origin_school_type']);
});

it('only shows a conditional field when its condition holds', function (): void {
    $field = new FormField('guardian_name', FieldType::Text, FieldMode::Required, false, ['id' => 'Wali'], visibleIf: ['field' => 'has_guardian', 'equals' => true]);

    expect(FieldRules::for($field, false)['guardian_name'][0])->toBe('exclude_unless:has_guardian,true');
});
