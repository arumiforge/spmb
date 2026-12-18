<?php

declare(strict_types=1);

namespace App\Central\Billing\Lifecycle;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The daily subscription tick (D-231): one TickSubscription job per school with a subscription that is not archived,
 * or inline with `--sync`; `--school=<slug>` for one school. Scheduled daily by BillingServiceProvider.
 */
#[Description('Move lapsed subscriptions along grace, read-only, suspended and archived')]
#[Signature('spmb:subscriptions:tick {--sync : Run here instead of on the queue} {--school= : Only the school with this slug}')]
final class TickSubscriptionsCommand extends Command
{
    public function handle(SchoolTick $tick): int
    {
        $slug = $this->option('school');
        $slug = is_string($slug) && $slug !== '' ? $slug : null;
        $sync = $this->option('sync') === true;
        $ids = SchoolTick::schoolIds($slug);

        if ($slug !== null && $ids === []) {
            $this->error("No school '{$slug}' with a subscription to tick.");

            return self::FAILURE;
        }

        foreach ($ids as $id) {
            if ($sync) {
                $moved = $tick->run($id);
                $this->line(sprintf('%s %s', $id, $moved === [] ? '-' : implode(' > ', array_map(static fn ($status): string => $status->value, $moved))));
            } else {
                dispatch(new TickSubscription($id));
            }
        }

        $count = count($ids);
        $this->info($sync ? "{$count} subscription(s) ticked." : "{$count} subscription tick(s) queued.");

        return self::SUCCESS;
    }
}
