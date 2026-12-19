<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pendaftaran\Access\ApplicantAccessToken;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Testing\TestResponse;
use Tests\Support\Applicants;

/*
 * Helpers of the applicant access tests (Cek Status, the private link, D-245).
 */

if (! function_exists('aksesRegistration')) {
    /**
     * A registration of test school `$key` (date of birth 2014-05-17), with the given number.
     *
     * @param  array<string, mixed>  $registration
     */
    function aksesRegistration(string $key = 'a', string $number = 'PMB-2027-0001', array $registration = []): Registration
    {
        return school($key)->execute(static fn (): Registration => Applicants::registration(
            student: ['birth_date' => '2014-05-17'],
            registration: ['registration_number' => $number, ...$registration],
            wave: RegistrationWave::query()->first(),
        ));
    }
}

if (! function_exists('aksesToken')) {
    /** A fresh private link token for `$registration` of test school `$key`. */
    function aksesToken(Registration $registration, string $key = 'a'): string
    {
        return school($key)->execute(static fn (): string => resolve(ApplicantAccessToken::class)->issue($registration));
    }
}

if (! function_exists('aksesSend')) {
    /**
     * A browser request with the session cookie (Tests\Support\SignInSession::send, from inside a Pest helper).
     *
     * @param  array<string, mixed>  $data
     */
    function aksesSend(string $method, string $path, array $data = [], string $host = 'a.test'): TestResponse
    {
        resolve('auth')->forgetGuards();
        School::forgetCurrent();
        $test = test();
        $url = 'http://'.$host.$path;
        $test->from($url);
        $response = $method === 'GET' ? $test->get($url) : $test->post($url, $data);
        $cookie = $response->getCookie((string) config('session.cookie'));

        if ($cookie !== null) {
            $test->withCookie((string) config('session.cookie'), (string) $cookie->getValue());
        }

        return $response;
    }
}

if (! function_exists('aksesMasuk')) {
    /**
     * `POST cek-status/masuk` as the Cek Status form sends it.
     *
     * @param  array<string, mixed>  $data
     */
    function aksesMasuk(array $data = [], string $host = 'a.test'): TestResponse
    {
        return aksesSend('POST', '/cek-status/masuk', [
            'number' => 'PMB-2027-0001',
            'birth_date' => '2014-05-17',
            'locale' => 'id',
            ...$data,
        ], $host);
    }
}

if (! function_exists('aksesGet')) {
    function aksesGet(string $path, string $host = 'a.test'): TestResponse
    {
        return aksesSend('GET', $path, [], $host);
    }
}

if (! function_exists('aksesPost')) {
    /**
     * @param  array<string, mixed>  $data
     */
    function aksesPost(string $path, array $data = [], string $host = 'a.test'): TestResponse
    {
        return aksesSend('POST', $path, $data, $host);
    }
}
