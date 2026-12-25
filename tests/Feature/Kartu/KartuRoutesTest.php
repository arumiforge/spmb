<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Kartu\Cards\CardDocument;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Kartu\Models\CardToken;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusCard;
use App\Modules\Pendaftaran\Applicant\Session\ApplicantSession;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Scores\ScoreApproval;
use App\Pdf\PdfHtml;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Multitenancy\Events\MadeTenantCurrentEvent;
use Tests\Feature\Pdf\Support\FakePdfDriver;
use Tests\Support\Applicants;
use Tests\Support\Results;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

/*
 * The card routes on a school host: the applicant's download (`/cek-status/kartu`), the public check page
 * (`/kartu/{token}`), staff printing and renewing, the settings page, and the module gate.
 */

/**
 * Makes the next requests carry an applicant session of the registration. `withSession()` does not reach a school
 * host (the session store is rebuilt once the school is current), so the values are put in right after that.
 */
function kartuApplicant(Registration $registration, ?School $school = null): void
{
    $values = [
        ApplicantSession::REGISTRATION_KEY => (string) $registration->id,
        ApplicantSession::SCHOOL_KEY => (string) ($school ?? School::current())?->getKey(),
        ApplicantSession::SEEN_KEY => now()->getTimestamp(),
    ];

    Event::listen(MadeTenantCurrentEvent::class, static function () use ($values): void {
        foreach ($values as $key => $value) {
            resolve('session.store')->put($key, $value);
        }
    });
}

beforeEach(function (): void {
    school('a');
    FakePdfDriver::bind();
});

it('lets the applicant download the card and logs the first issue as the applicant', function (): void {
    $registration = Applicants::registration();
    kartuApplicant($registration);
    School::forgetCurrent();

    $response = $this->get('http://a.test/cek-status/kartu')->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and((string) $response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Content-Disposition'))->toContain('kartu-pendaftaran-');

    school('a');
    $log = AuditLog::query()->where('event', 'card_issued')->sole();
    expect($log->user_id)->toBeNull()
        ->and(CardToken::query()->count())->toBe(1);
});

it('sends the applicant back with a warning while the card is not available', function (): void {
    schoolSetting('a', 'card.available_when', 'after_check');
    $registration = Applicants::registration();
    kartuApplicant($registration);
    School::forgetCurrent();

    $response = $this->get('http://a.test/cek-status/kartu')->assertRedirect();

    expect($response->headers->get('Location'))->toContain('/cek-status')
        ->and(school('a')->execute(static fn (): int => CardToken::query()->count()))->toBe(0);
});

it('asks for the access link when there is no applicant session', function (): void {
    School::forgetCurrent();

    $this->get('http://a.test/cek-status/kartu')->assertRedirect();
});

it('shows the check page in a school with more than one language', function (): void {
    $token = resolve(CardTokenService::class)->tokenFor(Applicants::registration())->token;
    schoolSetting('a', 'school.languages', ['id', 'en']);
    School::forgetCurrent();

    $this->get('http://a.test/kartu/'.$token)->assertOk();
    $this->get('http://a.test/en/kartu/'.$token)->assertOk();
});

it('shows the check page for a valid, a cancelled and an unknown card', function (): void {
    $registration = Applicants::registration(['full_name' => 'Nama Uji Periksa']);
    $token = resolve(CardTokenService::class)->tokenFor($registration)->token;
    School::forgetCurrent();

    $valid = $this->get('http://a.test/kartu/'.$token)->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->component('Kartu/Periksa')
            ->where('state', 'valid')
            ->where('card.name', 'Nama Uji Periksa')
            // The shared school of the layout: a page prop of that name would hide it.
            ->has('school.name')
            ->where('staffUrl', null));
    expect((string) $valid->headers->get('Cache-Control'))->toContain('no-store')
        ->and($valid->headers->get('X-Robots-Tag'))->toContain('noindex');

    $this->get('http://a.test/kartu/'.str_repeat('x', 43))->assertNotFound()
        ->assertInertia(fn (Assert $page): Assert => $page->where('state', 'invalid')->where('card', null));

    school('a');
    $registration->update(['status' => RegistrationStatus::Cancelled]);
    School::forgetCurrent();

    $this->get('http://a.test/kartu/'.$token)->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->where('state', 'cancelled'));
});

