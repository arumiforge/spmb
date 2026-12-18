<?php

declare(strict_types=1);

namespace Tests\Feature\Analitik;

use App\Central\Models\School;
use App\Modules\Analitik\Support\VisitBuffer;
use Illuminate\Support\Facades\Redis;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Helpers of the Analitik tests: page visits with a browser's user agent and reads of the school's Valkey buffer.
 */
final class AnalitikFixtures
{
    public const string BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';

    public const string PHONE = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36';

    public const string IP = '203.0.113.7';

    /** The test day (see the tests' travelTo) in the school's time zone. */
    public const string DAY = '2027-01-10';

    /**
     * A page visit as a browser; the school current before it is current again afterwards (the request forgets it).
     *
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public static function visit(string $url, array $headers = [], string $ip = self::IP, string $agent = self::BROWSER): TestResponse
    {
        $current = School::current();
        $response = test()->flushHeaders()->withServerVariables(['REMOTE_ADDR' => $ip])
            ->withHeaders(['User-Agent' => $agent, ...$headers])
            ->get($url);

        $current instanceof School ? $current->makeCurrent() : School::forgetCurrent();

        return $response;
    }

    /**
     * The buffered counters of a school's day.
     *
     * @return array<string, string>
     */
    public static function buffer(School $school, string $day = self::DAY): array
    {
        /** @var array<string, string> */
        return Redis::connection()->hgetall(VisitBuffer::prefix($school->id).'buffer:'.$day);
    }

    /**
     * Every Valkey key of the default connection under this test worker's prefix that belongs to the school.
     *
     * @return list<string>
     */
    public static function keys(School $school): array
    {
        /** @var list<string> */
        return Redis::connection()->keys(VisitBuffer::prefix($school->id).'*');
    }

    /**
     * Everything stored under the school's Analitik keys, as one string.
     */
    public static function dump(School $school): string
    {
        $redis = Redis::connection();
        $connectionPrefix = config('database.redis.options.prefix');
        $connectionPrefix = is_string($connectionPrefix) ? $connectionPrefix : '';
        $parts = [];

        foreach (self::keys($school) as $key) {
            $key = str_starts_with($key, $connectionPrefix) ? substr($key, strlen($connectionPrefix)) : $key;
            $type = $redis->command('type', [$key]);
            $parts[$key] = match ($type) {
                \Redis::REDIS_STRING => $redis->get($key),
                \Redis::REDIS_SET => $redis->smembers($key),
                \Redis::REDIS_HASH => $redis->hgetall($key),
                default => $type,
            };
        }

        return (string) json_encode($parts);
    }
}
