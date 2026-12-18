<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Audit\Listeners\RecordSettingChange;
use App\Platform\Settings\Events\SettingChanged;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Queue;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Wiring of the platform audit component (D-184): the actor resolver and request context (scoped, Octane-safe), the
 * actor carried by queued jobs, the request context of routed requests and the settings listener. Callbacks resolve
 * through app() so Octane's per-request application is used.
 */
final class AuditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(RequestContext::class);
        $this->app->scoped(ActorResolver::class);
        $this->app->alias(ActorResolver::class, AuditActorResolver::class);
    }

    public function boot(): void
    {
        Event::listen(SettingChanged::class, RecordSettingChange::class);

        Event::listen(RouteMatched::class, static function (RouteMatched $event): void {
            resolve(RequestContext::class)->capture($event->request);
        });

        Event::listen(CommandStarting::class, static function (CommandStarting $event): void {
            resolve(ActorResolver::class)->commandStarted($event->command);
        });

        Event::listen(CommandFinished::class, static function (): void {
            resolve(ActorResolver::class)->commandFinished();
        });

        Queue::createPayloadUsing(static fn (): array => resolve(ActorResolver::class)->payload());

        Event::listen(JobProcessing::class, static function (JobProcessing $event): void {
            resolve(ActorResolver::class)->jobStarted($event->job);
        });

        Event::listen(
            [JobProcessed::class, JobExceptionOccurred::class, JobFailed::class],
            static function (JobProcessed|JobExceptionOccurred|JobFailed $event): void {
                resolve(ActorResolver::class)->jobEnded($event->job);
            },
        );
    }
}
