<?php

declare(strict_types=1);

namespace App\Central\Billing\Documents;

use Illuminate\Support\Facades\DB;

/**
 * Central, gap-free-per-key counters for invoice and receipt numbers (D-233). One row per key (e.g. `invoice:2027`);
 * the increment is a single upsert, so two requests never get the same value.
 */
final readonly class BillingCounter
{
    public function next(string $key): int
    {
        /** @var object{value: int|string} $row */
        $row = DB::connection('central')->selectOne(
            'insert into billing_counters (key, value, updated_at) values (?, 1, now())
             on conflict (key) do update set value = billing_counters.value + 1, updated_at = now()
             returning value',
            [$key],
        );

        return (int) $row->value;
    }
}
