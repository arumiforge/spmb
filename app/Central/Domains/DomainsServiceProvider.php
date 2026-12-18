<?php

declare(strict_types=1);

namespace App\Central\Domains;

use App\Central\Domains\Cloudflare\CloudflareClient;
use App\Central\Domains\Cloudflare\CloudflareConfig;
use App\Central\Domains\Cloudflare\FakeCloudflareClient;
use App\Central\Domains\Cloudflare\HttpCloudflareClient;
use App\Central\Domains\Console\CheckDomainsCommand;
use App\Central\Domains\Dns\DnsResolver;
use App\Central\Domains\Dns\FakeDnsResolver;
use App\Central\Domains\Dns\SystemDnsResolver;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\ServiceProvider;

/**
 * School domains on the central panel (D-166, D-220): the checklist, the Cloudflare automation, the daily check
 * and the proof route on school hosts. With `services.cloudflare.fake` (local and testing only) the Cloudflare
 * client and the DNS resolver are in-memory fakes, for browser tests.
 */
final class DomainsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $fake = CloudflareConfig::fakeEnabled($this->app->make(Config::class), (string) $this->app->environment());

        if ($fake) {
            $this->app->singleton(CloudflareClient::class, FakeCloudflareClient::class);
            $this->app->singleton(DnsResolver::class, FakeDnsResolver::class);
        } else {
            $this->app->bind(CloudflareClient::class, HttpCloudflareClient::class);
            $this->app->bind(DnsResolver::class, SystemDnsResolver::class);
        }
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([CheckDomainsCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(CheckDomainsCommand::class)
                ->name('spmb:domains:check')
                ->dailyAt('03:17')
                ->onOneServer()
                ->withoutOverlapping();
        });

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
