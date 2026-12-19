<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Kartu\Models\CardToken;
use App\Modules\Pendaftaran\Applicant\Session\ApplicantSession;
use App\Modules\Pendaftaran\Models\Registration;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Spatie\Multitenancy\Events\MadeTenantCurrentEvent;
use Tests\Feature\Pdf\Support\FakePdfDriver;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/**
 * The card routes (`/cek-status/kartu`, `/kartu/{token}` in three languages, `/pendaftar/{registration}/kartu`,
 * `/pendaftar/{registration}/kartu/baru`, `/pengaturan/kartu`): a card token, a registration id, an applicant session
 * and the settings only count on their own school's host.
 */

/** A registration of the school with an issued card token. @return array{Registration, string} */
function kartuIsolationCard(string $school): array
{
    school($school);
    $registration = Applicants::registration();

    return [$registration, resolve(CardTokenService::class)->tokenFor($registration)->token];
}

/** Puts an applicant session into the store of whichever school becomes current next. */
function kartuIsolationSession(Registration $registration, School $school): void
{
    $values = [
        ApplicantSession::REGISTRATION_KEY => (string) $registration->id,
        ApplicantSession::SCHOOL_KEY => (string) $school->getKey(),
        ApplicantSession::SEEN_KEY => now()->getTimestamp(),
    ];

    Event::listen(MadeTenantCurrentEvent::class, static function () use ($values): void {
        foreach ($values as $key => $value) {
            resolve('session.store')->put($key, $value);
        }
    });
}

beforeEach(function (): void {
    FakePdfDriver::bind();
});

it('does not know another school\'s card token', function (): void {
    [, $token] = kartuIsolationCard('a');
    school('b');
    School::forgetCurrent();

    $this->get('http://b.test/kartu/'.$token)->assertNotFound();
    $this->get('http://a.test/kartu/'.$token)->assertOk();
    expect(school('b')->execute(static fn (): int => CardToken::query()->count()))->toBe(0);
});

it('never gives a school\'s applicant session the card of another school', function (): void {
    [$registrationA] = kartuIsolationCard('a');
    $schoolA = School::current();
    assert($schoolA instanceof School);
    [$registrationB] = kartuIsolationCard('b');
    expect($registrationB->id)->toBe($registrationA->id);
    kartuIsolationSession($registrationA, $schoolA);
    School::forgetCurrent();

    // Without a session of its own school, the applicant goes to the access page (applicant access work of R12).
    if (! Route::has('cek-status')) {
        Route::get('cek-status', static fn (): string => '')->name('cek-status');
        Route::getRoutes()->refreshNameLookups();
    }

    $other = $this->get('http://b.test/cek-status/kartu');
    expect($other->headers->get('Content-Type'))->not->toBe('application/pdf')
        ->and($other->status())->toBe(302);

    $own = $this->get('http://a.test/cek-status/kartu')->assertOk();
    expect($own->headers->get('Content-Type'))->toBe('application/pdf');
});

it('does not print or renew another school\'s card by registration id', function (): void {
    [$first] = kartuIsolationCard('b');
    foreach (range(1, 3) as $ignored) {
        Applicants::registration([], [], $first->wave, $first->classType);
    }
    $high = Registration::query()->max('id');
    school('a');
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    School::forgetCurrent();

    $this->actingAs($panitia, 'web')->get('http://a.test/pendaftar/'.$high.'/kartu')->assertNotFound();
    $this->actingAs($panitia, 'web')->post('http://a.test/pendaftar/'.$high.'/kartu/baru')->assertNotFound();
    expect(school('b')->execute(static fn (): int => CardToken::query()->count()))->toBe(1);
});

it('keeps the card settings to the school that saved them', function (): void {
    school('b');
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/kartu', [
        'available_when' => 'after_check',
        'note' => 'Catatan sekolah A',
        'corrections_enabled' => true,
        'uploads_enabled' => true,
    ])->assertRedirect();

    expect(school('a')->execute(static fn (): mixed => resolve(SchoolSettings::class)->get('card.note')))->toBe('Catatan sekolah A')
        ->and(school('b')->execute(static fn (): mixed => resolve(SchoolSettings::class)->get('card.note')))->not->toBe('Catatan sekolah A');
});
