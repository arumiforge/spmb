<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Access\ApplicantAccessToken;
use App\Modules\Pendaftaran\Models\Registration;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\AuditLog;
use Inertia\Testing\AssertableInertia;
use Tests\Support\SignInSession;

require_once __DIR__.'/Support.php';

/**
 * The private link (`/tautan/{token}`, D-241, D-245) and a new link from the status page: the link signs in
 * privately (no-store, noindex, no referrer), an unknown or replaced link gets the generic message, and a new link
 * replaces the old one, audited as a guest without the token.
 */
beforeEach(function (): void {
    SignInSession::boot($this);
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);
});

it('signs in with the private link, privately, in the language of the link', function (string $prefix): void {
    $token = aksesToken(aksesRegistration());

    aksesGet($prefix.'/tautan/'.$token)
        ->assertRedirect('http://a.test'.$prefix.'/cek-status/data')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Referrer-Policy', 'no-referrer');

    aksesGet('/cek-status')->assertRedirect('http://a.test/cek-status/data');
})->with(['', '/en', '/ar']);

it('answers an unknown link with the generic message', function (string $token): void {
    aksesToken(aksesRegistration());

    aksesGet('/tautan/'.$token)
        ->assertRedirect('http://a.test/cek-status')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    aksesGet('/cek-status')->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pendaftaran/CekStatus/Masuk')
            ->where('errors.form', trans('PendaftaranStatus.errors.failed')));
})->with(['random' => str_repeat('x', 43), 'short' => 'abc', 'number' => 'PMB-2027-0001']);

it('limits the private link to 20 tries a minute', function (): void {
    $token = aksesToken(aksesRegistration());

    foreach (range(1, 20) as $try) {
        aksesGet('/tautan/salah-'.$try)->assertRedirect('http://a.test/cek-status');
    }

    aksesGet('/tautan/'.$token)->assertRedirect('http://a.test/cek-status');
    aksesGet('/cek-status')->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('errors.form', trans('PendaftaranStatus.errors.throttled')));
});

it('makes a new private link that replaces the old one, audited as a guest', function (): void {
    $registration = aksesRegistration();
    $old = aksesToken($registration);
    aksesGet('/tautan/'.$old)->assertRedirect('http://a.test/cek-status/data');

    $response = aksesPost('/cek-status/tautan-baru', ['locale' => 'en'])
        ->assertRedirect('http://a.test/en/cek-status/data')
        ->assertHeader('Cache-Control', 'no-store, private');

    $link = $response->getSession()?->get('applicant_new_link');
    expect($link)->toBeString()->toStartWith('http://a.test/en/tautan/');
    $new = substr((string) $link, strlen('http://a.test/en/tautan/'));

    school('a');
    $tokens = resolve(ApplicantAccessToken::class);
    expect($tokens->find($old))->toBeNull()
        ->and($tokens->find($new)?->id)->toBe($registration->id);

    $audit = AuditLog::query()
        ->where('auditable_type', $registration->getMorphClass())
        ->where('auditable_id', (string) $registration->id)
        ->where('event', 'updated')
        ->latest('id')
        ->first();
    expect($audit)->not->toBeNull()
        ->and($audit?->actor_type)->toBe(AuditActorType::Guest);
    $stored = json_encode($audit?->getAttributes(), JSON_THROW_ON_ERROR);
    expect($stored)->not->toContain($new)
        ->not->toContain(ApplicantAccessToken::hash($new))
        ->not->toContain(ApplicantAccessToken::hash($old));

    // The old link now fails; the new one works in a fresh browser.
    $this->flushSession();
    aksesPost('/cek-status/keluar')->assertRedirect('http://a.test/cek-status');
    aksesGet('/tautan/'.$old)->assertRedirect('http://a.test/cek-status');
    aksesGet('/tautan/'.$new)->assertRedirect('http://a.test/cek-status/data');
});

it('needs access for a new link and limits it to 5 a minute', function (): void {
    aksesRegistration();
    aksesPost('/cek-status/tautan-baru')->assertRedirect('http://a.test/cek-status');

    aksesMasuk()->assertRedirect('http://a.test/cek-status/data');

    foreach (range(1, 5) as $try) {
        aksesPost('/cek-status/tautan-baru')->assertRedirect('http://a.test/cek-status/data');
    }

    $before = school('a')->execute(fn (): ?string => Registration::query()->sole()->access_token_hash);
    $response = aksesPost('/cek-status/tautan-baru')->assertRedirect('http://a.test/cek-status/data');

    expect($response->getSession()?->get('applicant_new_link'))->toBeNull()
        ->and(school('a')->execute(fn (): ?string => Registration::query()->sole()->access_token_hash))->toBe($before);
});
