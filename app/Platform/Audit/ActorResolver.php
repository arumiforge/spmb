<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Contracts\ProvidesAuditActor;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Database\Eloquent\Model;

/**
 * The actor of the current change (D-184), bound scoped (Octane, queue workers). In order:
 *  1. an actor set with actingAs() (innermost first) or carried by the queued job being processed,
 *  2. the signed-in user of the default guard (ProvidesAuditActor decides, e.g. a platform user; else a user),
 *  3. a routed web request without a user: the system actor named "guest" (applicants have no account, D-008),
 *  4. the console, named after the running command when known,
 *  5. the system.
 *
 * Queued jobs: the audit service provider adds the current actor to every job payload (PAYLOAD_KEY) and calls
 * jobStarted()/jobEnded() around processing, so a job writes with the actor that dispatched it.
 */
final class ActorResolver implements AuditActorResolver
{
    public const string PAYLOAD_KEY = 'spmbAuditActor';

    public const string REQUEST_ID_PAYLOAD_KEY = 'spmbAuditRequestId';

    /** @var list<AuditActor> */
    private array $stack = [];

    /** @var list<array{job: string, depth: int, requestId: string|null}> */
    private array $jobs = [];

    /** @var list<string|null> */
    private array $commands = [];

    public function __construct(
        private readonly Application $app,
        private readonly AuthFactory $auth,
        private readonly RequestContext $request,
    ) {}

    public function current(): AuditActor
    {
        if ($this->stack !== []) {
            return array_last($this->stack);
        }

        $user = $this->auth->guard()->user();

        if ($user !== null) {
            return $this->actorFor($user);
        }

        if ($this->request->isHttp()) {
            return AuditActor::system('guest');
        }

        if ($this->app->runningInConsole()) {
            return AuditActor::console($this->commands === [] ? null : array_last($this->commands));
        }

        return AuditActor::system();
    }

    public function actingAs(AuditActor $actor, callable $callback): mixed
    {
        $depth = count($this->stack);
        $this->stack[] = $actor;

        try {
            return $callback();
        } finally {
            $this->stack = array_slice($this->stack, 0, $depth);
        }
    }

    public function commandStarted(?string $command): void
    {
        $this->commands[] = $command;
    }

    public function commandFinished(): void
    {
        array_pop($this->commands);
    }

    /**
     * @return array<string, mixed> entries added to a queued job's payload
     */
    public function payload(): array
    {
        return [
            self::PAYLOAD_KEY => $this->current()->toArray(),
            self::REQUEST_ID_PAYLOAD_KEY => $this->request->requestId(),
        ];
    }

    /**
     * A queued job starts: its dispatching actor (or the system, for a payload without one) becomes current.
     */
    public function jobStarted(Job $job): void
    {
        $payload = $job->payload();
        $actor = $payload[self::PAYLOAD_KEY] ?? null;
        $requestId = $payload[self::REQUEST_ID_PAYLOAD_KEY] ?? null;

        $this->jobs[] = [
            'job' => $this->jobKey($job),
            'depth' => count($this->stack),
            'requestId' => $this->request->useRequestId(is_string($requestId) ? $requestId : null),
        ];

        $this->stack[] = $this->payloadActor($actor) ?? AuditActor::system($job->resolveName());
    }

    /**
     * The actor stored in a job payload, or null when the payload has none or it is not a valid actor.
     */
    private function payloadActor(mixed $value): ?AuditActor
    {
        if (! is_array($value) || ! is_string($value['type'] ?? null) || AuditActorType::tryFrom($value['type']) === null) {
            return null;
        }

        $data = [];
        foreach ($value as $key => $item) {
            if (is_string($key)) {
                $data[$key] = $item;
            }
        }

        return AuditActor::fromArray($data);
    }

    /**
     * A queued job ended (processed, failed or released after an exception). Safe to call more than once.
     */
    public function jobEnded(Job $job): void
    {
        $key = $this->jobKey($job);

        for ($index = count($this->jobs) - 1; $index >= 0; $index--) {
            if ($this->jobs[$index]['job'] !== $key) {
                continue;
            }

            $frame = $this->jobs[$index];
            $this->stack = array_slice($this->stack, 0, $frame['depth']);
            $this->request->restoreRequestId($frame['requestId']);
            $this->jobs = array_slice($this->jobs, 0, $index);

            return;
        }
    }

    private function actorFor(Authenticatable $user): AuditActor
    {
        if ($user instanceof ProvidesAuditActor) {
            return $user->auditActor();
        }

        $id = $user->getAuthIdentifier();
        $name = $user instanceof Model ? $user->getAttribute('name') : null;

        return AuditActor::user(
            is_int($id) || is_string($id) ? $id : '',
            is_string($name) ? $name : null,
        );
    }

    private function jobKey(Job $job): string
    {
        $uuid = $job->uuid();

        return is_string($uuid) && $uuid !== '' ? $uuid : spl_object_hash($job);
    }
}
