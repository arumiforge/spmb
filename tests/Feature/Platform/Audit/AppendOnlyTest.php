<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use App\Platform\Audit\Exceptions\AppendOnlyViolation;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Audit\Models\CentralAuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    school('a');
    resolve(AuditLogger::class)->school(AuditEvent::Created, 'thing', 1, null, ['a' => 1]);
    resolve(AuditLogger::class)->central(AuditEvent::Created, 'thing', 1, null, ['a' => 1]);
});

it('refuses to update or delete a row', function (string $model): void {
    /** @var class-string<AuditLog|CentralAuditLog> $model */
    $log = $model::query()->firstOrFail();

    expect(fn () => $log->forceFill(['auditable_type' => 'other'])->save())->toThrow(AppendOnlyViolation::class)
        ->and(fn () => $log->delete())->toThrow(AppendOnlyViolation::class)
        ->and(fn () => $log->touch())->toThrow(AppendOnlyViolation::class);
})->with([AuditLog::class, CentralAuditLog::class]);

it('refuses mass updates and deletes through Eloquent', function (string $model): void {
    /** @var class-string<AuditLog|CentralAuditLog> $model */
    expect(fn () => $model::query()->update(['auditable_type' => 'other']))->toThrow(AppendOnlyViolation::class)
        ->and(fn () => $model::query()->where('id', '>', 0)->delete())->toThrow(AppendOnlyViolation::class)
        ->and(fn () => $model::query()->increment('id'))->toThrow(AppendOnlyViolation::class)
        ->and(fn () => $model::query()->upsert([['auditable_type' => 'x']], ['id']))->toThrow(AppendOnlyViolation::class)
        ->and(fn () => $model::truncate())->toThrow(AppendOnlyViolation::class)
        ->and($model::query()->where('auditable_type', 'thing')->count())->toBe(1);
})->with([AuditLog::class, CentralAuditLog::class]);

it('rejects unknown events and actor types in the database', function (string $connection, string $table): void {
    $row = ['event' => 'created', 'auditable_type' => 'thing', 'actor_type' => 'system'];

    expect(fn () => DB::connection($connection)->table($table)->insert(['event' => 'hacked'] + $row))
        ->toThrow(QueryException::class);
})->with([['tenant', 'audit_logs']]);

it('rejects unknown actor types in the central table', function (): void {
    expect(fn () => DB::connection('central')->table('central_audit_logs')->insert([
        'event' => 'created', 'auditable_type' => 'thing', 'actor_type' => 'robot',
    ]))->toThrow(QueryException::class);
});
