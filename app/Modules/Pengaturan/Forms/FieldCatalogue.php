<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Forms;

use App\Modules\Pengaturan\Enums\FieldMode;
use App\Modules\Pengaturan\Enums\FieldType;

/**
 * The built-in fields of the applicant form (D-037, D-120, D-126, D-228), carried over from the previous system's
 * registration form. Keys are the names the Pendaftaran stage stores (student and registration columns; parent
 * columns as `<relation>_<column>`). A form definition places them in steps and sections and sets their mode; the
 * labels here are the defaults a definition may override.
 *
 * - Fixed fields (one allowed mode, `required`) must be in every form: the name, sex, birth place and date, address,
 *   main WhatsApp number, origin school and class choice.
 * - `personal` fields are stored encrypted with a blind index (NIK, NISN, family card numbers; CLAUDE.md).
 * - NIK may be asked or filled by staff but not hidden: duplicate checks need it.
 * - Occupation, education and income are not form fields: they belong to the re-registration interview (D-126).
 *
 * Pure code, no school state: safe under Octane.
 */
final class FieldCatalogue
{
    /** Parent and guardian names: at least one of them stays on the public form. */
    public const array PARENT_NAMES = ['father_name', 'mother_name', 'guardian_name'];

    /** @var array<string, BuiltInField>|null */
    private static ?array $fields = null;

    /**
     * Every built-in field by key, in the order of the standard form.
     *
     * @return array<string, BuiltInField>
     */
    public static function all(): array
    {
        if (self::$fields !== null) {
            return self::$fields;
        }

        $fields = [];

        foreach (self::definitions() as $field) {
            $fields[$field->key] = $field;
        }

        return self::$fields = $fields;
    }

    public static function has(string $key): bool
    {
        return isset(self::all()[$key]);
    }

    public static function get(string $key): ?BuiltInField
    {
        return self::all()[$key] ?? null;
    }

