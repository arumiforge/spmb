<?php

declare(strict_types=1);

namespace App\Platform\Audit\Contracts;

/**
 * Resolves the actor of the current change: the signed-in user of a web request, the actor carried by a queued job,
 * the console, or the system. Bound in the container by the audit module.
 */
interface AuditActorResolver
{
    public function current(): AuditActor;

    /**
     * Runs `$callback` with `$actor` as the current actor (queued jobs, presets, commands acting for someone).
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function actingAs(AuditActor $actor, callable $callback): mixed;
}
