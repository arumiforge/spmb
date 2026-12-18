<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Berkas\BerkasFixtures;

require_once __DIR__.'/../Form/Support.php';

/*
 * Shared helpers of the submit tests (required by each test file; not a test itself).
 */

if (! function_exists('kirimSchool')) {
    /**
     * School `$key` with `$preset` and an open wave (the demo preset's own, the umum preset gets one); returns the
     * first class id. No school is current afterwards.
     */
    function kirimSchool(string $preset = 'demo', string $key = 'a'): int
    {
        formSchool($key, $preset);

        if ($preset === 'demo') {
            test()->travelTo(Date::parse('2027-01-10 03:00', 'UTC'));
        } else {
            formOpenWave();
        }

        $class = (int) ClassType::query()->ordered()->value('id');
        School::forgetCurrent();

        return $class;
    }
}

if (! function_exists('kirimAnswers')) {
    /**
     * Complete answers of the standard form, per step.
     *
     * @return array<string, array<string, mixed>>
     */
    function kirimAnswers(int $class, string $nik = '3301010101140001'): array
    {
        return [
            'student' => [
                'full_name' => 'Ahmad Fauzi',
                'gender' => 'L',
                'birth_place' => 'Kota Contoh',
                'birth_date' => '2014-05-02',
                'nisn' => '0123456789',
                'nik' => $nik,
                'kk_number' => '3301010101010001',
                'religion' => 'Islam',
                'child_order' => 1,
                'siblings_count' => 2,
                'address' => 'Jalan Contoh No. 2',
                'rt' => '001',
                'rw' => '002',
            ],
            'parents' => [
                'father_name' => 'Fauzan',
                'father_nik' => '3301010101800001',
                'mother_name' => 'Aminah',
                'mother_nik' => '3301010101850002',
                'has_guardian' => false,
                'contact_phone' => '081234567890',
                'contact_phone_owner' => 'mother',
            ],
            'school' => [
                'origin_school_name' => 'SD Contoh 1',
                'graduation_year' => 2027,
            ],
            'choices' => ['class_type_id' => $class],
            'check' => [ApplicantForm::STATEMENTS => []],
        ];
    }
}

if (! function_exists('kirimDraft')) {
    /**
     * Starts a draft through the API (session cookie kept), stores complete answers and the required uploads.
     *
     * @param  array<string, array<string, mixed>>|null  $answers
     */
    function kirimDraft(int $class, ?array $answers = null, string $host = 'a.test', bool $uploads = true): RegistrationDraft
    {
        formSend('POST', 'http://'.$host.'/daftar/draf', ['class_type_id' => $class, 'method' => 'mandiri'])->assertCreated();
        $key = explode('.', $host)[0];

        return school($key)->execute(static function () use ($class, $answers, $uploads): RegistrationDraft {
            $draft = RegistrationDraft::query()->latest('id')->firstOrFail();
            $draft->data = $answers ?? kirimAnswers($class);
            $draft->save();

            if ($uploads) {
                foreach (ApplicantForm::forDraft($draft)->documentTypes($draft->method) as $type) {
                    if ($type->kind === DocumentKind::Upload && $type->in_form && $type->is_required) {
                        kirimUpload($draft, $type);
                    }
                }
            }

            return $draft->refresh();
        });
    }
}

if (! function_exists('kirimUpload')) {
    function kirimUpload(RegistrationDraft $draft, DocumentType $type): void
    {
        resolve(UploadService::class)->storeDraftUpload($draft, $type, BerkasFixtures::file('berkas.png', BerkasFixtures::png(400, 400)));
    }
}

if (! function_exists('kirim')) {
    /**
     * `POST daftar/kirim` as the form page sends it.
     *
     * @param  array<string, mixed>  $data
     */
    function kirim(array $data = [], string $host = 'a.test'): TestResponse
    {
        return formSend('POST', 'http://'.$host.'/daftar/kirim', ['statements' => ['data_benar'], ...$data]);
    }
}
