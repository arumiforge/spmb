<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Kartu\Providers\KartuServiceProvider;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Platform\Modules\ModuleManager;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/Support.php';

/*
 * One session's attendance (`/admin/tes/kehadiran/sesi/{testSession}`, R15a; D-061, D-151, D-268): roster, scanning,
 * recording, the rest absent, seating someone who turned up, and the photo.
 */

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable(TesServiceProvider::KEY);
    resolve(ModuleManager::class)->enable(KartuServiceProvider::KEY);
    $this->travelTo(Date::parse(KH_TODAY.' 03:00', 'UTC'));
    $this->budi = Applicants::registration(['full_name' => 'Budi Contoh', 'nik' => '3319012345670001', 'nisn' => '0098765432']);
    $this->session = khSession($this->budi);
    $this->staff = StaffAccounts::make(SchoolRole::PetugasTes);
    $this->admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $this->path = 'sesi/'.$this->session->id;
});

/**
 * @param  array<string, mixed>  $registration
 */
function khOther(Registration $registration, string $name = 'Citra Contoh', array $attributes = []): Registration
{
    return Applicants::registration(['full_name' => $name], $attributes, $registration->wave, $registration->classType);
}

function khPhoto(Registration $registration, StudentDocumentStatus $status = StudentDocumentStatus::Diunggah, bool $onCard = true, string $mime = 'image/png'): void
{
    $type = DocumentType::factory()->create(['show_on_card' => $onCard]);
    $path = 'berkas/foto-'.$registration->id.'-'.$type->id.'.png';
    Storage::disk(PrefixStorageTask::DISK)->put($path, 'gambar-'.$registration->id);
    $document = StudentDocument::query()->create([
        'registration_id' => $registration->id, 'student_id' => $registration->student_id, 'document_type_id' => $type->id, 'status' => $status,
    ]);
    $version = StudentDocumentVersion::query()->create([
        'student_document_id' => $document->id, 'file_path' => $path, 'original_name' => 'foto.png', 'mime' => $mime, 'size_bytes' => 10, 'sha256' => str_repeat('a', 64),
    ]);
    $document->update(['current_version_id' => $version->id]);
}

it('shows the roster in seat order with only what the door needs', function (): void {
    khPlace($this->budi, $this->session)->forceFill(['seat_number' => 2])->save();
    $citra = khOther($this->budi);
    khPlace($citra, $this->session)->forceFill(['seat_number' => 1])->save();
    khPhoto($this->budi);

    $response = khGet($this->staff, '/'.$this->path.'?peserta='.$this->budi->id);
    $props = khProps($response);

    expect(array_column($props['roster'], 'name'))->toBe(['Citra Contoh', 'Budi Contoh'])
        ->and(array_keys($props['roster'][0]))->toEqualCanonicalizing(['id', 'number', 'name', 'className', 'seat', 'status', 'attendedAt'])
        ->and(array_keys($props['shown']))->toEqualCanonicalizing(['id', 'number', 'name', 'className', 'seat', 'status', 'attendedAt', 'state', 'photo', 'message', 'other', 'obstacle'])
        ->and($props['shown']['state'])->toBe('here')
        ->and($props['shown']['photo'])->toBe(khPath($this->session).'/foto/'.$this->budi->id)
        ->and($props['session']['counts']['pending'])->toBe(2)
        ->and($props['abilities'])->toBe(['manage' => false]);
    $response->assertDontSee('3319012345670001')->assertDontSee('0098765432')
        ->assertDontSee($this->budi->student->birth_date?->toDateString() ?? 'tidak ada');
});

it('shows nobody for a cancelled, deleted or unknown applicant', function (): void {
    $cancelled = khOther($this->budi, attributes: ['status' => RegistrationStatus::Cancelled]);
    $deleted = khOther($this->budi, 'Dewi Contoh');
    $deleted->delete();

    foreach ([$cancelled->id, $deleted->id, 999999, 'abc'] as $id) {
        expect(khProps(khGet($this->staff, '/'.$this->path.'?peserta='.$id))['shown'])->toBeNull();
    }
});

