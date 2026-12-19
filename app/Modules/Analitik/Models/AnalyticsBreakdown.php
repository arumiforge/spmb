<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Models;

use App\Modules\Analitik\Enums\BreakdownDimension;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * Page views of one day for one page path, referrer host, device type or language (D-106, D-236). Composite key
 * (date, dimension, value): read with query builders, written only by App\Modules\Analitik\Jobs\FlushVisits.
 *
 * @property Carbon $date
 * @property BreakdownDimension $dimension
 * @property string $value
 * @property int $views
 */
#[Connection('tenant')]
#[Table(name: 'analytics_daily_breakdowns', incrementing: false, timestamps: false)]
#[Fillable(['date', 'dimension', 'value', 'views'])]
final class AnalyticsBreakdown extends Model
{
    #[Override]
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'dimension' => BreakdownDimension::class,
            'views' => 'integer',
        ];
    }
}
