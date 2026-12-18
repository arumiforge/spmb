<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\Audit\AuditedApplicant;
use Tests\Support\Audit\AuditFixtures;
use Tests\Support\Audit\CreateAuditedApplicant;

it('keeps a school\'s audit log out of reach of another school', function (): void {
    school('a');
    AuditFixtures::tenantTable();
    AuditedApplicant::query()->create(['nama' => 'Hanya di A']);
    expect(AuditLog::query()->count())->toBe(1);

    school('b');
    AuditFixtures::tenantTable();

    expect(AuditLog::query()->count())->toBe(0)
        ->and(DB::connection('tenant')->table('audit_logs')->where('new_values->nama', 'Hanya di A')->exists())->toBeFalse();
});

it('writes the audit row of a job in the school that dispatched it, whatever school is current', function (): void {
    school('a');
    resolve(AuditActorResolver::class)->actingAs(AuditActor::user(21, 'Operator A'), function (): void {
        dispatch(new CreateAuditedApplicant('Antre di A'))->onConnection('redis')->onQueue('audit-isolation');
    });

    school('b');
    AuditFixtures::tenantTable();
    Artisan::call('queue:work', ['connection' => 'redis', '--queue' => 'audit-isolation', '--once' => true, '--stop-when-empty' => true]);

    expect(School::current()?->slug)->toBe('b')
        ->and(AuditLog::query()->count())->toBe(0);

    school('a');
    $log = AuditLog::query()->sole();
    expect($log->actor_id)->toBe('21')
        ->and($log->actor_name)->toBe('Operator A')
        ->and($log->new_values)->toBe(['nama' => 'Antre di A']);
});
