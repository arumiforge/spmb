<?php

declare(strict_types=1);

namespace App\Central\Domains\Console;

use App\Central\Domains\DomainChecker;
use App\Central\Domains\Jobs\CheckDomain;
use App\Central\Models\Domain;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Checks every school domain (D-220): one CheckDomain job per domain on the `maintenance` queue, or inline with
 * `--sync`. Scheduled daily by DomainsServiceProvider.
 */
#[Description('Check DNS, tunnel, HTTPS and school proof of every school domain')]
#[Signature('spmb:domains:check {--sync : Check here instead of on the queue}')]
final class CheckDomainsCommand extends Command
{
    public function handle(DomainChecker $checker): int
    {
        $count = 0;

        Domain::query()->with('school')->orderBy('id')->each(function (Domain $domain) use ($checker, &$count): void {
            if ($this->option('sync') === true) {
                $check = $checker->check($domain);
                $this->line(sprintf('%s %s', $check->ok ? '[ok]' : '[!!]', $domain->host));
            } else {
                dispatch(new CheckDomain($domain->id));
            }

            $count++;
        });

        $this->info($this->option('sync') === true ? "{$count} domain(s) checked." : "{$count} domain check(s) queued.");

        return self::SUCCESS;
    }
}
