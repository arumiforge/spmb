<?php

declare(strict_types=1);

use App\Platform\Audit\ActorResolver;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Audit\RequestContext;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Audit\CreateAuditedApplicant;

function syncJob(array $payload): SyncJob
{
    return new SyncJob(app(), (string) json_encode($payload + ['uuid' => (string) Str::uuid(), 'job' => 'Uji', 'displayName' => 'UjiJob']), 'sync', 'default');
}

it('runs a sync job with the dispatching actor and keeps the actor afterwards', function (): void {
    school('a');
    $actor = AuditActor::user(5, 'Pak Budi');

    resolve(AuditActorResolver::class)->actingAs($actor, function () use ($actor): void {
        dispatch_sync(new CreateAuditedApplicant('Ahmad'));

        expect(resolve(AuditActorResolver::class)->current())->toBe($actor);
    });

    $log = AuditLog::query()->firstOrFail();
    expect($log->event)->toBe(AuditEvent::Created)
        ->and($log->actor_type)->toBe(AuditActorType::User)
        ->and($log->actor_id)->toBe('5')
        ->and($log->actor_name)->toBe('Pak Budi');
});

it('carries the actor and request id through a Valkey queue', function (): void {
    school('a');
    $requestId = resolve(RequestContext::class)->requestId();

    resolve(AuditActorResolver::class)->actingAs(AuditActor::user(9, 'Bu Ani'), function (): void {
        dispatch(new CreateAuditedApplicant('Siti'))->onConnection('redis')->onQueue('audit');
    });

    Artisan::call('queue:work', ['connection' => 'redis', '--queue' => 'audit', '--once' => true, '--stop-when-empty' => true]);

    school('a');
    $log = AuditLog::query()->firstOrFail();
    expect($log->actor_type)->toBe(AuditActorType::User)
        ->and($log->actor_id)->toBe('9')
        ->and($log->actor_name)->toBe('Bu Ani')
        ->and($log->request_id)->toBe($requestId);
});

it('adds the current actor and request id to every job payload', function (): void {
    Queue::fake();

    $payload = resolve(AuditActorResolver::class)->actingAs(
        AuditActor::system('impor'),
        fn (): array => resolve(ActorResolver::class)->payload(),
    );

    expect($payload[ActorResolver::PAYLOAD_KEY])->toBe(AuditActor::system('impor')->toArray())
        ->and($payload[ActorResolver::REQUEST_ID_PAYLOAD_KEY])->toBe(resolve(RequestContext::class)->requestId());
});

it('uses the system named after the job when a payload has no actor, and restores state when the job ends', function (): void {
    $resolver = resolve(ActorResolver::class);
    $context = resolve(RequestContext::class);
    $before = $context->requestId();

    $job = syncJob([ActorResolver::REQUEST_ID_PAYLOAD_KEY => 'req-job']);
    $resolver->jobStarted($job);

    expect($resolver->current())->toEqual(AuditActor::system('UjiJob'))
        ->and($context->requestId())->toBe('req-job');

    $resolver->jobEnded($job);
    $resolver->jobEnded($job);

    expect($resolver->current()->type)->toBe(AuditActorType::Console)
        ->and($context->requestId())->toBe($before);
});

it('drops an actingAs left open inside a job when the job ends', function (): void {
    $resolver = resolve(ActorResolver::class);
    $job = syncJob([ActorResolver::PAYLOAD_KEY => AuditActor::user(1)->toArray()]);

    $resolver->jobStarted($job);
    expect($resolver->current())->toEqual(AuditActor::user(1));

    $resolver->jobEnded($job);
    expect($resolver->current()->type)->toBe(AuditActorType::Console);
});