it('finds a scanned card or typed number without recording anything', function (string $by): void {
    khPlace($this->budi, $this->session);
    $token = resolve(CardTokenService::class)->tokenFor($this->budi)->token;
    $input = match ($by) {
        'address' => 'https://sekolah.test/kartu/'.$token,
        'code' => $token,
        'number' => ' '.mb_strtolower($this->budi->registration_number).' ',
        'compact' => (string) preg_replace('/[\s-]+/', '', $this->budi->registration_number),
        'last digits' => mb_substr($this->budi->registration_number, -3),
    };

    khPost($this->staff, $this->path.'/pindai', ['kode' => $input])->assertRedirect(khPath($this->session, $this->budi))->assertSessionHasNoErrors();
    expect(khStatus($this->budi))->toBe(AssignmentStatus::Pending);
})->with(['address', 'code', 'number', 'compact', 'last digits']);

it('prefers people of this session and lists several matches', function (): void {
    $here = khOther($this->budi, 'Dewi Contoh', ['registration_number' => 'X-1-0777']);
    $elsewhere = khOther($this->budi, 'Eka Contoh', ['registration_number' => 'X-2-0777']);
    $none = khOther($this->budi, 'Fajar Contoh', ['registration_number' => 'X-2-0778']);
    khPlace($here, $this->session);

    khPost($this->staff, $this->path.'/pindai', ['kode' => '777'])->assertRedirect(khPath($this->session, $here));
    khPost($this->staff, $this->path.'/pindai', ['kode' => 'X-2-077'])->assertRedirect(khPath($this->session))
        ->assertInertiaFlash('found.rows.0.id', $elsewhere->id)
        ->assertInertiaFlash('found.rows.0.note', trans('TesKehadiran.noSeatYet'))
        ->assertInertiaFlash('found.rows.0.url', khPath($this->session, $elsewhere))
        ->assertInertiaFlash('found.rows.1.id', $none->id);
});

it('refuses cards and numbers that do not count, keeping no code', function (string $case, string $text): void {
    $cards = resolve(CardTokenService::class);
    $token = $cards->tokenFor($this->budi)->token;
    $input = 'http://a.test/kartu/'.$token;

    match ($case) {
        'revoked' => $cards->renew($this->budi),
        'cancelled' => $this->budi->forceFill(['status' => RegistrationStatus::Cancelled])->save(),
        'deleted' => $this->budi->delete(),
        'module off' => resolve(ModuleManager::class)->disable(KartuServiceProvider::KEY),
        default => null,
    };
    $input = match ($case) {
        'deleted' => $this->budi->registration_number,
        'empty' => '',
        'unknown' => 'ZZZZ-9',
        'letters' => 'zz',
        default => $input,
    };

    $response = khPost($this->staff, $this->path.'/pindai', ['kode' => $input])
        ->assertRedirect(khPath($this->session))
        ->assertSessionHasErrors(['kode' => trans('TesKehadiran.errors.'.$text, ['name' => 'Budi Contoh'])])
        ->assertSessionMissing('_old_input');
    expect(json_encode($response->getSession()->all(), JSON_PARTIAL_OUTPUT_ON_ERROR))->not->toContain($token);
})->with([
    ['revoked', 'scanInvalid'], ['cancelled', 'scanCancelled'], ['deleted', 'scanDeleted'], ['module off', 'scanInvalid'],
    ['empty', 'codeRequired'], ['unknown', 'scanNotFound'], ['letters', 'scanNotFound'],
]);

it('never finds anyone by NIK or NISN', function (): void {
    khPlace($this->budi, $this->session);
    foreach (['3319012345670001', '0098765432'] as $identity) {
        khPost($this->staff, $this->path.'/pindai', ['kode' => $identity])->assertSessionHasErrors('kode');
    }
});

it('records present, absent and finished, says when nothing changed, and undoes', function (): void {
    khPlace($this->budi, $this->session);
    $send = fn (string $status, array $more = []): TestResponse => khPost($this->staff, $this->path.'/catat', ['registration' => $this->budi->id, 'status' => $status] + $more);
    $name = ['name' => 'Budi Contoh'];

    $send('present', ['panel' => true])->assertRedirect(khPath($this->session, $this->budi))
        ->assertInertiaFlash('success', trans('TesKehadiran.recorded.present', $name));
    $seat = khSeat($this->budi);
    expect($seat->status)->toBe(AssignmentStatus::Present)->and($seat->recorded_by)->toBe($this->staff->id);
    expect(khProps(khGet($this->staff, '/'.$this->path))['roster'][0]['attendedAt'])->toBe('10:00');

    $send('present')->assertRedirect(khPath($this->session))->assertInertiaFlash('success', trans('TesKehadiran.unchanged', $name));

    foreach (['finished', 'absent', 'pending'] as $status) {
        $send($status)->assertInertiaFlash('success', trans('TesKehadiran.recorded.'.$status, $name));
        expect(khStatus($this->budi))->toBe(AssignmentStatus::from($status));
    }
});

