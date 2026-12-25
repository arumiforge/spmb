<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

const RIWAYAT_PERUBAHAN_URL = 'http://a.test/admin/riwayat';

if (! function_exists('riwayatRow')) {
    /**
     * An audit row as the application would have stored it, with any content; returns its id.
     *
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    function riwayatRow(string $type, int|string|null $id, ?array $old, ?array $new, AuditEvent $event = AuditEvent::Updated): int
    {
        resolve(AuditLogger::class)->school($event, $type, $id, $old, $new);

        return (int) AuditLog::query()->max('id');
    }

    /**
     * @return array<string, mixed>
     */
    function riwayatProps(TestResponse $response): array
    {
        $props = $response->assertOk()->inertiaPage()['props'];

        return array_intersect_key($props, array_flip(['entries', 'options', 'opened']));
    }

    /**
     * How many queries on the school's database one page takes.
     */
    function riwayatQueries(Closure $visit): int
    {
        $count = 0;
        DB::listen(function (QueryExecuted $query) use (&$count): void {
            $count += $query->connectionName === 'tenant' ? 1 : 0;
        });
        $visit();

        return $count;
    }

    /**
     * The opened entry as label => [before, after]; "disembunyikan" for a hidden value.
     *
     * @param  array<string, mixed>  $entry
     * @return array<string, array{0: string|null, 1: string|null}>
     */
    function riwayatChanges(array $entry): array
    {
        $show = static fn (?array $value): ?string => $value === null ? null
            : ($value['hidden'] ? 'disembunyikan' : implode(' | ', $value['lines']));
        $changes = [];

        foreach ($entry['changes'] as $change) {
            $changes[$change['label']] = [$show($change['before']), $show($change['after'])];
        }

        return $changes;
    }
}
