<?php

declare(strict_types=1);

namespace App\Central\Billing;

use App\Central\Billing\Access\SubscriptionGate;
use App\Central\Billing\Access\SubscriptionRegistrationGate;
use App\Central\Billing\Events\SubscriptionStatusChanged;
use App\Central\Billing\Lifecycle\TickSubscriptionsCommand;
use App\Central\Billing\Notifications\WhatsApp\FakeWhatsApp;
use App\Central\Billing\Reminders\QueueStatusReminder;
use App\Central\Billing\Reminders\RemindSubscriptionsCommand;
use App\Central\Billing\School\LanggananModule;
use App\Modules\Pendaftaran\Contracts\RegistrationGate;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Http\Kernel as HttpKernelContract;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Plans, subscriptions, invoices, payments and reminders (R9, D-230…D-234).
 *
 * - Platform pages: every file in Routes/ (one per area, each with its own central-host loop via PlatformRoutes).
 * - School side: the core module `langganan` (School\LanggananModule), whose routes are in School/Routes/.
 * - The daily lifecycle tick and reminders on the central scheduler, and the subscription gate on school hosts,
 *   are added below by their areas (one marked block each).
 */
final class BillingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(LanggananModule::class);

        // The public form's subscription check (D-232, D-240); replaces Pendaftaran's always-allowed default.
        $this->app->bind(RegistrationGate::class, SubscriptionRegistrationGate::class);
    }

    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            foreach (glob(__DIR__.'/Routes/*.php') ?: [] as $file) {
                $this->loadRoutesFrom($file);
            }
        }

        // R9 lifecycle (a2): commands and schedule
        if ($this->app->runningInConsole()) {
            $this->commands([TickSubscriptionsCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(TickSubscriptionsCommand::class)
                ->name('spmb:subscriptions:tick')
                ->dailyAt('00:15')
                ->onOneServer()
                ->withoutOverlapping();
        });

        // R9 lifecycle end

        // R9 gate (a3): the subscription gate on school hosts
        // Through the HTTP kernel (as SupportServiceProvider): a group changed only on the router would be lost.
        $httpKernel = $this->app->make(HttpKernelContract::class);

        if ($httpKernel instanceof HttpKernel) {
            $httpKernel->appendMiddlewareToGroup('web', SubscriptionGate::class);
        }
        // R9 gate end

        // R9 reminders (b3): the daily reminder command after the tick, the status-change listener, WhatsApp fake
        if ($this->app->runningInConsole()) {
            $this->commands([RemindSubscriptionsCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(RemindSubscriptionsCommand::class)
                ->name('spmb:subscriptions:remind')
                ->dailyAt('07:05')
                ->onOneServer()
                ->withoutOverlapping();
        });

        Event::listen(SubscriptionStatusChanged::class, QueueStatusReminder::class);

        // Scoped: the fake's messages live for one request or job only (Octane, queue workers).
        $this->app->scopedIf(FakeWhatsApp::class);
        // R9 reminders end
    }
}
