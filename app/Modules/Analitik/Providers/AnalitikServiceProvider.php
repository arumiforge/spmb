<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Providers;

use App\Platform\Modules\ModuleServiceProvider;
use App\Platform\Permissions\PermissionRegistry;

/**
 * Analitik (rewrite plan §13 R10; D-106, D-149, D-236): counts page views and unique visitors of the public pages per
 * day without personal data (no IP stored, no tracking cookie; a daily salted hash lives only in Valkey for the
 * day), skips bots and signed-in staff, and writes the totals to the school's aggregate tables (analytics_daily,
 * analytics_daily_breakdowns) in batches through a queued job. The footer counter reads those totals while
 * `analytics.footer_counter` is on. The admin pages are R16.
 */
final class AnalitikServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'analitik';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Statistik pengunjung';
    }

    public function permissions(): array
    {
        return ['analitik.view' => resolve(PermissionRegistry::class)->label('analitik.view')];
    }
}
