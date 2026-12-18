<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Forms;

use App\Modules\Pengaturan\Enums\SectionKind;

/**
 * The standard applicant form (D-228, preset value `"form": "standard"`): the steps of the previous system's form —
 * the student (with the address), the parents or guardian (with the contact number), the origin school, the choices
 * (class and documents) and the final check (summary and the class statements) — with every built-in field in its
 * default mode. Built-in fields carry no label: the renderer uses the catalogue's default unless a school overrides it.
 */
final class StandardForm
{
    public const string PRESET_VALUE = 'standard';

    /** The yes/no answer that shows the guardian fields. */
    private const array GUARDIAN_SHOWN = ['field' => 'has_guardian', 'equals' => true];

    /**
     * @return array{steps: list<array<string, mixed>>}
     */
    public static function definition(): array
    {
        return ['steps' => [
            self::step('student', ['Data calon murid', 'Future student', 'بيانات الطالب الجديد'], [
                self::section('student', ['Data calon murid', 'Future student\'s details', 'بيانات الطالب الجديد'], [
                    'full_name', 'gender', 'birth_place', 'birth_date', 'nisn', 'nik', 'kk_number', 'religion',
                    'child_order', 'siblings_count', 'phone', 'achievements',
                ]),
                self::section('address', ['Alamat tempat tinggal', 'Home address', 'عنوان السكن'], [
                    'address', 'rt', 'rw', 'province', 'regency', 'district', 'village', 'postal_code',
                ]),
            ]),
            self::step('parents', ['Orang tua atau wali', 'Parents or guardian', 'الوالدان أو ولي الأمر'], [
                self::section('father', ['Ayah', 'Father', 'الأب'], ['father_name', 'father_nik', 'father_phone']),
                self::section('mother', ['Ibu', 'Mother', 'الأم'], ['mother_name', 'mother_nik', 'mother_phone']),
                self::section('guardian', ['Wali', 'Guardian', 'ولي الأمر'], [
                    'has_guardian',
                    ['guardian_name', self::GUARDIAN_SHOWN],
                    ['guardian_relation', self::GUARDIAN_SHOWN],
                    ['guardian_nik', self::GUARDIAN_SHOWN],
                    ['guardian_phone', self::GUARDIAN_SHOWN],
                ]),
                self::section('contact', ['Nomor yang bisa dihubungi', 'Contact number', 'رقم التواصل'], [
                    'contact_phone', 'contact_phone_owner', 'alt_phone', 'contact_email',
                ]),
            ]),
            self::step('school', ['Sekolah asal', 'Previous school', 'المدرسة السابقة'], [
                self::section('origin_school', ['Sekolah asal', 'Previous school', 'المدرسة السابقة'], ['origin_school_name', 'graduation_year']),
            ]),
            self::step('choices', ['Pilihan dan berkas', 'Choices and documents', 'الاختيارات والمستندات'], [
                self::section('class', ['Pilihan kelas', 'Class choice', 'اختيار الصف'], ['class_type_id']),
                self::section('documents', ['Berkas', 'Documents', 'المستندات'], kind: SectionKind::Documents),
            ]),
            self::step('check', ['Periksa dan kirim', 'Check and send', 'المراجعة والإرسال'], [
                self::section('summary', ['Periksa isian', 'Check your answers', 'راجع إجاباتك'], kind: SectionKind::Summary),
                self::section('statements', ['Pernyataan', 'Statements', 'الإقرارات'], kind: SectionKind::Statements),
            ]),
        ]];
    }

    /**
     * Whether a definition is the standard form (after normalising both).
     *
     * @param  array<string, mixed>  $definition
     */
    public static function matches(array $definition): bool
    {
        return FormDefinitionValidator::normalise($definition) === FormDefinitionValidator::normalise(self::definition());
    }

    /**
     * @param  array{0: string, 1: string, 2: string}  $label
     * @param  list<array<string, mixed>>  $sections
     * @return array<string, mixed>
     */
    private static function step(string $key, array $label, array $sections): array
    {
        return ['key' => $key, 'label' => self::label($label), 'sections' => $sections];
    }

    /**
     * @param  array{0: string, 1: string, 2: string}  $label
     * @param  list<string|array{0: string, 1: array<string, mixed>}>  $fields  key, or [key, visible_if]
     * @return array<string, mixed>
     */
    private static function section(string $key, array $label, array $fields = [], SectionKind $kind = SectionKind::Fields): array
    {
        $section = ['key' => $key, 'label' => self::label($label), 'kind' => $kind->value];

        if ($kind === SectionKind::Fields) {
            $section['fields'] = array_map(static function (string|array $field): array {
                [$key, $visibleIf] = is_string($field) ? [$field, null] : $field;
                $entry = ['key' => $key, 'mode' => FieldCatalogue::get($key)?->defaultMode->value];

                return $visibleIf === null ? $entry : [...$entry, 'visible_if' => $visibleIf];
            }, $fields);
        }

        return $section;
    }

    /**
     * @param  array{0: string, 1: string, 2: string}  $label
     * @return array{id: string, en: string, ar: string}
     */
    private static function label(array $label): array
    {
        return ['id' => $label[0], 'en' => $label[1], 'ar' => $label[2]];
    }
}
