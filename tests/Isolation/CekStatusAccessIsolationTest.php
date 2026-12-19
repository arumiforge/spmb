<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pendaftaran\Access\ApplicantAccessToken;
use App\Modules\Pendaftaran\Models\Registration;
use Inertia\Testing\AssertableInertia;
use Tests\Support\SignInSession;

require_once __DIR__.'/../Feature/Pendaftaran/Applicant/Support.php';

/**
 * Cek Status and the private link (GET /cek-status, /en/…, /ar/…, POST /cek-status/masuk, GET /tautan/{token} in
 * three languages, POST /cek-status/keluar, POST /cek-status/tautan-baru; D-245): a number, date of birth or link
 * of one school never opens anything on another, and the access given by one school is not honoured by another
 * (Octane: alternating hosts, the per-school session store and rate limits).
 */
beforeEach(function (): void {
    SignInSession::boot($this);
    foreach (['a', 'b'] as $key) {
        schoolSetting($key, 'school.languages', ['id', 'en', 'ar']);
    }
});

it('shows each school its own Cek Status form in three languages', function (string $prefix): void {
    foreach (['a', 'b', 'a'] as $key) {
        aksesGet($prefix.'/cek-status', $key.'.test')->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('Pendaftaran/CekStatus/Masuk')
                ->where('links.submit', 'http://'.$key.'.test/cek-status/masuk'));
        expect(School::current())->toBeNull();
    }
})->with(['', '/en', '/ar']);

it('never signs in with another school\'s number and date of birth', function (): void {
    aksesRegistration('a', 'PMB-2027-0001');
    aksesRegistration('b', 'PMB-2027-0002');

    aksesMasuk(['number' => 'PMB-2027-0001'], 'b.test')->assertRedirect('http://b.test/cek-status');
    aksesGet('/cek-status', 'b.test')->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('errors.form', trans('PendaftaranStatus.errors.failed')));
    aksesPost('/cek-status/tautan-baru', [], 'b.test')->assertRedirect('http://b.test/cek-status');

    aksesMasuk(['number' => 'PMB-2027-0002'], 'b.test')->assertRedirect('http://b.test/cek-status/data');
    aksesGet('/cek-status', 'a.test')->assertOk();
});

it('never opens another school\'s private link, even with the same registration id', function (string $prefix): void {
    $a = aksesRegistration('a');
    $b = aksesRegistration('b');
    expect($a->id)->toBe($b->id);
    $tokenA = aksesToken($a, 'a');

    aksesGet($prefix.'/tautan/'.$tokenA, 'b.test')->assertRedirect('http://b.test'.$prefix.'/cek-status');
    aksesGet('/cek-status', 'b.test')->assertOk();

    aksesGet($prefix.'/tautan/'.$tokenA, 'a.test')->assertRedirect('http://a.test'.$prefix.'/cek-status/data');
    expect(School::current())->toBeNull();
})->with(['', '/en', '/ar']);

it('keeps the access, a new link and signing out inside the school that gave the access', function (): void {
    $a = aksesRegistration('a');
    $b = aksesRegistration('b');
    $hashB = school('b')->execute(static fn (): ?string => Registration::query()->sole()->access_token_hash);
    School::forgetCurrent();

    aksesMasuk([], 'a.test')->assertRedirect('http://a.test/cek-status/data');

    // School B neither honours the access nor changes its own registration with the same id.
    aksesGet('/cek-status', 'b.test')->assertOk();
    aksesPost('/cek-status/tautan-baru', [], 'b.test')->assertRedirect('http://b.test/cek-status');
    expect(school('b')->execute(static fn (): ?string => Registration::query()->sole()->access_token_hash))->toBe($hashB);
    School::forgetCurrent();

    $response = aksesPost('/cek-status/tautan-baru', [], 'a.test')->assertRedirect('http://a.test/cek-status/data');
    $link = (string) $response->getSession()?->get('applicant_new_link');
    expect($link)->toStartWith('http://a.test/tautan/');
    $token = substr($link, strlen('http://a.test/tautan/'));
    expect(school('b')->execute(static fn (): ?Registration => resolve(ApplicantAccessToken::class)->find($token)))->toBeNull()
        ->and(school('a')->execute(static fn (): ?int => resolve(ApplicantAccessToken::class)->find($token)?->id))->toBe($a->id);
    School::forgetCurrent();

    // Signing out on B leaves A's access alone. A browser keeps one cookie per host; the test client keeps one
    // for all, so A's cookie is put back after B's answer.
    $cookie = (string) config('session.cookie');
    $cookieA = $this->defaultCookies[$cookie];
    aksesPost('/cek-status/keluar', [], 'b.test')->assertRedirect('http://b.test/cek-status');
    $this->withCookie($cookie, $cookieA);
    aksesGet('/cek-status', 'a.test')->assertRedirect('http://a.test/cek-status/data');
    aksesPost('/cek-status/keluar', [], 'a.test')->assertRedirect('http://a.test/cek-status');
    aksesGet('/cek-status', 'a.test')->assertOk();
    expect($b->id)->toBe($a->id);
});
