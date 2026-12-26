<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Asisten\Enums\AnswerKind;
use App\Modules\Asisten\Models\AsistenQuestion;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\StaffAccounts;

/**
 * Tanya Asisten for staff (`/admin/asisten`) shows and changes only the school's own settings and question log, and a
 * Platform Admin session gets nothing (D-165, D-282).
 */
dataset('asisten staff routes', [
    'page' => ['GET', '/admin/asisten'],
    'question log' => ['GET', '/admin/asisten/pertanyaan'],
    'settings' => ['PUT', '/admin/asisten/pengaturan'],
    'picture' => ['POST', '/admin/asisten/gambar'],
    'remove picture' => ['DELETE', '/admin/asisten/gambar'],
    'add a choice' => ['POST', '/admin/asisten/pilihan'],
    'order of the choices' => ['PUT', '/admin/asisten/pilihan/urutan'],
    'built-in choices' => ['DELETE', '/admin/asisten/pilihan'],
    'change a choice' => ['PUT', '/admin/asisten/pilihan/bawaan-biaya'],
    'delete a choice' => ['DELETE', '/admin/asisten/pilihan/bawaan-biaya'],
]);

it('gives a Platform Admin session nothing on a school host or the central host', function (string $method, string $path): void {
    school('a');
    School::forgetCurrent();
    $admin = PlatformUser::factory()->create();

    $this->actingAs($admin, 'platform')->json($method, 'http://a.test'.$path)->assertUnauthorized();
    expect($this->actingAs($admin, 'platform')->json($method, 'http://localhost'.$path)->status())->toBeIn([401, 403, 404]);
})->with('asisten staff routes');

it('refuses staff without the permission, and guests', function (string $method, string $path): void {
    school('a');
    $committee = StaffAccounts::make(SchoolRole::Panitia);
    School::forgetCurrent();

    $this->json($method, 'http://a.test'.$path)->assertUnauthorized();
    $this->actingAs($committee, 'web')->json($method, 'http://a.test'.$path)->assertForbidden();
})->with('asisten staff routes');

/**
 * Both schools get their own greeting, choices, picture and questions; the admin belongs to school B.
 */
function asistenTwoSchools(): User
{
    Storage::fake('school');

    foreach (['a', 'b'] as $slug) {
        school($slug)->makeCurrent();
        app()->forgetScopedInstances();
        $picture = 'branding/asisten-'.$slug.'.png';
        Storage::disk('school')->put($picture, 'x');
        $settings = resolve(SchoolSettings::class);
        $settings->set('asisten.greeting', ['id' => 'Sapaan '.$slug, 'en' => null, 'ar' => null]);
        $settings->set('asisten.picture', $picture);
        $settings->set('asisten.quick_choices', array_map(fn (string $id): array => [
            'id' => $id, 'kind' => 'answer', 'label' => ['id' => 'Tombol '.$slug, 'en' => null, 'ar' => null],
            'page' => null, 'answer' => ['id' => 'Jawaban '.$slug, 'en' => null, 'ar' => null],
        ], ['sama', 'khusus-'.$slug]));
        AsistenQuestion::query()->forceCreate([
            'question' => 'Pertanyaan '.$slug, 'question_key' => 'pertanyaan '.$slug, 'locale' => 'id',
            'answered_by' => AnswerKind::None, 'created_at' => now(),
        ]);
    }

    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    return $admin;
}

/**
 * Everything Tanya Asisten keeps for one school.
 *
 * @return array<string, mixed>
 */
function asistenState(string $slug): array
{
    school($slug)->makeCurrent();
    app()->forgetScopedInstances();
    $settings = resolve(SchoolSettings::class);
    $picture = $settings->get('asisten.picture');

    return [
        'greeting' => $settings->get('asisten.greeting'),
        'widget' => $settings->get('asisten.widget_enabled'),
        'choices' => $settings->get('asisten.quick_choices'),
        'picture' => $picture,
        'file' => is_string($picture) && $picture !== '' && Storage::disk('school')->exists($picture),
        'questions' => AsistenQuestion::query()->pluck('question')->all(),
        'audits' => AuditLog::query()->count(),
    ];
}

it('shows each school only its own settings, choices and questions', function (): void {
    $admin = asistenTwoSchools();

    foreach (['/admin/asisten', '/admin/asisten/pertanyaan?rentang=semua&sering=semua'] as $path) {
        $content = (string) $this->actingAs($admin, 'web')->get('http://b.test'.$path)->assertOk()->getContent();
        expect($content)->not->toContain('Sapaan a')->not->toContain('Tombol a')->not->toContain('khusus-a')
            ->not->toContain('asisten-a')->not->toContain('Pertanyaan a');
        expect($content)->toContain(str_contains($path, 'pertanyaan') ? 'Pertanyaan b' : 'Sapaan b');
    }
});

it('changes only the own school', function (string $method, string $path, Closure $input): void {
    $admin = asistenTwoSchools();
    $a = asistenState('a');
    $b = asistenState('b');
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->from('http://b.test/admin/asisten')
        ->{strtolower($method)}('http://b.test'.$path, $input())->assertRedirect('http://b.test/admin/asisten');

    expect(asistenState('a'))->toEqual($a)->and(asistenState('b'))->not->toEqual($b);
})->with([
    'settings' => ['PUT', '/admin/asisten/pengaturan', fn (): array => ['widget_enabled' => true]],
    'picture' => ['POST', '/admin/asisten/gambar', fn (): array => ['file' => UploadedFile::fake()->image('baru.png', 40, 40)]],
    'remove picture' => ['DELETE', '/admin/asisten/gambar', fn (): array => []],
    'add a choice' => ['POST', '/admin/asisten/pilihan', fn (): array => ['kind' => 'whatsapp', 'label' => ['id' => 'Hubungi']]],
    'order of the choices' => ['PUT', '/admin/asisten/pilihan/urutan', fn (): array => ['ids' => ['khusus-b', 'sama']]],
    'built-in choices' => ['DELETE', '/admin/asisten/pilihan', fn (): array => []],
    'change a choice' => ['PUT', '/admin/asisten/pilihan/sama', fn (): array => ['kind' => 'whatsapp', 'label' => ['id' => 'Hubungi']]],
    'delete a choice' => ['DELETE', '/admin/asisten/pilihan/sama', fn (): array => []],
]);

it('refuses the choices of another school', function (): void {
    $admin = asistenTwoSchools();
    $a = asistenState('a');
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->putJson('http://b.test/admin/asisten/pilihan/khusus-a', ['kind' => 'whatsapp', 'label' => ['id' => 'Hubungi']])->assertNotFound();
    $this->deleteJson('http://b.test/admin/asisten/pilihan/khusus-a')->assertNotFound();
    $this->put('http://b.test/admin/asisten/pilihan/urutan', ['ids' => ['khusus-a', 'sama']]);

    expect(asistenState('a'))->toEqual($a)
        ->and(array_column(asistenState('b')['choices'], 'id'))->toBe(['sama', 'khusus-b']);
});
