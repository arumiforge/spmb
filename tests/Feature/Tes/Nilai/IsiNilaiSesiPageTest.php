<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Modules\Tes\Scores\ScoreApproval;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

/*
 * The score sheet of one session and the history of a value (`/admin/tes/nilai/sesi/{testSession}`,
 * `/admin/tes/nilai/riwayat/{testResult}`, R15b; D-123, D-155). The rules themselves are tested in ScoreEntryTest.
 */

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable(TesServiceProvider::KEY);
    $this->staff = StaffAccounts::make([], [TesServiceProvider::SCORE_ENTRY], ['name' => 'Petugas Nilai']);
});

/**
 * @param  array<string, mixed>  $data
 */
function isCall(User $staff, string $method, string $path, array $data = []): TestResponse
{
    School::forgetCurrent();
    $response = test()->actingAs($staff, 'web')->call($method, 'http://a.test/admin/tes/nilai/'.$path, $data);
    school('a');
    app()->instance('session.store', $response->baseRequest->session());

    return $response;
}

/** @return array<string, mixed> */
function isProps(User $staff, TestSession $session): array
{
    $props = [];
    isCall($staff, 'GET', 'sesi/'.$session->id)->assertOk()->assertInertia(static function (Assert $page) use (&$props): Assert {
        $props = $page->component('Tes/NilaiSesi')->toArray()['props'];

        return $page;
    });

    return $props;
}

it('shows a row per applicant and a cell per active component', function (): void {
    [$session, [$budi, $citra, $gone]] = Scores::session(3, $this->staff->id);
    $budi->student->update(['full_name' => 'Budi Contoh', 'nik' => '3319012345670001', 'nisn' => '0098765432']);
    $score = Scores::component($session, 'Akademik');
    $grade = Scores::gradeComponent($session, 'Baca tulis', 'A', 'B');
    $off = Scores::component($session, 'Lama');
    Scores::enter($session, $budi, [$score->id => '87,50', $grade->id => 'a'], $this->staff->id, 'Datang terlambat');
    $off->update(['is_active' => false]);
    $gone->forceFill(['status' => RegistrationStatus::Cancelled])->saveQuietly();
    DB::connection('tenant')->table('test_assignments')->where('registration_id', $citra->id)->update(['status' => AssignmentStatus::Absent->value]);

    $props = isProps($this->staff, $session);

    expect(array_column($props['components'], 'name'))->toBe(['Akademik', 'Baca tulis'])
        ->and($props['components'][0])->toMatchArray(['kind' => 'score', 'min' => '0', 'max' => '100', 'options' => []])
        ->and($props['components'][1])->toMatchArray(['kind' => 'grade', 'options' => ['A', 'B']])
        ->and(array_column($props['rows'], 'id'))->toBe([$budi->id, $citra->id])
        ->and($props['rows'][0])->toMatchArray(['name' => 'Budi Contoh', 'attendance' => 'present', 'canEnter' => true, 'note' => 'Datang terlambat', 'noteLocked' => false, 'complete' => true])
        ->and($props['rows'][0]['cells'][$score->id])->toBe(['value' => '87,5', 'status' => 'draft', 'history' => '/admin/tes/nilai/riwayat/'.Scores::result($budi, $score)?->id])
        ->and($props['rows'][0]['cells'][$grade->id]['value'])->toBe('A')
        ->and($props['rows'][1])->toMatchArray(['attendance' => 'absent', 'canEnter' => false, 'complete' => false])
        ->and($props['rows'][1]['cells'][$score->id])->toBe(['value' => '', 'status' => null, 'history' => null])
        ->and($props['counts'])->toBe(['seated' => 2, 'eligible' => 1, 'complete' => 1])
        ->and($props['otherYear'])->toBeNull()
        ->and($props['actions']['save'])->toBe('/admin/tes/nilai/sesi/'.$session->id.'/simpan')
        ->and((string) json_encode($props))->not->toContain('3319012345670001')->not->toContain('0098765432')->not->toMatch('/"(nik|nisn|kk|income)/i');
});

it('locks the note by an approved value, even of a component that is switched off', function (): void {
    [$session, [$budi]] = Scores::session(1, $this->staff->id);
    $shown = Scores::component($session, 'Akademik');
    $off = Scores::component($session, 'Lama');
    Scores::enter($session, $budi, [$shown->id => '80', $off->id => '70'], $this->staff->id, 'Catatan lama');
    resolve(ScoreApproval::class)->approve([(int) Scores::result($budi, $off)?->id], $this->staff->id);
    $off->update(['is_active' => false]);

    $row = isProps($this->staff, $session)['rows'][0];
    expect($row)->toMatchArray(['note' => 'Catatan lama', 'noteLocked' => true, 'canEnter' => true])
        ->and($row['cells'][$shown->id]['status'])->toBe('draft');
});

