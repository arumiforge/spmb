<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\ClassType;
use App\Platform\Security\Turnstile\TurnstileRequirement;
use App\Platform\Settings\Contracts\PlatformSettings;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia;
use Tests\Support\SignInSession;

require_once __DIR__.'/Support.php';

/**
 * Props of the form page for the public form (R11): registration availability and the security check, the
 * documents with their type id and upload, and the refusal to start a draft while registration is closed.
 */
beforeEach(function (): void {
    SignInSession::boot($this);
});

/** School `a` with `$preset`, open (or closed with `$open` false); the first class id. */
function propsSchool(string $preset, bool $open = true): int
{
    formSchool('a', $preset);

    if ($preset === 'demo') {
        test()->travelTo(Date::parse($open ? '2027-01-10 03:00' : '2026-12-01 03:00', 'UTC'));
    } elseif ($open) {
        formOpenWave();
    }

    $class = (int) ClassType::query()->ordered()->value('id');
    School::forgetCurrent();

    return $class;
}

/**
 * The first document of the form that can be uploaded as a PDF.
 *
 * @param  array<string, mixed>  $form
 * @return array{0: int, 1: int, 2: int, 3: array<string, mixed>}
 */
function propsPdfDocument(array $form): array
{
    foreach ($form['steps'] as $s => $step) {
        foreach ($step['sections'] as $c => $section) {
            foreach ($section['documents'] ?? [] as $d => $document) {
                if ($document['upload'] && in_array('pdf', $document['extensions'], true)) {
                    return [$s, $c, $d, $document];
                }
            }
        }
    }

    throw new RuntimeException('No PDF document in the form.');
}

it('tells the page that registration is open and that no security check is needed', function (string $preset): void {
    propsSchool($preset);

    formSend('GET', 'http://a.test/daftar', json: false)->assertOk()->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Pendaftaran/Formulir')
        ->where('availability.open', true)
        ->where('availability.reason', null)
        ->where('availability.message', null)
        ->where('turnstile.required', false)
        ->where('turnstile.site_key', null));
})->with(['umum', 'demo']);

it('tells the page why registration is closed', function (string $preset): void {
    propsSchool($preset, open: false);

    formSend('GET', 'http://a.test/daftar', json: false)->assertOk()->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
        ->where('availability.open', false)
        ->where('availability.reason', static fn (?string $reason): bool => is_string($reason) && $reason !== '')
        ->where('availability.message', static fn (?string $message): bool => is_string($message) && $message !== '')
        ->has('availability.next_opening'));
})->with(['umum', 'demo']);

it('names the next opening in the visitor\'s language', function (): void {
    propsSchool('demo', open: false);
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);
    School::forgetCurrent();

    formSend('GET', 'http://a.test/daftar', json: false)->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
        ->where('availability.next_opening', static fn (?string $text): bool => str_starts_with((string) $text, 'Pendaftaran berikutnya dibuka')));
    formSend('GET', 'http://a.test/en/daftar', json: false)->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
        ->where('availability.next_opening', static fn (?string $text): bool => $text !== null && ! str_starts_with($text, 'Pendaftaran berikutnya')));
});

it('gives the site key when the school asks for the security check', function (): void {
    propsSchool('umum');
    $school = Mockery::mock(SchoolSettings::class);
    $school->allows('get')->with('registration.turnstile')->andReturn(true);
    $platform = Mockery::mock(PlatformSettings::class);
    $platform->allows('get')->andReturnUsing(static fn (string $key): ?string => [
        'platform.turnstile.site_key' => '0x4AAAAcontoh',
        'platform.turnstile.secret_key' => 'rahasia',
    ][$key] ?? null);
    app()->instance(TurnstileRequirement::class, new TurnstileRequirement($school, $platform));

    formSend('GET', 'http://a.test/daftar', json: false)->assertOk()->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
        ->where('turnstile.required', true)
        ->where('turnstile.site_key', '0x4AAAAcontoh'));
});

it('refuses to start a draft while registration is closed, in the visitor\'s language', function (string $preset): void {
    $class = propsSchool($preset, open: false);

    $response = formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $class, 'method' => 'mandiri'])
        ->assertUnprocessable()
        ->assertJsonPath('availability.open', false);

    expect($response->json('message'))->toBeString()->not->toBe('')
        ->and($response->json('errors.class_type_id.0'))->toBe($response->json('message'))
        ->and($response->json('availability.message'))->toBe($response->json('message'))
        ->and(school('a')->execute(static fn () => RegistrationDraft::query()->count()))->toBe(0);

    School::forgetCurrent();
    $english = formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $class, 'method' => 'mandiri', 'locale' => 'en'])
        ->assertUnprocessable();

    expect($english->json('message'))->not->toBe($response->json('message'));
})->with(['umum', 'demo']);

it('gives each document its type id and the file uploaded for it', function (string $preset): void {
    $class = propsSchool($preset);

    $started = formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $class, 'method' => 'mandiri'])->assertCreated();
    [$s, $c, $d, $document] = propsPdfDocument($started->json('form'));

    expect($document['id'])->toBeInt()
        ->and($document['file'])->toBeNull();

    School::forgetCurrent();
    $pdf = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n";
    $this->withCredentials()->post('http://a.test/daftar/berkas/'.$document['id'], [
        'file' => UploadedFile::fake()->createWithContent('kartu keluarga.pdf', $pdf),
    ], ['Accept' => 'application/json'])->assertCreated();

    $path = sprintf('form.steps.%d.sections.%d.documents.%d', $s, $c, $d);
    formSend('GET', 'http://a.test/daftar', json: false)->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
        ->where($path.'.id', $document['id'])
        ->where($path.'.file.name', 'kartu keluarga.pdf')
        ->where($path.'.file.mime', 'application/pdf')
        ->where($path.'.file.preview_url', static fn (string $url): bool => str_contains($url, '/lihat?')));
})->with(['umum', 'demo']);
