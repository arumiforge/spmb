<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pendaftaran\Models\Student;
use App\Platform\Audit\ModelAuditor;
use App\Platform\Audit\Models\AuditLog;
use App\Support\Security\BlindIndex;
use Illuminate\Support\Facades\DB;
use Tests\Support\Applicants;

beforeEach(function (): void {
    school('a');
});

it('stores identity numbers encrypted with a blind index', function (): void {
    $registration = Applicants::registration(['nik' => '3300 0000 0000 0011', 'nisn' => '0140000011']);
    $student = $registration->student;
    $raw = DB::connection('tenant')->table('students')->where('id', $student->id)->first();

    expect($raw)->not->toBeNull()
        ->and($raw->nik)->not->toContain('3300')
        ->and($raw->nisn)->not->toContain('0140000011')
        ->and($raw->kk_number)->not->toContain('3300000000000002')
        ->and($raw->nik_bidx)->toBe(BlindIndex::for('3300000000000011'))
        ->and($raw->nisn_bidx)->toBe(BlindIndex::for('0140000011'))
        ->and($raw->kk_bidx)->toBe(BlindIndex::for('3300000000000002'))
        ->and($raw->name_key)->toBe('murid contoh')
        ->and($student->fresh()?->nik)->toBe('3300 0000 0000 0011')
        ->and(Student::query()->where('nik_bidx', BlindIndex::for('3300000000000011'))->value('id'))->toBe($student->id);
});

it('clears the blind index when a number is removed', function (): void {
    $student = Applicants::student();
    $student->update(['nisn' => null]);

    expect(DB::connection('tenant')->table('students')->where('id', $student->id)->value('nisn_bidx'))->toBeNull();
});

it('stores the guardian NIK encrypted with a blind index', function (): void {
    $student = Applicants::student();
    $guardian = Guardian::query()->create(['student_id' => $student->id, 'relation' => 'father', 'nik' => '3300000000000099']);
    $raw = DB::connection('tenant')->table('guardians')->where('id', $guardian->id)->first();

    expect($raw?->nik)->not->toBe('3300000000000099')
        ->and($raw?->nik_bidx)->toBe(BlindIndex::for('3300000000000099'));
});

it('never writes identity numbers into the audit log', function (): void {
    $student = Applicants::student();
    $student->update(['nik' => '3300000000000077']);

    $logs = AuditLog::query()->where('auditable_type', $student->getMorphClass())->orderBy('id')->get();
    $dump = json_encode($logs->map(fn (AuditLog $log): array => [$log->old_values, $log->new_values])->all());

    expect($logs)->toHaveCount(2)
        ->and($dump)->not->toContain('3300000000000077')
        ->and($dump)->not->toContain('3300000000000001')
        ->and($dump)->not->toContain('0140000001')
        ->and($dump)->not->toContain(BlindIndex::for('3300000000000077'))
        ->and($logs->last()?->new_values['nik'] ?? null)->toBe(ModelAuditor::MASK)
        ->and($logs->last()?->new_values['nik_bidx'] ?? null)->toBe(ModelAuditor::MASK);
});

it('audits registrations and guardians', function (): void {
    $registration = Applicants::registration();

    expect(AuditLog::query()->where('auditable_type', $registration->getMorphClass())->where('event', 'created')->count())->toBe(1)
        ->and(AuditLog::query()->where('auditable_type', (new Guardian)->getMorphClass())->count())->toBe(2);
});

it('keeps draft answers encrypted at rest', function (): void {
    $registration = Applicants::registration();
    $draft = RegistrationDraft::query()->create([
        'token_hash' => RegistrationDraft::hashToken('draft-token'),
        'academic_year_id' => $registration->academic_year_id,
        'data' => ['student' => ['nik' => '3300000000000055']],
        'expires_at' => now()->addDays(30),
    ]);

    $raw = DB::connection('tenant')->table('registration_drafts')->where('id', $draft->id)->value('data');

    expect($raw)->not->toContain('3300000000000055')
        ->and($draft->fresh()?->data)->toBe(['student' => ['nik' => '3300000000000055']])
        ->and(AuditLog::query()->where('auditable_type', $draft->getMorphClass())->exists())->toBeFalse();
});

it('has no income, occupation or education columns outside the interview', function (): void {
    $columns = DB::connection('tenant')->table('information_schema.columns')
        ->where('table_schema', 'public')
        ->where('table_name', 'not like', 'interview%')
        ->whereRaw("column_name ~* 'income|penghasilan|occupation|pekerjaan|gaji|education|pendidikan'")
        ->get(['table_name', 'column_name'])
        ->map(fn (object $column): string => $column->table_name.'.'.$column->column_name)
        ->all();

    expect($columns)->toBe([]);
});