it('never shows a result, its class, its note or a score on the card, its PDF or the check page', function (): void {
    $by = StaffAccounts::make(SchoolRole::AdminSekolah)->id;
    [$session, [$registration]] = Scores::session(1, $by);
    $part = Scores::component($session, 'Bagian Tes Rahasia');
    Scores::enter($session, $registration, [$part->id => '73,25'], $by);
    $ids = array_values(TestResult::query()->pluck('id')->all());
    resolve(ScoreApproval::class)->approve($ids, $by);
    resolve(ScoreApproval::class)->publish($ids, $by);

    resolve(ModuleManager::class)->enable('pengumuman');
    Results::outcomes();
    Results::showScores();
    $placedIn = ClassType::factory()->create(['name' => 'Kelas Hasil Rahasia']);
    Results::published($registration)->update(['note' => 'Catatan Hasil Rahasia', 'class_type_id' => $placedIn->id]);
    Results::outcome('diterima')->update(['label' => ['id' => 'Label Hasil Rahasia']]);

    $card = resolve(CardTokenService::class)->tokenFor($registration);
    $document = resolve(CardDocument::class)->build($registration, $card);
    $texts = [
        (string) json_encode($document->data, JSON_UNESCAPED_UNICODE),
        resolve(PdfHtml::class)->render($document),
    ];
    kartuApplicant($registration);
    School::forgetCurrent();
    $texts[] = (string) $this->withoutVite()->get('http://a.test/kartu/'.$card->token)->assertOk()->getContent();
    $status = (string) $this->get('http://a.test/cek-status/data')->assertOk()->getContent();

    // The result and the score really are announced: Cek Status shows them.
    expect($status)->toContain('Label Hasil Rahasia')->toContain('Kelas Hasil Rahasia')->toContain('Catatan Hasil Rahasia')->toContain('73,25');

    foreach ($texts as $text) {
        expect($text)->not->toContain('Hasil Rahasia')->not->toContain('Tes Rahasia')->not->toContain('73,25')->not->toContain('diterima');
    }
});

it('treats a renewed card as unknown', function (): void {
    $registration = Applicants::registration();
    $service = resolve(CardTokenService::class);
    $old = $service->tokenFor($registration)->token;
    $new = $service->renew($registration)->token;
    School::forgetCurrent();

    $this->get('http://a.test/kartu/'.$old)->assertNotFound();
    $this->get('http://a.test/kartu/'.$new)->assertOk();
});

it('throttles the check page', function (): void {
    School::forgetCurrent();

    foreach (range(1, 30) as $ignored) {
        $this->get('http://a.test/kartu/'.str_repeat('y', 43));
    }

    $this->get('http://a.test/kartu/'.str_repeat('y', 43))->assertTooManyRequests();
});

it('lets the committee print and renew a card, but not other roles', function (): void {
    $registration = Applicants::registration();
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $bendahara = StaffAccounts::make(SchoolRole::Bendahara);
    $old = resolve(CardTokenService::class)->tokenFor($registration)->token;
    School::forgetCurrent();

    $url = 'http://a.test/pendaftar/'.$registration->id.'/kartu';
    $this->actingAs($bendahara, 'web')->get($url)->assertForbidden();
    $this->actingAs($panitia, 'web')->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($panitia, 'web')->post($url.'/baru')->assertRedirect();

    school('a');
    expect(AuditLog::query()->where('event', 'card_printed')->count())->toBe(1)
        ->and(AuditLog::query()->where('event', 'card_revoked')->count())->toBe(1)
        ->and(CardToken::query()->where('token', $old)->sole()->isActive())->toBeFalse()
        ->and(CardToken::query()->active()->count())->toBe(1);
});

it('does not print the card of a cancelled registration', function (): void {
    $registration = Applicants::registration([], ['status' => RegistrationStatus::Cancelled]);
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    School::forgetCurrent();

    $this->actingAs($panitia, 'web')->get('http://a.test/pendaftar/'.$registration->id.'/kartu')->assertRedirect();
});

it('saves the card and status page settings', function (): void {
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $bendahara = StaffAccounts::make(SchoolRole::Bendahara);
    School::forgetCurrent();

    $this->actingAs($bendahara, 'web')->get('http://a.test/pengaturan/kartu')->assertForbidden();
    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/kartu')->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->component('Kartu/Pengaturan'));

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/kartu', [
        'available_when' => 'after_check',
        'note' => 'Bawa kartu saat tes.',
        'corrections_enabled' => false,
        'uploads_enabled' => true,
    ])->assertRedirect('http://a.test/pengaturan/kartu');

    school('a');
    $settings = resolve(SchoolSettings::class);
    expect($settings->get('card.available_when'))->toBe('after_check')
        ->and($settings->get('card.note'))->toBe('Bawa kartu saat tes.')
        ->and($settings->get('status_page.corrections_enabled'))->toBeFalse();
});

it('hides every card route and the status card when the module is off', function (): void {
    $registration = Applicants::registration();
    $token = resolve(CardTokenService::class)->tokenFor($registration)->token;
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    expect(resolve(StatusCard::class)->forApplicant($registration))->not->toBeNull();
    resolve(ModuleManager::class)->disable('kartu');
    expect(resolve(StatusCard::class)->forApplicant($registration))->toBeNull();
    kartuApplicant($registration);
    School::forgetCurrent();

    $this->get('http://a.test/cek-status/kartu')->assertNotFound();
    $this->get('http://a.test/kartu/'.$token)->assertNotFound();
    $this->actingAs($panitia, 'web')->get('http://a.test/pendaftar/'.$registration->id.'/kartu')->assertNotFound();
    $this->actingAs($panitia, 'web')->post('http://a.test/pendaftar/'.$registration->id.'/kartu/baru')->assertNotFound();
});