it('refuses an unknown choice, applicant or seat with a toast', function (): void {
    $record = fn (array $data): TestResponse => khPost($this->staff, $this->path.'/catat', $data);

    $record(['registration' => $this->budi->id, 'status' => 'rescheduled'])->assertInertiaFlash('error', trans('TesKehadiran.errors.badStatus'));
    $record(['registration' => $this->budi->id])->assertInertiaFlash('error', trans('TesKehadiran.errors.badStatus'));
    $record(['registration' => 999999, 'status' => 'present'])->assertInertiaFlash('error', trans('TesKursi.errors.registrationMissing'));
    $record(['registration' => $this->budi->id, 'status' => 'present'])->assertRedirect(khPath($this->session))->assertInertiaFlash('error');
    expect(khSeat($this->budi))->toBeNull();
});

it('marks the rest absent only after the session ended', function (): void {
    khPlace($this->budi, $this->session);
    khPlace(khOther($this->budi), $this->session, AssignmentStatus::Present);

    khPost($this->staff, $this->path.'/sisa')->assertInertiaFlash('error', trans('TesKursi.errors.notEnded'));
    expect(khStatus($this->budi))->toBe(AssignmentStatus::Pending);

    $this->travelTo(Date::parse(KH_TODAY.' 05:00', 'UTC'));
    khPost($this->staff, $this->path.'/sisa')->assertInertiaFlash('success', trans('TesKehadiran.allAbsentDone', ['count' => 1]));
    expect(khStatus($this->budi))->toBe(AssignmentStatus::Absent);
    khPost($this->staff, $this->path.'/sisa')->assertInertiaFlash('success', trans('TesKehadiran.allAbsentNone'));
});

it('seats someone from another session or without a seat, and records them', function (bool $seated): void {
    $later = khSession($this->budi, label: 'Sesi Lain', start: '13:00', end: '15:00');
    if ($seated) {
        khPlace($this->budi, $later);
    }

    $shown = khProps(khGet($this->staff, '/'.$this->path.'?peserta='.$this->budi->id))['shown'];
    expect($shown['state'])->toBe($seated ? 'elsewhere' : 'unscheduled')
        ->and($shown['obstacle'])->toBeNull()
        ->and($shown['status'])->toBeNull()
        ->and($shown['other']['url'] ?? null)->toBe($seated ? khPath($later, $this->budi) : null);

    khPost($this->staff, $this->path.'/pindah', ['registration' => $this->budi->id])
        ->assertRedirect(khPath($this->session, $this->budi))
        ->assertInertiaFlash('success', trans('TesKehadiran.moveDone', ['name' => 'Budi Contoh']));
    $seat = khSeat($this->budi);
    expect($seat->session_id)->toBe($this->session->id)->and($seat->status)->toBe(AssignmentStatus::Present);
})->with(['another session' => true, 'no seat' => false]);

it('leaves a full session to tes.atur, with an explicit tick', function (): void {
    $this->session->update(['quota' => 1]);
    khPlace(khOther($this->budi), $this->session);
    $shown = fn ($staff): array => khProps(khGet($staff, '/'.$this->path.'?peserta='.$this->budi->id));
    $move = fn ($staff, array $data = []): TestResponse => khPost($staff, $this->path.'/pindah', ['registration' => $this->budi->id] + $data);

    expect($shown($this->staff)['shown']['obstacle'])->toBe(trans('TesKehadiran.errors.moveFull'))
        ->and($shown($this->admin)['shown']['obstacle'])->toBeNull()
        ->and($shown($this->admin)['session']['full'])->toBeTrue()
        ->and($shown($this->admin)['abilities'])->toBe(['manage' => true]);

    $move($this->staff, ['allow_full' => true])->assertInertiaFlash('error');
    $move($this->admin)->assertInertiaFlash('error');
    expect(khStatus($this->budi))->toBeNull();
    $move($this->admin, ['allow_full' => true])->assertInertiaFlash('success');
    expect(khStatus($this->budi))->toBe(AssignmentStatus::Present);
});

