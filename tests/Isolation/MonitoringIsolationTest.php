<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Monitoring\BrowserErrorReporter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Sentry\Event;
use Sentry\Transport\Result;
use Sentry\Transport\ResultStatus;
use Sentry\Transport\TransportInterface;
use Tests\Support\StaffAccounts;

/**
 * Monitoring (D-221, D-222, D-203): Horizon and "Kondisi server" are for Platform Admins on the first central host
 * only (never on a school's host, never for a school's staff), and `POST /errors` on a school's host tags the report
 * with that school only and writes nothing to any school database.
 */
dataset('platform monitoring routes', [
    'horizon dashboard' => ['get', '/horizon'],
    'horizon page' => ['get', '/horizon/dashboard'],
    'horizon stats' => ['get', '/horizon/api/stats'],
    'horizon masters' => ['get', '/horizon/api/masters'],
    'horizon failed jobs' => ['get', '/horizon/api/jobs/failed'],
    'horizon retry' => ['post', '/horizon/api/jobs/retry/1'],
    'horizon monitor tag' => ['post', '/horizon/api/monitoring'],
    'horizon stop monitoring' => ['delete', '/horizon/api/monitoring/sekolah'],
    'kondisi server' => ['get', '/kondisi-server'],
]);

it('is not served on a school host and refuses school staff and guests on the central host', function (string $method, string $path): void {
    $admin = PlatformUser::factory()->twoFactor()->create();

    // The staff session first: once a Platform Admin is signed in, the test client keeps that guard's user.
    school('a');
    $staff = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();

    $this->actingAs($staff, 'web')->json($method, 'http://a.test'.$path)->assertNotFound();
    $this->actingAs($staff, 'web')->json($method, 'http://localhost'.$path)->assertUnauthorized();

    foreach (['a', 'b'] as $key) {
        $this->actingAs($admin, 'platform')->json($method, 'http://'.$key.'.test'.$path)->assertNotFound();
    }
})->with('platform monitoring routes');

it('sends guests on the central host to the sign-in page', function (string $method, string $path): void {
    $this->json($method, 'http://localhost'.$path)->assertUnauthorized();

    if ($method === 'get') {
        $this->get('http://localhost'.$path)->assertRedirect('http://localhost/masuk');
    }
})->with('platform monitoring routes');

it('opens Horizon for a Platform Admin on the central host', function (): void {
    $this->actingAs(PlatformUser::factory()->twoFactor()->create(), 'platform')
        ->get('http://localhost/horizon')
        ->assertOk();
});

it('tags a school host\'s error report with that school only and stores nothing in a school database', function (): void {
    $transport = new class implements TransportInterface
    {
        /** @var list<Event> */
        public array $events = [];

        public function send(Event $event): Result
        {
            $this->events[] = $event;

            return new Result(ResultStatus::success(), $event);
        }

        public function close(?int $timeout = null): Result
        {
            return new Result(ResultStatus::success());
        }
    };
    $this->app->when(BrowserErrorReporter::class)->needs(TransportInterface::class)->give(fn (): TransportInterface => $transport);
    config(['monitoring.browser_dsn' => 'https://public@sentry.contoh.id/2']);
    RateLimiter::clear(md5('browser-errors'.'browser-errors|b.test|127.0.0.1'));

    $schoolA = school('a');
    $schoolB = school('b');
    School::forgetCurrent();

    $rows = static fn (School $school): int => $school->execute(static function (): int {
        $connection = DB::connection('tenant');
        $total = 0;

        foreach ($connection->table('pg_tables')->where('schemaname', 'public')->pluck('tablename') as $table) {
            $total += $connection->table((string) $table)->count();
        }

        return $total;
    });
    $before = [$rows($schoolA), $rows($schoolB)];

    $this->postJson('http://b.test/errors', ['message' => 'TypeError: x', 'url' => '/pendaftaran'])->assertNoContent();

    expect($transport->events)->toHaveCount(1)
        ->and($transport->events[0]->getTags()['school'] ?? null)->toBe((string) $schoolB->id)
        ->and([$rows($schoolA), $rows($schoolB)])->toBe($before)
        ->and(School::current())->toBeNull();
});
