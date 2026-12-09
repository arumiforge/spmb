<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Pendaftaran\Libraries\FormFields;
use Modules\Pendaftaran\Libraries\RegistrationForm;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Referensi\Models\SchoolModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Cleaning and checking the public registration form (overhaul stage 5): modes from FormFields, formats,
 * the guardian question, the parent name rule, the previous school from the list or typed, class, method
 * and statements.
 *
 * @internal
 */
final class RegistrationFormTest extends CIUnitTestCase
{
    use FastDatabase;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        $classId = $this->regularClassId();

        return $overrides + [
            'class_type_id'       => (string) $classId,
            'method'              => 'mandiri',
            'full_name'           => '  Ahmad   Fauzi ',
            'gender'              => 'l',
            'birth_place'         => 'Kudus',
            'birth_date'          => ((int) date('Y') - 12) . '-05-17',
            'nisn'                => '0123 4567-89',
            'address'             => 'Jl. Contoh No. 1',
            'father_name'         => 'Budi',
            'mother_name'         => 'Siti',
            'has_guardian'        => '0',
            'contact_phone'       => '0812-3456 7890',
            'contact_phone_owner' => 'mother',
            'origin_school_name'  => 'SD Negeri 1 Kudus',
            'statements'          => array_map('strval', array_column(model(ClassStatementModel::class, false)->forClass($classId), 'id')),
        ];
    }

    public function testCleansAndAcceptsAValidForm(): void
    {
        [$data, $errors] = (new RegistrationForm(new FormFields([])))->check($this->input(['contact_email' => ' Ibu@Contoh.COM ', 'achievements' => "Juara 1\r\n\r\n\r\n  lomba   adzan "]));

        $this->assertSame([], $errors);
        $this->assertSame(['Ahmad Fauzi', 'L', '0123456789', '081234567890', 'ibu@contoh.com'], [$data['full_name'], $data['gender'], $data['nisn'], $data['contact_phone'], $data['contact_email']]);
        $this->assertSame("Juara 1\n\nlomba adzan", $data['achievements']);
        $this->assertNull($data['religion'], 'optional and empty');
        $this->assertSame([null, 'SD Negeri 1 Kudus', null], [$data['origin_school_id'], $data['origin_school_name'], $data['origin_school_npsn']]);

        $registration = RegistrationForm::toRegistration($data);
        $this->assertSame(['father', 'mother'], array_keys($registration['guardians']), 'no guardian row');
        $this->assertSame(['name' => 'Budi', 'nik' => null, 'phone' => null], $registration['guardians']['father']);
        $this->assertArrayNotHasKey('father_name', $registration);
        $this->assertSame([$this->regularClassId(), 'mandiri', '0'], [$registration['class_type_id'], $registration['method'], $registration['has_guardian']]);
    }

    public function testModesDecideWhatIsAskedAndRequired(): void
    {
        $form = new RegistrationForm(new FormFields(['nik' => 'required', 'nisn' => 'hidden', 'religion' => 'staff', 'rt' => 'optional']));

        [$data, $errors] = $form->check($this->input(['nisn' => 'abc', 'religion' => 'Islam']));
        $this->assertSame(['nik' => 'NIK wajib diisi.'], $errors);
        $this->assertArrayNotHasKey('nisn', $data, 'hidden fields are dropped');
        $this->assertArrayNotHasKey('religion', $data, 'staff fields are dropped');

        [, $errors] = $form->check($this->input(['nik' => '1234', 'full_name' => '', 'gender' => '']));
        $this->assertSame('NIK harus 16 angka.', $errors['nik']);
        $this->assertSame('Nama lengkap wajib diisi.', $errors['full_name']);
        $this->assertSame('Pilih jenis kelamin.', $errors['gender']);
    }

    public function testFormats(): void
    {
        $form       = new RegistrationForm(new FormFields(['religion' => 'optional', 'father_nik' => 'optional', 'father_phone' => 'optional']));
        [, $errors] = $form->check($this->input([
            'full_name'           => 'Ahmad 2',
            'nisn'                => '123',
            'religion'            => 'Lainnya',
            'rt'                  => '1234',
            'rw'                  => 'a1',
            'postal_code'         => '5931',
            'child_order'         => '21',
            'siblings_count'      => '25',
            'father_nik'          => '33190117051500',
            'father_phone'        => '12345',
            'alt_phone'           => '0812',
            'contact_email'       => 'bukan-email',
            'contact_phone_owner' => 'tetangga',
            'birth_date'          => '2026-02-30',
            'graduation_year'     => '1990',
        ]));

        $this->assertSame(lang('Daftar.errors.fullName', ['Nama lengkap']), $errors['full_name']);
        $this->assertSame('NISN harus 10 angka.', $errors['nisn']);
        $this->assertSame('Pilih agama.', $errors['religion']);
        $this->assertSame('RT paling banyak 3 angka.', $errors['rt']);
        $this->assertSame('RW hanya boleh berisi angka.', $errors['rw']);
        $this->assertSame('Kode pos harus 5 angka.', $errors['postal_code']);
        $this->assertSame('Anak ke- diisi angka 0 sampai 20.', $errors['child_order']);
        $this->assertArrayHasKey('siblings_count', $errors);
        $this->assertSame('NIK ayah harus 16 angka.', $errors['father_nik']);
        $this->assertStringStartsWith('Nomor HP ayah hanya boleh', $errors['father_phone']);
        $this->assertArrayHasKey('alt_phone', $errors);
        $this->assertSame(lang('Daftar.errors.email'), $errors['contact_email']);
        $this->assertSame('Pilih nomor WhatsApp ini milik.', $errors['contact_phone_owner']);
        $this->assertSame(lang('Daftar.errors.birthDate'), $errors['birth_date']);
        $this->assertSame(lang('Daftar.errors.graduationYear'), $errors['graduation_year']);
    }

    public function testGuardianQuestionAndParentNames(): void
    {
        $form = new RegistrationForm(new FormFields([]));

        [$data, $errors] = $form->check($this->input(['has_guardian' => '0', 'guardian_name' => 'Nenek', 'guardian_relation' => 'Nenek']));
        $this->assertSame([], $errors);
        $this->assertSame([null, null, '0'], [$data['guardian_name'], $data['guardian_relation'], $data['has_guardian']], '"Tidak ada wali" clears the guardian');

        [, $errors] = $form->check($this->input(['has_guardian' => '1', 'guardian_name' => '']));
        $this->assertSame(['guardian_name' => lang('Daftar.errors.guardianName')], $errors);

        [$data, $errors] = $form->check($this->input(['has_guardian' => '1', 'guardian_name' => 'Nenek Aminah', 'father_name' => '', 'mother_name' => '']));
        $this->assertSame([], $errors, 'the guardian name is enough');
        $guardians = RegistrationForm::toRegistration($data)['guardians'];
        $this->assertSame(['guardian'], array_keys($guardians), 'empty parents get no row');
        $this->assertSame('Nenek Aminah', $guardians['guardian']['name']);

        [, $errors] = $form->check($this->input(['father_name' => '', 'mother_name' => '']));
        $this->assertSame(['father_name' => lang('Daftar.errors.parentName')], $errors);

        [, $errors] = $form->check($this->input(['has_guardian' => 'mungkin']));
        $this->assertArrayHasKey('has_guardian', $errors);
    }

    public function testSchoolFromTheListOrTyped(): void
    {
        $id   = (int) model(SchoolModel::class, false)->insert(['npsn' => '20318123', 'name' => 'MI NU Contoh', 'level' => 'MI', 'is_active' => 1]);
        $form = new RegistrationForm(new FormFields([]));

        [$data, $errors] = $form->check($this->input(['origin_school_id' => (string) $id, 'origin_school_name' => '']));
        $this->assertSame([], $errors);
        $this->assertSame([$id, 'MI NU CONTOH', '20318123', 'MI'], [$data['origin_school_id'], mb_strtoupper((string) $data['origin_school_name']), $data['origin_school_npsn'], $data['origin_school_type']]);

        [$data, $errors] = $form->check($this->input(['origin_school_id' => '999999', 'origin_school_name' => 'SD Swasta Baru']));
        $this->assertSame([], $errors);
        $this->assertSame([null, 'SD Swasta Baru', null], [$data['origin_school_id'], $data['origin_school_name'], $data['origin_school_type']]);

        [, $errors] = $form->check($this->input(['origin_school_id' => '', 'origin_school_name' => ' ']));
        $this->assertSame(['origin_school_name' => lang('Daftar.errors.school')], $errors);
    }

    public function testClassMethodAndStatements(): void
    {
        $tahfidz = $this->makeClassType(2, 'Kelas Tahfidz');
        $off     = $this->makeClassType(3, 'Kelas Lama', ['is_active' => 0]);
        model(ClassStatementModel::class, false)->insert(['class_type_id' => $tahfidz, 'code' => 'siap_mondok', 'text' => 'Saya siap mondok.', 'is_required' => 1]);
        $form = new RegistrationForm(new FormFields([]));

        [, $errors] = $form->check($this->input(['class_type_id' => (string) $tahfidz]));
        $this->assertSame(['statements' => lang('Daftar.errors.statements')], $errors, 'the regular ticks do not cover Tahfidz');

        [$data, $errors] = $form->check($this->input(['class_type_id' => (string) $tahfidz, 'statements' => array_map('strval', array_column(model(ClassStatementModel::class, false)->forClass($tahfidz), 'id'))]));
        $this->assertSame([], $errors);
        $this->assertCount(2, $data['statements']);

        [, $errors] = $form->check($this->input(['class_type_id' => (string) $off, 'method' => 'online']));
        $this->assertSame(lang('Daftar.class.required'), $errors['class_type_id']);
        $this->assertSame(lang('Daftar.method.required'), $errors['method']);
    }
}
