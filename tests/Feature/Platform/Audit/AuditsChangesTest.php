<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Audit\Models\CentralAuditLog;
use Illuminate\Support\Facades\DB;
use Tests\Support\Audit\AuditedApplicant;
use Tests\Support\Audit\AuditedCentralThing;
use Tests\Support\Audit\AuditFixtures;

beforeEach(function (): void {
    school('a');
    AuditFixtures::tenantTable();
});

function lastAudit(): AuditLog
{
    return AuditLog::query()->latest('id')->firstOrFail();
}

it('logs a create with the new values', function (): void {
    $applicant = AuditedApplicant::query()->create(['nama' => 'Ahmad', 'pilihan' => ['jalur' => 'reguler']]);

    $log = lastAudit();
    expect($log->event)->toBe(AuditEvent::Created)
        ->and($log->auditable_type)->toBe(AuditedApplicant::class)
        ->and($log->auditable_id)->toBe((string) $applicant->id)
        ->and($log->old_values)->toBeNull()
        ->and($log->new_values)->toBe(['nama' => 'Ahmad', 'pilihan' => ['jalur' => 'reguler']])
        ->and($log->request_id)->toBeString()->not->toBe('');
});

it('logs only the changed attributes of an update', function (): void {
    $applicant = AuditedApplicant::query()->create(['nama' => 'Ahmad', 'catatan' => 'awal']);
    $applicant->update(['nama' => 'Ahmad Fauzi']);

    $log = lastAudit();
    expect($log->event)->toBe(AuditEvent::Updated)
        ->and($log->old_values)->toBe(['nama' => 'Ahmad'])
        ->and($log->new_values)->toBe(['nama' => 'Ahmad Fauzi']);
});

it('logs sensitive attributes as "diubah" and never their value', function (): void {
    $applicant = AuditedApplicant::query()->create(['nama' => 'Ahmad', 'nik' => '3319010101010001', 'catatan' => 'rahasia']);

    expect(lastAudit()->new_values)->toEqual(['nama' => 'Ahmad', 'nik' => 'diubah', 'catatan' => 'diubah']);

    $applicant->update(['nik' => '3319010101010002']);

    $log = lastAudit();
    expect($log->old_values)->toBe(['nik' => 'diubah'])
        ->and($log->new_values)->toBe(['nik' => 'diubah']);

    $raw = DB::connection('tenant')->table('audit_logs')->get(['old_values', 'new_values'])->toJson();
    expect($raw)->not->toContain('3319010101010001')
        ->and($raw)->not->toContain('3319010101010002')
        ->and($raw)->not->toContain('rahasia');
});

it('never logs excluded attributes such as income, nor timestamps', function (): void {
    $applicant = AuditedApplicant::query()->create(['nama' => 'Ahmad', 'penghasilan' => '4500000']);

    $created = lastAudit()->new_values;
    expect($created)->toBe(['nama' => 'Ahmad'])
        ->and($created)->not->toHaveKeys(['penghasilan', 'created_at', 'updated_at', 'id']);

    $applicant->update(['penghasilan' => '5000000']);
    expect(AuditLog::query()->count())->toBe(1);

    $applicant->update(['penghasilan' => '5500000', 'nama' => 'Ahmad F']);
    expect(lastAudit()->new_values)->toBe(['nama' => 'Ahmad F'])
        ->and(lastAudit()->old_values)->toBe(['nama' => 'Ahmad']);

    $raw = DB::connection('tenant')->table('audit_logs')->get()->toJson();
    expect($raw)->not->toContain('penghasilan')
        ->and($raw)->not->toContain('4500000');
});

it('logs a soft delete, a restore and a force delete', function (): void {
    $applicant = AuditedApplicant::query()->create(['nama' => 'Ahmad', 'nik' => '3319010101010001', 'penghasilan' => '1']);

    $applicant->delete();
    $deleted = lastAudit();
    expect($deleted->event)->toBe(AuditEvent::Deleted)
        ->and($deleted->old_values)->toEqual(['nama' => 'Ahmad', 'nik' => 'diubah'])
        ->and($deleted->new_values)->toBeNull();

    $applicant->restore();
    expect(lastAudit()->event)->toBe(AuditEvent::Restored)
        ->and(AuditLog::query()->where('event', AuditEvent::Updated)->count())->toBe(0);

    $applicant->forceDelete();
    expect(lastAudit()->event)->toBe(AuditEvent::ForceDeleted)
        ->and(lastAudit()->old_values)->toEqual(['nama' => 'Ahmad', 'nik' => 'diubah'])
        ->and(AuditLog::query()->pluck('event')->map->value->all())
        ->toBe(['created', 'deleted', 'restored', 'force_deleted']);
});

it('records the current actor', function (): void {
    resolve(AuditActorResolver::class)->actingAs(AuditActor::user(7, 'Bu Sari'), function (): void {
        AuditedApplicant::query()->create(['nama' => 'Ahmad']);
    });

    $log = lastAudit();
    expect($log->actor_type)->toBe(AuditActorType::User)
        ->and($log->actor_id)->toBe('7')
        ->and($log->actor_name)->toBe('Bu Sari');
});

it('logs central models to the central audit log with the current school', function (): void {
    AuditFixtures::centralTable();
    $school = school('a');

    $thing = AuditedCentralThing::query()->create(['label' => 'satu']);
    $thing->update(['label' => 'dua']);

    $logs = CentralAuditLog::query()->orderBy('id')->get();
    expect($logs)->toHaveCount(2)
        ->and($logs[0]->event)->toBe(AuditEvent::Created)
        ->and($logs[1]->old_values)->toBe(['label' => 'satu'])
        ->and($logs[1]->new_values)->toBe(['label' => 'dua'])
        ->and($logs[1]->school_id)->toBe($school->id)
        ->and(AuditLog::query()->count())->toBe(0);
});
