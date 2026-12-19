<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Models;

use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * Page views and unique visitors of one day in the school's time zone (D-106, D-236). Totals only, no personal data;
 * not audited (counts, not school data anyone edits). Written only by App\Modules\Analitik\Jobs\FlushVisits.
 *
 * @property Carbon $date
 * @property int $page_views
 * @property int $visitors
 * @property Carbon|null $updated_at
 */
#[Connection('tenant')]
#[Table(name: 'analytics_daily', key: 'date', keyType: 'string', incrementing: false)]
#[Fillable(['date', 'page_views', 'visitors'])]
final class AnalyticsDay extends Model
{
    public const null CREATED_AT = null;

    #[Override]
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'page_views' => 'integer',
            'visitors' => 'integer',
        ];
    }
}