    /**
     * Keys of the fields every form must hold.
     *
     * @return list<string>
     */
    public static function fixed(): array
    {
        return array_values(array_map(
            static fn (BuiltInField $field): string => $field->key,
            array_filter(self::all(), static fn (BuiltInField $field): bool => $field->isFixed()),
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function toArray(): array
    {
        return array_values(array_map(static fn (BuiltInField $field): array => $field->toArray(), self::all()));
    }

    /**
     * @return list<BuiltInField>
     */
    private static function definitions(): array
    {
        $fixed = [FieldMode::Required];
        $any = FieldMode::cases();
        $noHide = [FieldMode::Required, FieldMode::Optional, FieldMode::Staff];
        $required = FieldMode::Required;
        $optional = FieldMode::Optional;

        return [
            // Student
            new BuiltInField('full_name', FieldType::Text, self::t('Nama lengkap', 'Full name', 'الاسم الكامل'), $required, $fixed, ['max' => 100],
                help: self::t('Tulis sesuai akta kelahiran.', 'As written on the birth certificate.', 'كما هو مكتوب في شهادة الميلاد.')),
            new BuiltInField('gender', FieldType::Choice, self::t('Jenis kelamin', 'Sex', 'الجنس'), $required, $fixed, choices: [
                'L' => self::t('Laki-laki', 'Male', 'ذكر'),
                'P' => self::t('Perempuan', 'Female', 'أنثى'),
            ]),
            new BuiltInField('birth_place', FieldType::Text, self::t('Tempat lahir', 'Place of birth', 'مكان الميلاد'), $required, $fixed, ['max' => 60]),
            new BuiltInField('birth_date', FieldType::Date, self::t('Tanggal lahir', 'Date of birth', 'تاريخ الميلاد'), $required, $fixed, ['past_date' => true],
                help: self::t('Dipakai bersama nomor pendaftaran untuk cek status.', 'Used with the registration number to check the status.', 'يُستخدم مع رقم التسجيل للاستعلام عن الحالة.')),
            new BuiltInField('nisn', FieldType::Digits, self::t('NISN', 'NISN (national student number)', 'الرقم الوطني للطالب (NISN)'), $required, $any, ['digits' => 10], personal: true,
                help: self::t('10 angka. Bisa ditanyakan ke sekolah asal.', '10 digits. Ask the previous school if you do not know it.', '10 أرقام. يمكن السؤال عنه في المدرسة السابقة.')),
            new BuiltInField('nik', FieldType::Digits, self::t('NIK', 'NIK (national identity number)', 'رقم الهوية الوطنية (NIK)'), $optional, $noHide, ['digits' => 16], personal: true,
                help: self::t('16 angka, ada di Kartu Keluarga.', '16 digits, on the family card (Kartu Keluarga).', '16 رقمًا، موجود في بطاقة العائلة.')),
            new BuiltInField('kk_number', FieldType::Digits, self::t('Nomor Kartu Keluarga', 'Family card number (Kartu Keluarga)', 'رقم بطاقة العائلة'), $optional, $any, ['digits' => 16], personal: true,
                help: self::t('16 angka di bagian atas Kartu Keluarga.', '16 digits at the top of the family card.', '16 رقمًا في أعلى بطاقة العائلة.')),
            new BuiltInField('religion', FieldType::Choice, self::t('Agama', 'Religion', 'الدين'), $optional, $any, choices: [
                'Islam' => self::t('Islam', 'Islam', 'الإسلام'),
                'Kristen' => self::t('Kristen', 'Protestant', 'البروتستانتية'),
                'Katolik' => self::t('Katolik', 'Catholic', 'الكاثوليكية'),
                'Hindu' => self::t('Hindu', 'Hindu', 'الهندوسية'),
                'Buddha' => self::t('Buddha', 'Buddhist', 'البوذية'),
                'Konghucu' => self::t('Konghucu', 'Confucian', 'الكونفوشيوسية'),
            ]),
            new BuiltInField('child_order', FieldType::Number, self::t('Anak ke-', 'Child number in the family', 'ترتيب الطفل في الأسرة'), $optional, $any, ['between' => [0, 20]]),
            new BuiltInField('siblings_count', FieldType::Number, self::t('Jumlah saudara kandung', 'Number of siblings', 'عدد الإخوة'), $optional, $any, ['between' => [0, 20]]),
            new BuiltInField('phone', FieldType::Phone, self::t('Nomor HP calon murid', 'Future student\'s mobile number', 'رقم جوال الطالب الجديد'), $optional, $any),
            new BuiltInField('achievements', FieldType::LongText, self::t('Prestasi', 'Achievements', 'الإنجازات'), $optional, $any, ['max' => 2000],
                help: self::t('Misalnya juara lomba atau hafalan Al-Qur\'an. Boleh dikosongkan.', 'For example a competition prize or Qur\'an memorisation. You may leave it empty.', 'مثل الفوز في مسابقة أو حفظ القرآن. يمكن تركه فارغًا.')),
            // Address
            new BuiltInField('address', FieldType::Text, self::t('Alamat (jalan, dusun, nomor rumah)', 'Address (street, hamlet, house number)', 'العنوان (الشارع، القرية، رقم المنزل)'), $required, $fixed, ['max' => 255]),
            new BuiltInField('rt', FieldType::Digits, self::t('RT', 'RT (neighbourhood)', 'الحي (RT)'), $optional, $any, ['max_digits' => 3]),
            new BuiltInField('rw', FieldType::Digits, self::t('RW', 'RW (community)', 'المجمع السكني (RW)'), $optional, $any, ['max_digits' => 3]),
            new BuiltInField('province', FieldType::Region, self::t('Provinsi', 'Province', 'المحافظة'), $optional, $any, ['level' => 'province', 'max' => 60]),
            new BuiltInField('regency', FieldType::Region, self::t('Kabupaten/Kota', 'Regency or city', 'المدينة أو المقاطعة'), $optional, $any, ['level' => 'regency', 'max' => 60]),
            new BuiltInField('district', FieldType::Region, self::t('Kecamatan', 'District (kecamatan)', 'الناحية (Kecamatan)'), $optional, $any, ['level' => 'district', 'max' => 60]),
            new BuiltInField('village', FieldType::Region, self::t('Desa/Kelurahan', 'Village', 'القرية'), $optional, $any, ['level' => 'village', 'max' => 60]),
            new BuiltInField('postal_code', FieldType::Digits, self::t('Kode pos', 'Postal code', 'الرمز البريدي'), $optional, $any, ['digits' => 5]),
            // Parents and guardian
            new BuiltInField('father_name', FieldType::Text, self::t('Nama ayah', 'Father\'s name', 'اسم الأب'), $optional, $any, ['max' => 100]),
            new BuiltInField('father_nik', FieldType::Digits, self::t('NIK ayah', 'Father\'s NIK', 'رقم هوية الأب'), $optional, $any, ['digits' => 16], personal: true),
            new BuiltInField('father_phone', FieldType::Phone, self::t('Nomor HP ayah', 'Father\'s mobile number', 'رقم جوال الأب'), $optional, $any),
            new BuiltInField('mother_name', FieldType::Text, self::t('Nama ibu', 'Mother\'s name', 'اسم الأم'), $optional, $any, ['max' => 100]),
            new BuiltInField('mother_nik', FieldType::Digits, self::t('NIK ibu', 'Mother\'s NIK', 'رقم هوية الأم'), $optional, $any, ['digits' => 16], personal: true),
            new BuiltInField('mother_phone', FieldType::Phone, self::t('Nomor HP ibu', 'Mother\'s mobile number', 'رقم جوال الأم'), $optional, $any),
            new BuiltInField('has_guardian', FieldType::YesNo, self::t('Apakah calon murid tinggal dengan wali?', 'Does the future student live with a guardian?', 'هل يعيش الطالب الجديد مع ولي أمر غير الوالدين؟'), $optional, $any),
            new BuiltInField('guardian_name', FieldType::Text, self::t('Nama wali', 'Guardian\'s name', 'اسم ولي الأمر'), $optional, $any, ['max' => 100]),
            new BuiltInField('guardian_relation', FieldType::Text, self::t('Hubungan wali dengan calon murid', 'Guardian\'s relationship to the future student', 'صلة ولي الأمر بالطالب الجديد'), $optional, $any, ['max' => 30],
                help: self::t('Misalnya kakek, nenek, paman, atau bibi.', 'For example grandfather, grandmother, uncle or aunt.', 'مثل الجد أو الجدة أو العم أو الخالة.')),
            new BuiltInField('guardian_nik', FieldType::Digits, self::t('NIK wali', 'Guardian\'s NIK', 'رقم هوية ولي الأمر'), $optional, $any, ['digits' => 16], personal: true),
            new BuiltInField('guardian_phone', FieldType::Phone, self::t('Nomor HP wali', 'Guardian\'s mobile number', 'رقم جوال ولي الأمر'), $optional, $any),
            // Contact
            new BuiltInField('contact_phone', FieldType::Phone, self::t('Nomor WhatsApp utama', 'Main WhatsApp number', 'رقم واتساب الرئيسي'), $required, $fixed,
                help: self::t('Nomor yang aktif di WhatsApp. Informasi pendaftaran dikirim ke nomor ini.', 'A number active on WhatsApp. Registration news is sent to it.', 'رقم مفعّل على واتساب. تُرسل إليه معلومات التسجيل.')),
            new BuiltInField('contact_phone_owner', FieldType::Choice, self::t('Nomor WhatsApp ini milik', 'This WhatsApp number belongs to', 'رقم واتساب هذا يخص'), $required, $any, choices: [
                'father' => self::t('Ayah', 'Father', 'الأب'),
                'mother' => self::t('Ibu', 'Mother', 'الأم'),
                'guardian' => self::t('Wali', 'Guardian', 'ولي الأمر'),
                'other' => self::t('Lainnya', 'Someone else', 'شخص آخر'),
            ]),
            new BuiltInField('alt_phone', FieldType::Phone, self::t('Nomor HP lain', 'Another mobile number', 'رقم جوال آخر'), $optional, $any),
            new BuiltInField('contact_email', FieldType::Email, self::t('Email orang tua atau wali', 'Parent or guardian email', 'البريد الإلكتروني لولي الأمر'), $optional, $any, ['email' => true, 'max' => 100]),
            // Origin school
            new BuiltInField('origin_school_name', FieldType::School, self::t('Sekolah asal', 'Previous school', 'المدرسة السابقة'), $required, $fixed, ['max' => 150]),
            new BuiltInField('graduation_year', FieldType::Year, self::t('Tahun lulus', 'Year of graduation', 'سنة التخرج'), $optional, $any,
                help: self::t('Tahun lulus atau perkiraan tahun lulus.', 'The year of graduation, or the expected year.', 'سنة التخرج أو السنة المتوقعة.')),
            // Choices
            new BuiltInField('class_type_id', FieldType::ClassChoice, self::t('Kelas yang dipilih', 'Chosen class', 'الصف المختار'), $required, $fixed),
        ];
    }

    /**
     * @return array{id: string, en: string, ar: string}
     */
    private static function t(string $id, string $en, string $ar): array
    {
        return ['id' => $id, 'en' => $en, 'ar' => $ar];
    }
}
