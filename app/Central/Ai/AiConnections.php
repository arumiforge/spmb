<?php

declare(strict_types=1);

namespace App\Central\Ai;

use App\Central\Ai\Models\AiConnection;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Changes to the platform's AI connections by a Platform Admin (D-278). Adding, changing and deleting are logged by
 * the model (the key only as "diubah"); a new order is one audit entry with the names.
 */
final readonly class AiConnections
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $fields
     */
    public function create(array $fields, ?string $key): AiConnection
    {
        $last = AiConnection::query()->max('sort_order');

        return AiConnection::query()->create([
            ...$fields,
            'api_key' => $key,
            'sort_order' => is_numeric($last) ? (int) $last + 10 : 10,
        ]);
    }

    /**
     * A new key also ends the rest and removes the last error: both belonged to the old one.
     *
     * @param  array<string, mixed>  $fields
     */
    public function update(AiConnection $connection, array $fields, ?string $key): void
    {
        if ($key !== null) {
            $this->forgetUnreadableKey($connection);
        }

        $connection->fill($fields);

        if ($key !== null) {
            $connection->fill(['api_key' => $key]);
            $connection->forceFill(['rested_until' => null, 'last_error_at' => null, 'last_error' => null]);
        }

        $connection->save();
    }

    /** Saving compares the new key with the old one, which fails when the old one no longer opens (new APP_KEY). */
    private function forgetUnreadableKey(AiConnection $connection): void
    {
        try {
            $connection->getAttribute('api_key');
        } catch (DecryptException) {
            $connection->setRawAttributes([...$connection->getAttributes(), 'api_key' => null], sync: true);
        }
    }

    /**
     * @param  list<int>  $ids  every connection, in the new order
     *
     * @throws ValidationException when the list is not complete (someone else added or deleted one)
     */
    public function reorder(array $ids): void
    {
        DB::connection('central')->transaction(function () use ($ids): void {
            $connections = AiConnection::query()->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $before = array_values($connections->map(static fn (AiConnection $connection): int => $connection->id)->all());

            if (count($ids) !== count($before) || array_diff($before, $ids) !== []) {
                throw ValidationException::withMessages(['ids' => AiCopy::get('validation.order')]);
            }

            if ($ids === $before) {
                return;
            }

            foreach ($ids as $position => $id) {
                // Without model events: the order is one entry below, not one per connection.
                AiConnection::query()->toBase()->where('id', $id)->update(['sort_order' => ($position + 1) * 10, 'updated_at' => now()]);
            }

            $name = static fn (int $id): ?string => $connections->get($id)?->name;
            $this->audit->central(
                AuditEvent::Updated,
                (new AiConnection)->getMorphClass(),
                null,
                ['order' => array_map($name, $before)],
                ['order' => array_map($name, $ids)],
            );
        });
    }
}
