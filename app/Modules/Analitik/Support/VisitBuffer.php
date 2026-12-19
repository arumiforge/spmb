<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Support;

use App\Modules\Analitik\Enums\BreakdownDimension;
use Illuminate\Redis\Connections\Connection;
use Illuminate\Redis\RedisManager;

/**
 * Visit counters of the schools in Valkey until App\Modules\Analitik\Jobs\FlushVisits writes them to the school's
 * tables (D-236). It lives on the default (non-evicting) Valkey connection, not the cache, so buffered counts are not
 * evicted. Every key starts with the school id (`<school id>:analitik:…`, after the connection's `spmb:<env>:`
 * prefix), like the per-school cache prefix.
 *
 * Per school and day (`Y-m-d` in the school's time zone):
 * - `salt:<day>`          random daily salt of the visitor hash (expires after two days, never derived from a constant)
 * - `seen:<day>`          set of visitor hashes of that day (expires two days after its first member)
 * - `values:<day>:<dim>`  breakdown values seen that day; past VALUE_CAP new values count as `lainnya`
 * - `buffer:<day>`        hash of counters: `views`, `visitors`, `<dimension>|<value>`
 * - `days`                days with a buffer
 * - `pending:<day>`       counters taken from the buffer and not yet written (kept until the write succeeded)
 * - `pending-days`        days with pending counters
 */
