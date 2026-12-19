<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Platform\Settings\Contracts\PlatformSettings;
use Inertia\Testing\AssertableInertia;
use Tests\Support\SignInSession;

require_once __DIR__.'/Support.php';

/**
 * Cek Status (`/cek-status`, D-245): the form in three languages, sign-in with the registration number and date of
 * birth, one generic message for every failed try, the robot check and the limit of 10 tries a minute.
 */
beforeEach(function (): void {
    SignInSession::boot($this);
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);
});

it('shows the form in three languages, privately and without access', function (string $prefix, string $locale): void {
    school('a');

    aksesGet($prefix.'/cek-status')->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pendaftaran/CekStatus/Masuk')
            ->where('locale', $locale)
            ->where('expired', false)
            ->where('signedOut', false)
            ->where('turnstile.required', false)
            ->where('links.submit', 'http://a.test/cek-status/masuk')
            ->where('title', trans('PendaftaranStatus.title', [], $locale)));
})->with([['', 'id'], ['/en', 'en'], ['/ar', 'ar']]);

it('signs in with the number and date of birth, forgiving case and spaces', function (string $typed): void {
    aksesRegistration();

    aksesMasuk(['number' => $typed])
        ->assertRedirect('http://a.test/cek-status/data')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    // The form now leads straight to the status page.
    aksesGet('/cek-status')->assertRedirect('http://a.test/cek-status/data');
})->with(['exact' => 'PMB-2027-0001', 'lower case' => 'pmb-2027-0001', 'spaces' => '  PMB - 2027 - 0001 ']);

it('keeps the language of the page the applicant came from', function (): void {
    aksesRegistration();

    aksesMasuk(['locale' => 'en'])->assertRedirect('http://a.test/en/cek-status/data');
});

it('lets a cancelled registration sign in', function (): void {
    aksesRegistration(registration: ['status' => RegistrationStatus::Cancelled]);

    aksesMasuk()->assertRedirect('http://a.test/cek-status/data');
});

it('answers every failed try with the same message and keeps only the number', function (array $data): void {
    aksesRegistration();
    aksesRegistration(number: 'PMB-2027-0002');

    $response = aksesMasuk($data)->assertRedirect('http://a.test/cek-status');

    expect($response->headers->get('Location'))->not->toContain('2014')->not->toContain('PMB');

    aksesGet('/cek-status')->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pendaftaran/CekStatus/Masuk')
            ->where('errors.form', trans('PendaftaranStatus.errors.failed'))
            ->where('old.number', is_string($data['number'] ?? null) ? $data['number'] : (isset($data['number']) ? '' : 'PMB-2027-0001')));

    // No access was given.
    aksesGet('/cek-status')->assertOk();
})->with([
    'wrong number' => [['number' => 'PMB-2027-0099']],
    'wrong date' => [['birth_date' => '2014-05-18']],
    'both wrong' => [['number' => 'PMB-2027-0099', 'birth_date' => '2010-01-01']],
    'other applicant\'s date' => [['number' => 'PMB-2027-0002', 'birth_date' => '2013-01-01']],
    'no date' => [['birth_date' => '']],
    'not a date' => [['birth_date' => '2014-02-30']],
    'no number' => [['number' => '']],
    'a list' => [['number' => ['PMB-2027-0001']]],
]);

it('refuses the eleventh try in a minute, even a right one', function (): void {
    aksesRegistration();

    foreach (range(1, 10) as $try) {
        aksesMasuk(['birth_date' => '2000-01-0'.($try % 9 + 1)])->assertRedirect('http://a.test/cek-status');
    }

    aksesMasuk()->assertRedirect('http://a.test/cek-status');
    aksesGet('/cek-status')->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('errors.form', trans('PendaftaranStatus.errors.throttled'))
            ->where('old.number', 'PMB-2027-0001'));

    // Another address is not held back.
    $this->withServerVariables(['REMOTE_ADDR' => '10.200.200.'.random_int(1, 254)]);
    aksesMasuk()->assertRedirect('http://a.test/cek-status/data');
});

it('asks for the robot check when the school turns it on', function (): void {
    aksesRegistration();
    resolve(PlatformSettings::class)->set('platform.turnstile.site_key', 'situs');
    resolve(PlatformSettings::class)->set('platform.turnstile.secret_key', 'rahasia');
    schoolSetting('a', 'registration.turnstile', true);

    aksesGet('/cek-status')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('turnstile.required', true)
        ->where('turnstile.site_key', 'situs'));

    aksesMasuk()->assertRedirect('http://a.test/cek-status');
    aksesGet('/cek-status')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('errors.form', trans('PendaftaranStatus.errors.turnstile')));
    aksesMasuk(['turnstile' => 'fail'])->assertRedirect('http://a.test/cek-status');

    aksesMasuk(['turnstile' => 'ok'])->assertRedirect('http://a.test/cek-status/data');
});

it('signs out and says so', function (): void {
    aksesRegistration();
    aksesMasuk()->assertRedirect('http://a.test/cek-status/data');

    aksesPost('/cek-status/keluar', ['locale' => 'en'])->assertRedirect('http://a.test/en/cek-status');

    aksesGet('/en/cek-status')->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('signedOut', true)
            ->where('expired', false));
    aksesPost('/cek-status/tautan-baru')->assertRedirect('http://a.test/cek-status');
});

it('ends the access after the school\'s minutes without a request', function (): void {
    schoolSetting('a', 'registration.applicant_session_minutes', 10);
    aksesRegistration();
    aksesMasuk()->assertRedirect('http://a.test/cek-status/data');

    $this->travel(9)->minutes();
    aksesGet('/cek-status')->assertRedirect('http://a.test/cek-status/data');

    $this->travel(11)->minutes();
    aksesGet('/cek-status')->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('expired', true));

    // The calm note shows once; the access stays ended.
    aksesGet('/cek-status')->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('expired', false));
    aksesPost('/cek-status/tautan-baru')->assertRedirect('http://a.test/cek-status');
});

it('keeps the access to the school that gave it', function (): void {
    aksesRegistration();
    aksesRegistration('b');
    school('a');
    aksesMasuk()->assertRedirect('http://a.test/cek-status/data');

    aksesGet('/cek-status', 'b.test')->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Pendaftaran/CekStatus/Masuk'));
    aksesPost('/cek-status/tautan-baru', [], 'b.test')->assertRedirect('http://b.test/cek-status');

    // School A still knows this browser.
    aksesGet('/cek-status')->assertRedirect('http://a.test/cek-status/data');
});

it('gives the browser access right after sending the form', function (): void {
    require_once __DIR__.'/../Submit/Support.php';

    $class = kirimSchool();
    kirimDraft($class);
    kirim()->assertCreated();

    aksesGet('/cek-status')->assertRedirect('http://a.test/cek-status/data');
});
