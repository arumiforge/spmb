<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pendaftaran\Drafts\DraftSession;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use Inertia\Testing\AssertableInertia;
use Tests\Support\SignInSession;

require_once __DIR__.'/../Feature/Pendaftaran/Form/Support.php';

/**
 * The public form (GET /daftar, /en/daftar, /ar/daftar) and its drafts API (POST/GET/DELETE /daftar/draf, PUT
 * /daftar/draf/langkah/{step}): a draft, its answers and its session belong to one school; another school never
 * reads, changes or deletes it, even with the first school's cookie or token. The prune command keeps each school's
 * retention time (Octane: alternating hosts).
 */
beforeEach(function (): void {
    SignInSession::boot($this);

    foreach (['a' => 'Kelas Pagi Milik A', 'b' => 'Kelas Sore Milik B'] as $key => $name) {
        formSchool($key, 'umum');
        schoolSetting($key, 'school.languages', ['id', 'en', 'ar']);
        formOpenWave();
        ClassType::query()->update(['name' => $name, 'name_en' => $name, 'name_ar' => $name]);
    }

    // A second class in A only, so A's ids differ from B's.
    school('a');
    ClassType::factory()->create(['code' => 7, 'name' => 'Kelas Khusus Milik A', 'sort_order' => 9]);
    School::forgetCurrent();
});

it('shows each school its own classes on the form page', function (): void {
    foreach (['a', 'b', 'a', 'b'] as $key) {
        foreach (['daftar', 'en/daftar', 'ar/daftar'] as $path) {
            formSend('GET', 'http://'.$key.'.test/'.$path, json: false)->assertOk()->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
                ->component('Pendaftaran/Formulir')
                ->where('classChoice.classes.0.name', $key === 'a' ? 'Kelas Pagi Milik A' : 'Kelas Sore Milik B')
                ->has('classChoice.classes', $key === 'a' ? 2 : 1)
                ->where('draft', null));
        }

        expect(School::current())->toBeNull();
    }
});

it('never lets another school read, change or delete a draft with the first school\'s cookie', function (): void {
    $classA = (int) school('a')->execute(static fn () => ClassType::query()->where('code', 7)->value('id'));
    School::forgetCurrent();

    formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $classA, 'method' => 'mandiri'])->assertCreated();
    formSend('PUT', 'http://a.test/daftar/draf/langkah/student', ['autosave' => true, 'answers' => ['full_name' => 'Anak Sekolah A']])->assertOk();

    // The same browser (A's session cookie) on school B.
    formSend('GET', 'http://b.test/daftar/draf')->assertNotFound();
    formSend('PUT', 'http://b.test/daftar/draf/langkah/student', ['answers' => ['full_name' => 'Dari B']])->assertNotFound();
    formSend('DELETE', 'http://b.test/daftar/draf')->assertNotFound();
    formSend('GET', 'http://b.test/daftar', json: false)->assertOk()->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
        ->where('draft', null)
        ->where('form', null));
    formSend('POST', 'http://b.test/daftar/draf', ['class_type_id' => $classA, 'method' => 'mandiri'])->assertUnprocessable();

    formSend('GET', 'http://a.test/daftar/draf')->assertOk()->assertJsonPath('draft.answers.student.full_name', 'Anak Sekolah A');

    expect(school('a')->execute(static fn (): int => RegistrationDraft::query()->count()))->toBe(1)
        ->and(school('b')->execute(static fn (): int => RegistrationDraft::query()->count()))->toBe(0);
});

it('never finds a school\'s draft from another school with its token', function (): void {
    $a = school('a');
    $draft = resolve(DraftSession::class)->start(['academic_year_id' => AcademicYear::current()?->id, 'locale' => 'id']);
    $token = resolve('session.store')->get(DraftSession::SESSION_KEY);

    expect($token)->toBeString()
        ->and(resolve(DraftSession::class)->current()?->id)->toBe($draft->id);

    school('b');
    resolve('session.store')->put(DraftSession::SESSION_KEY, $token);

    expect(resolve(DraftSession::class)->current())->toBeNull()
        ->and(resolve(DraftSession::class)->discard())->toBeFalse()
        ->and($a->execute(static fn (): bool => RegistrationDraft::query()->whereKey($draft->id)->exists()))->toBeTrue();
});

it('prunes each school by its own retention time', function (): void {
    foreach (['a' => 1, 'b' => 24] as $key => $hours) {
        schoolSetting($key, 'registration.draft_retention_hours', $hours);
        school($key)->execute(static function (): void {
            RegistrationDraft::query()->create([
                'token_hash' => RegistrationDraft::hashToken(bin2hex(random_bytes(8))),
                'academic_year_id' => AcademicYear::current()?->id,
                'locale' => 'id',
                'expires_at' => now()->subHours(2),
            ]);
        });
    }

    School::forgetCurrent();
    $this->artisan('pendaftaran:drafts:prune')->assertSuccessful();

    expect(school('a')->execute(static fn (): int => RegistrationDraft::query()->count()))->toBe(0)
        ->and(school('b')->execute(static fn (): int => RegistrationDraft::query()->count()))->toBe(1);
});