final readonly class VisitBuffer
{
    /** Seconds a salt, a visitor set and a values set live. */
    public const int TTL = 172800;

    /** Distinct values per day and dimension; any further value counts as OTHER. */
    public const int VALUE_CAP = 50;

    /** Breakdown value for whatever is over the cap or cannot be read. */
    public const string OTHER = 'lainnya';

    /** Referrer value of a visit without an external referrer. */
    public const string DIRECT = 'langsung';

    /** Longest stored breakdown value (the column's check constraint). */
    public const int MAX_VALUE_LENGTH = 191;

    public const string VIEWS = 'views';

    public const string VISITORS = 'visitors';

    /**
     * KEYS: buffer, seen, days, then one values set per breakdown. ARGV: visitor hash, day, ttl, cap, other, then one
     * field prefix (dimension) and value per breakdown.
     */
    private const string RECORD = <<<'LUA'
        local ttl = tonumber(ARGV[3])
        local cap = tonumber(ARGV[4])
        redis.call('HINCRBY', KEYS[1], 'views', 1)
        if redis.call('SADD', KEYS[2], ARGV[1]) == 1 then
            redis.call('HINCRBY', KEYS[1], 'visitors', 1)
            redis.call('EXPIRE', KEYS[2], ttl, 'NX')
        end
        redis.call('SADD', KEYS[3], ARGV[2])
        for i = 4, #KEYS do
            local dimension = ARGV[2 * (i - 4) + 6]
            local value = ARGV[2 * (i - 4) + 7]
            if value ~= ARGV[5] and redis.call('SISMEMBER', KEYS[i], value) == 0 then
                if redis.call('SCARD', KEYS[i]) < cap then
                    redis.call('SADD', KEYS[i], value)
                    redis.call('EXPIRE', KEYS[i], ttl, 'NX')
                else
                    value = ARGV[5]
                end
            end
            redis.call('HINCRBY', KEYS[1], dimension .. '|' .. value, 1)
        end
        return 1
        LUA;

    /**
     * KEYS: buffer, pending, days, pending-days. ARGV: day. Moves the buffer into the pending counters in one step
     * and returns them.
     */
    private const string TAKE = <<<'LUA'
        local data = redis.call('HGETALL', KEYS[1])
        for i = 1, #data, 2 do
            redis.call('HINCRBY', KEYS[2], data[i], data[i + 1])
        end
        redis.call('DEL', KEYS[1])
        redis.call('SREM', KEYS[3], ARGV[1])
        if redis.call('EXISTS', KEYS[2]) == 1 then
            redis.call('SADD', KEYS[4], ARGV[1])
        end
        return redis.call('HGETALL', KEYS[2])
        LUA;

    public function __construct(private RedisManager $redis) {}

    /**
     * Adds one page view, one visitor when the visitor hash is new that day, and one view per breakdown. Two round
     * trips: the daily salt, then one script.
     */
    public function record(Visit $visit): void
    {
        $connection = $this->connection();
        $prefix = self::prefix($visit->schoolId);
        $hash = substr(hash('sha256', $this->salt($connection, $prefix, $visit->date)."\n".$visit->ip."\n".$visit->userAgent), 0, 32);

        $keys = [$prefix.'buffer:'.$visit->date, $prefix.'seen:'.$visit->date, $prefix.'days'];
        $pairs = [];

        foreach ($visit->breakdowns as $dimension => $value) {
            $keys[] = $prefix.'values:'.$visit->date.':'.$dimension;
            $pairs[] = $dimension;
            $pairs[] = $value;
        }

        $connection->command('eval', [
            self::RECORD,
            [...$keys, $hash, $visit->date, (string) self::TTL, (string) self::VALUE_CAP, self::OTHER, ...$pairs],
            count($keys),
        ]);
    }

    /**
     * Days of the school with buffered or pending counters, oldest first.
     *
     * @return list<string>
     */
    public function days(string $schoolId): array
    {
        $connection = $this->connection();
        $prefix = self::prefix($schoolId);
        $days = [];

        foreach ([$prefix.'days', $prefix.'pending-days'] as $key) {
            $members = $connection->command('smembers', [$key]);

            foreach (is_array($members) ? $members : [] as $member) {
                if (is_string($member) && preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $member) === 1) {
                    $days[$member] = true;
                }
            }
        }

        $days = array_keys($days);
        sort($days);

        return $days;
    }

    /**
     * Moves the day's buffer into its pending counters (atomically: a view recorded meanwhile goes into a new buffer)
     * and returns all pending counters of the day: `views`, `visitors` and `<dimension>|<value>` fields.
     *
     * @return array<string, int>
     */
    public function take(string $schoolId, string $day): array
    {
        $prefix = self::prefix($schoolId);
        $result = $this->connection()->command('eval', [
            self::TAKE,
            [$prefix.'buffer:'.$day, $prefix.'pending:'.$day, $prefix.'days', $prefix.'pending-days', $day],
            4,
        ]);

        $counters = [];
        $flat = is_array($result) ? array_values($result) : [];

        for ($i = 0; $i + 1 < count($flat); $i += 2) {
            $field = $flat[$i];
            $count = $flat[$i + 1];

            if (is_string($field) && is_numeric($count) && (int) $count > 0) {
                $counters[$field] = (int) $count;
            }
        }

        return $counters;
    }

    /**
     * Forgets the pending counters of a day once they are written.
     */
    public function settle(string $schoolId, string $day): void
    {
        $prefix = self::prefix($schoolId);
        $connection = $this->connection();

        $connection->command('del', [$prefix.'pending:'.$day]);
        $connection->command('srem', [$prefix.'pending-days', $day]);
    }

    /**
     * Key prefix of a school (before the connection's own prefix).
     */
    public static function prefix(string $schoolId): string
    {
        return $schoolId.':analitik:';
    }

    /**
     * Splits a counter field `<dimension>|<value>` into its parts; null for `views`, `visitors` or anything else.
     *
     * @return array{0: BreakdownDimension, 1: string}|null
     */
    public static function breakdown(string $field): ?array
    {
        $parts = explode('|', $field, 2);

        if (count($parts) !== 2 || $parts[1] === '') {
            return null;
        }

        $dimension = BreakdownDimension::tryFrom($parts[0]);

        return $dimension instanceof BreakdownDimension ? [$dimension, mb_substr($parts[1], 0, self::MAX_VALUE_LENGTH)] : null;
    }

    /**
     * The school's salt of the day: a new random one is stored unless one exists (SET NX GET, one round trip).
     */
    private function salt(Connection $connection, string $prefix, string $day): string
    {
        $candidate = bin2hex(random_bytes(32));
        $existing = $connection->command('set', [$prefix.'salt:'.$day, $candidate, ['NX', 'GET', 'EX' => self::TTL]]);

        return is_string($existing) && $existing !== '' ? $existing : $candidate;
    }

    private function connection(): Connection
    {
        return $this->redis->connection();
    }
}