it('says up front, and refuses, what the seat rules do not allow', function (string $case, string $text, bool $adminToo): void {
    $target = $this->session;
    match ($case) {
        'earlier' => [khPlace($this->budi, khSession($this->budi, '2027-03-09')), $target = khSession($this->budi, '2027-03-08')],
        'past first seat' => $target = khSession($this->budi, '2027-03-08'),
        'inactive' => $target->update(['is_active' => false]),
    };
    $shown = fn ($staff): ?string => khProps(khGet($staff, '/sesi/'.$target->id.'?peserta='.$this->budi->id))['shown']['obstacle'];
    $before = khSeat($this->budi)?->session_id;

    expect($shown($this->staff))->toBe(trans('TesKehadiran.errors.'.$text))
        ->and($shown($this->admin))->toBe($adminToo ? trans('TesKehadiran.errors.'.$text) : null);
    khPost($this->staff, 'sesi/'.$target->id.'/pindah', ['registration' => $this->budi->id])->assertInertiaFlash('error');
    expect(khSeat($this->budi)?->session_id)->toBe($before);
    khPost($this->admin, 'sesi/'.$target->id.'/pindah', ['registration' => $this->budi->id])->assertInertiaFlash($adminToo ? 'error' : 'success');
})->with([
    ['earlier', 'moveEarlier', false], ['past first seat', 'movePastFirst', true], ['inactive', 'moveInactive', true],
]);

it('keeps an inactive session usable for attendance', function (): void {
    khPlace($this->budi, $this->session);
    $this->session->update(['is_active' => false]);

    khPost($this->staff, $this->path.'/catat', ['registration' => $this->budi->id, 'status' => 'present'])->assertInertiaFlash('success');
    expect(khStatus($this->budi))->toBe(AssignmentStatus::Present);
});

it('streams the card photo without letting anyone keep it', function (): void {
    khPhoto($this->budi);

    $response = khGet($this->staff, '/'.$this->path.'/foto/'.$this->budi->id)->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private')
        ->and($response->streamedContent())->toBe('gambar-'.$this->budi->id);
});

it('has no photo when there is none to show', function (string $case): void {
    match ($case) {
        'none' => null,
        'other document' => khPhoto($this->budi, onCard: false),
        'rejected' => khPhoto($this->budi, StudentDocumentStatus::Ditolak),
        'pdf' => khPhoto($this->budi, mime: 'application/pdf'),
        'cancelled' => [khPhoto($this->budi), $this->budi->forceFill(['status' => RegistrationStatus::Cancelled])->save()],
        'deleted' => [khPhoto($this->budi), $this->budi->delete()],
    };

    khGet($this->staff, '/'.$this->path.'/foto/'.$this->budi->id)->assertNotFound();
})->with(['none', 'other document', 'rejected', 'pdf', 'cancelled', 'deleted']);

it('refuses staff without attendance rights and guests on every route', function (): void {
    $pimpinan = StaffAccounts::make(SchoolRole::Pimpinan);
    khPlace($this->budi, $this->session);
    khPhoto($this->budi);

    foreach (['', '/foto/'.$this->budi->id] as $path) {
        khGet($pimpinan, '/'.$this->path.$path)->assertForbidden();
    }
    foreach (['pindai', 'catat', 'sisa', 'pindah'] as $action) {
        khPost($pimpinan, $this->path.'/'.$action, ['registration' => $this->budi->id, 'status' => 'present'])->assertForbidden();
    }

    School::forgetCurrent();
    resolve('auth')->forgetGuards();
    foreach (['pindai', 'catat', 'sisa', 'pindah'] as $action) {
        $this->post('http://a.test/admin/tes/kehadiran/'.$this->path.'/'.$action)->assertRedirectContains('/masuk');
    }
    $this->get('http://a.test/admin/tes/kehadiran/'.$this->path)->assertRedirectContains('/masuk');
    $this->get('http://a.test/admin/tes/kehadiran/'.$this->path.'/foto/'.$this->budi->id)->assertRedirectContains('/masuk');
    school('a');
    expect(khStatus($this->budi))->toBe(AssignmentStatus::Pending);
});

it('loads the roster in a fixed number of queries', function (): void {
    $count = function (): int {
        DB::connection('tenant')->flushQueryLog();
        DB::connection('tenant')->enableQueryLog();
        khGet($this->staff, '/'.$this->path)->assertOk();

        return count(DB::connection('tenant')->getQueryLog());
    };
    khPlace($this->budi, $this->session);
    $count();
    $one = $count();
    foreach (['Dewi Contoh', 'Eka Contoh', 'Fajar Contoh'] as $name) {
        khPlace(khOther($this->budi, $name), $this->session);
    }

    expect($count())->toBeLessThanOrEqual($one);
});
