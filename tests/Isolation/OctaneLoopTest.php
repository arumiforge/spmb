<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Tenancy\Models\IsolationProbe;
use App\Tenancy\Tasks\PrefixCacheTask;
use App\Tenancy\Tasks\PrefixStorageTask;
use App\Tenancy\Tasks\SwitchSchoolDatabaseTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Laravel\Octane\Events\RequestTerminated;
use Symfony\Component\HttpFoundation\Response;

/**
 * One application instance serves A, then B, then A (like one Octane worker) and nothing carries over.
 */
it('serves school A, then B, then A in one application without leaking state', function (): void {
    $a = school('a');
    IsolationProbe::query()->create(['label' => 'a1']);

    $b = school('b');
    IsolationProbe::query()->create(['label' => 'b1']);
    IsolationProbe::query()->create(['label' => 'b2']);

    School::forgetCurrent();
    $centralPrefix = Cache::getPrefix();

    $expectations = [
        [$a, 1],
        [$b, 2],
        [$a, 1],
        [$b, 2],
    ];

    foreach ($expectations as [$school, $probes]) {
        /** @var School $school */
        $this->get('http://'.$school->slug.'.test/_probe')
            ->assertOk()
            ->assertExactJson([
                'school' => $school->slug,
                'probes' => $probes,
                'database' => $school->database_name,
                'cache_prefix' => $school->id.':',
                'storage_root' => PrefixStorageTask::schoolRoot($school->id),
            ]);

        // After the response, the worker is back to central state.
        expect(School::current())->toBeNull()
            ->and(SwitchSchoolDatabaseTask::currentDatabase())->toBeNull()
            ->and(Cache::getPrefix())->toBe($centralPrefix)
            ->and(Storage::disk('school')->path(''))->not->toContain($school->id);
    }

    $this->get('http://localhost/_probe')->assertNotFound();
});

it('forgets the current school when Octane finishes a request', function (): void {
    $centralPrefix = Cache::getPrefix();
    school('a');

    event(new RequestTerminated(app(), app(), Request::create('http://a.test/'), new Response));

    expect(School::current())->toBeNull()
        ->and(SwitchSchoolDatabaseTask::currentDatabase())->toBeNull()
        ->and(Cache::getPrefix())->toBe($centralPrefix)
        ->and($centralPrefix)->toStartWith(PrefixCacheTask::CENTRAL_PREFIX);
});
