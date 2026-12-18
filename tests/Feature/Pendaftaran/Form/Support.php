<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pengaturan\Forms\StandardForm;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\FormDefinition;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use Illuminate\Testing\TestResponse;

/*
 * Shared helpers of the Pendaftaran form and drafts tests (required by each test file; not a test itself).
 */

if (! function_exists('formSchool')) {
    /**
     * Test school `$key` with preset `$preset` (umum or demo) applied, current.
     */
    function formSchool(string $key, string $preset): School
    {
        $school = school($key);
        resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($preset), $school, overwrite: true);
        $school->makeCurrent();

        return $school;
    }
}

if (! function_exists('formOpenWave')) {
    /**
     * A wave open now in the current academic year (created when the school has none, like the umum preset).
     */
    function formOpenWave(): RegistrationWave
    {
        $year = AcademicYear::current() ?? AcademicYear::factory()->current()->create();

        return RegistrationWave::factory()->for($year, 'academicYear')->number(9)->create();
    }
}

if (! function_exists('formCustomDefinition')) {
    /**
     * The standard form with NIK for staff only, the family card number hidden, the guardian section always shown
     * and two custom fields (a required text and an optional choice) on the school step.
     *
     * @return array<string, mixed>
     */
    function formCustomDefinition(): array
    {
        $definition = StandardForm::definition();
        $definition['steps'][0]['sections'][0]['fields'][5]['mode'] = 'staff';
        $definition['steps'][0]['sections'][0]['fields'][6]['mode'] = 'hidden';
        $definition['steps'][2]['sections'][0]['fields'][] = [
            'key' => 'quran_juz', 'custom' => true, 'type' => 'text', 'mode' => 'required',
            'label' => ['id' => 'Hafalan juz', 'en' => 'Memorised juz'],
        ];
        $definition['steps'][2]['sections'][0]['fields'][] = [
            'key' => 'school_status', 'custom' => true, 'type' => 'choice', 'mode' => 'optional', 'label' => ['id' => 'Status sekolah asal'],
            'choices' => [['value' => 'negeri', 'label' => ['id' => 'Negeri']], ['value' => 'swasta', 'label' => ['id' => 'Swasta']]],
        ];

        return $definition;
    }
}

if (! function_exists('formPublish')) {
    /**
     * Publishes `$definition` as the current school's form (replacing the published one).
     *
     * @param  array<string, mixed>  $definition
     */
    function formPublish(array $definition): FormDefinition
    {
        $published = FormDefinition::published();

        if ($published instanceof FormDefinition) {
            $published->update(['definition' => $definition]);

            return $published;
        }

        return FormDefinition::query()->create(['version' => 1, 'status' => 'published', 'definition' => $definition, 'published_at' => now()]);
    }
}

if (! function_exists('formSend')) {
    /**
     * A request as the form page sends it (JSON with the session cookie; a page visit for GET without `$json`), each
     * one like a new request in an Octane worker. Only the session cookie carries over (Valkey sessions,
     * Tests\Support\SignInSession::boot()).
     *
     * @param  array<string, mixed>  $data
     */
    function formSend(string $method, string $url, array $data = [], bool $json = true): TestResponse
    {
        School::forgetCurrent();
        $test = test();
        $response = $json ? $test->withCredentials()->json($method, $url, $data) : $test->get($url);
        $cookie = $response->getCookie((string) config('session.cookie'));

        if ($cookie !== null) {
            $test->withCookie((string) config('session.cookie'), (string) $cookie->getValue());
        }

        return $response;
    }
}

if (! function_exists('formStudentAnswers')) {
    /**
     * Valid answers of the standard form's first step.
     *
     * @return array<string, mixed>
     */
    function formStudentAnswers(): array
    {
        return [
            'full_name' => '  Ahmad   Fauzi ',
            'gender' => 'L',
            'birth_place' => 'Kota Contoh',
            'birth_date' => '2014-05-02',
            'nisn' => '0123 456 789',
            'address' => 'Jalan Contoh No. 2',
        ];
    }
}
