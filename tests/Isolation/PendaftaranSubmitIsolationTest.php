<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pendaftaran\Models\Student;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\SignInSession;

require_once __DIR__.'/../Feature/Pendaftaran/Submit/Support.php';

/**
 * Sending the form (POST /daftar/kirim) and the finish page (GET /daftar/selesai, /en/…, /ar/…): a draft is sent
 * only on its own school, numbers and counters are per school, and the one-time finish data lives in the school's
 * own session (Octane: alternating hosts).
 */
beforeEach(function (): void {
    SignInSession::boot($this);
});

it('never sends a school\'s draft from another school with the first school\'s cookie', function (): void {
    $classA = kirimSchool('umum', 'a');
    kirimSchool('umum', 'b');
    kirimDraft($classA);

    kirim(host: 'b.test')->assertConflict()->assertJsonPath('message', trans('PendaftaranKirim.errors.none'));
    expect(School::current())->toBeNull();

    expect(school('b')->execute(static fn (): int => Registration::query()->count() + Student::query()->count() + RegistrationDraft::query()->count()))->toBe(0)
        ->and(school('a')->execute(static fn (): int => RegistrationDraft::query()->count()))->toBe(1);
    School::forgetCurrent();

    kirim()->assertCreated()->assertJsonPath('redirect', 'http://a.test/daftar/selesai');
    expect(school('a')->execute(static fn (): int => Registration::query()->count()))->toBe(1)
        ->and(school('b')->execute(static fn (): int => Registration::query()->count()))->toBe(0);
});

it('numbers each school on its own counter', function (): void {
    $classes = ['a' => kirimSchool('umum', 'a'), 'b' => kirimSchool('umum', 'b')];

    foreach (['a', 'b', 'a'] as $index => $key) {
        kirimDraft($classes[$key], kirimAnswers($classes[$key], '33010101011400'.$index.'1'), $key.'.test');
        kirim(host: $key.'.test')->assertCreated();
        expect(School::current())->toBeNull();
    }

    $numbers = static fn (string $key): array => school($key)->execute(static fn (): array => Registration::query()
        ->orderBy('id')->pluck('registration_number')->map(static fn (string $number): string => substr($number, -4))->all());
    $counters = static fn (string $key): int => (int) school($key)->execute(static fn (): mixed => DB::connection('tenant')
        ->table('registration_counters')->max('last_number'));

    expect($numbers('a'))->toBe(['0001', '0002'])
        ->and($numbers('b'))->toBe(['0001'])
        ->and($counters('a'))->toBe(2)
        ->and($counters('b'))->toBe(1)
        ->and(school('b')->execute(static fn (): bool => Registration::query()->where('possible_duplicate', true)->exists()))->toBeFalse();
});

it('keeps the finish page in the school\'s own session', function (): void {
    $classA = kirimSchool('umum', 'a');
    kirimSchool('umum', 'b');
    foreach (['a', 'b'] as $key) {
        schoolSetting($key, 'school.languages', ['id', 'en', 'ar']);
    }
    kirimDraft($classA);
    kirim()->assertCreated();

    foreach (['daftar/selesai', 'en/daftar/selesai', 'ar/daftar/selesai'] as $path) {
        formSend('GET', 'http://b.test/'.$path, json: false)->assertRedirect();
        expect(School::current())->toBeNull();
    }

    formSend('GET', 'http://a.test/ar/daftar/selesai', json: false)->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pendaftaran/Selesai')
            ->where('registration.number', static fn (string $number): bool => str_ends_with($number, '-0001'))
            ->where('accessLink', static fn (string $link): bool => str_starts_with($link, 'http://a.test/')));

    // B still knows nothing, A now shows "already sent".
    formSend('GET', 'http://b.test/daftar/selesai', json: false)->assertRedirect('http://b.test/daftar');
    formSend('GET', 'http://a.test/en/daftar/selesai', json: false)->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page->where('registration', null));
});