it('stays open for a session of another year and names that year', function (): void {
    [$session, [$budi]] = Scores::session(1, $this->staff->id);
    $component = Scores::component($session, 'Akademik');
    AcademicYear::query()->update(['is_current' => false]);
    AcademicYear::factory()->current()->create();

    expect(isProps($this->staff, $session)['otherYear'])->toBe($session->academicYear->name);
    isCall($this->staff, 'POST', "sesi/{$session->id}/simpan", ['rows' => [$budi->id => ['values' => [$component->id => '80']]]])->assertSessionHasNoErrors();
    expect(Scores::result($budi, $component)?->score)->toBe('80.00');
});

it('saves drafts and says how many', function (): void {
    [$session, [$budi, $citra]] = Scores::session(2, $this->staff->id);
    $score = Scores::component($session, 'Akademik');
    $save = fn (array $rows): TestResponse => isCall($this->staff, 'POST', "sesi/{$session->id}/simpan", ['rows' => $rows]);

    $response = $save([$budi->id => ['values' => [$score->id => '87,5']], $citra->id => ['values' => [$score->id => '90'], 'note' => 'Baik']]);
    $response->assertRedirect('http://a.test/admin/tes/nilai/sesi/'.$session->id);
    expect(StaffAccounts::flash($response))->toBe(['success' => '2 nilai tersimpan sebagai draf.'])
        ->and(Scores::result($budi, $score)?->score)->toBe('87.50')
        ->and(StaffAccounts::flash($save([$citra->id => ['note' => 'Sangat baik']])))->toBe(['success' => 'Catatan sudah tersimpan.'])
        ->and(StaffAccounts::flash($save([$budi->id => ['values' => [$score->id => '87.50']]])))
        ->toBe(['success' => 'Tidak ada yang berubah. Isinya sama dengan yang sudah tersimpan.']);
});

it('gives each message back to its box and saves nothing', function (): void {
    [$session, [$budi, $citra]] = Scores::session(2, $this->staff->id);
    $score = Scores::component($session, 'Akademik');

    $response = isCall($this->staff, 'POST', "sesi/{$session->id}/simpan", ['rows' => [
        $budi->id => ['values' => [$score->id => '80']],
        $citra->id => ['values' => [$score->id => '101']],
    ]]);

    $response->assertRedirect()->assertSessionHasErrors(["rows.{$citra->id}.values.{$score->id}"])->assertSessionDoesntHaveErrors(["rows.{$budi->id}.values.{$score->id}"]);
    expect(StaffAccounts::flash($response))->toBe(['error' => 'Nilai belum tersimpan. Perbaiki isian yang diberi tanda merah, lalu simpan lagi.'])
        ->and(TestResult::query()->count())->toBe(0);

    isCall($this->staff, 'POST', "sesi/{$session->id}/simpan", ['rows' => 'bukan daftar'])->assertRedirect();
    expect(TestResult::query()->count())->toBe(0);
});

it('gives the versions of a value, newest first, and keeps them out of caches', function (): void {
    [$session, [$budi]] = Scores::session(1, $this->staff->id);
    $score = Scores::component($session, 'Akademik');
    Scores::enter($session, $budi, [$score->id => '70'], $this->staff->id);
    Scores::enter($session, $budi, [$score->id => '75,5'], $this->staff->id, 'Dihitung ulang');
    $result = Scores::result($budi, $score);

    $response = isCall($this->staff, 'GET', 'riwayat/'.$result?->id)->assertOk();
    $versions = $response->json('versions');

    expect($versions[0])->toMatchArray(['value' => '75,5', 'status' => 'draft', 'note' => 'Dihitung ulang', 'reason' => null, 'by' => 'Petugas Nilai'])
        ->and(end($versions))->toMatchArray(['version' => 1, 'value' => '70'])
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');

    $budi->forceFill(['status' => RegistrationStatus::Cancelled])->saveQuietly();
    isCall($this->staff, 'GET', 'riwayat/'.$result?->id)->assertNotFound();
});

it('has no history for a deleted registration', function (): void {
    [$session, [$budi]] = Scores::session(1, $this->staff->id);
    $score = Scores::component($session, 'Akademik');
    Scores::enter($session, $budi, [$score->id => '70'], $this->staff->id);
    $budi->delete();

    isCall($this->staff, 'GET', 'riwayat/'.Scores::result($budi, $score)?->id)->assertNotFound();
    expect(isProps($this->staff, $session)['rows'])->toBe([]);
});

it('is closed without the permission', function (): void {
    [$session, [$budi]] = Scores::session(1, $this->staff->id);
    $score = Scores::component($session, 'Akademik');
    Scores::enter($session, $budi, [$score->id => '70'], $this->staff->id);
    $other = StaffAccounts::make([], [TesServiceProvider::ATTEND, TesServiceProvider::SCORE_COMPONENTS]);

    isCall($other, 'GET', 'sesi/'.$session->id)->assertForbidden();
    isCall($other, 'POST', "sesi/{$session->id}/simpan", ['rows' => [$budi->id => ['values' => [$score->id => '10']]]])->assertForbidden();
    isCall($other, 'GET', 'riwayat/'.Scores::result($budi, $score)?->id)->assertForbidden();
    expect(Scores::result($budi, $score)?->score)->toBe('70.00');
});
