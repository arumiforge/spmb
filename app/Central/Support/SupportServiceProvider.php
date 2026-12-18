<?php

declare(strict_types=1);

namespace App\Central\Support;

use App\Central\Models\School;
use App\Central\Support\Http\EnsureSupportSession;
use App\Central\Support\Models\SupportSession;
use App\Models\User;
use Illuminate\Auth\Events\Logout;
use Illuminate\Contracts\Http\Kernel as HttpKernelContract;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Support access (D-209): the routes in routes.php, EnsureSupportSession on every `web` request, and the sign-out
 * of a support user ending its support session (`signed_out`).
 */
final class SupportServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Through the HTTP kernel: it copies its groups to the router whenever it syncs, so a group changed only on
        // the router would be lost.
        $kernel = $this->app->make(HttpKernelContract::class);

        if ($kernel instanceof HttpKernel) {
            $kernel->appendMiddlewareToGroup('web', EnsureSupportSession::class);
        }

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }

        Event::listen(Logout::class, static function (Logout $event): void {
            self::endOnSignOut($event);
        });
    }

    private static function endOnSignOut(Logout $event): void
    {
        $school = School::current();
        $id = SupportSessionMarker::current();

        if (! $school instanceof School || $id === null || ! $event->user instanceof User || ! $event->user->isSupportUser()) {
            return;
        }

        $session = SupportSession::query()->where('school_id', $school->id)->whereKey($id)->first();

        if ($session instanceof SupportSession) {
            resolve(SupportAccess::class)->endSession($session, SupportSessionEndReason::SignedOut);
        }

        if (request()->hasSession()) {
            SupportSessionMarker::forget(request()->session());
        }
    }
}
