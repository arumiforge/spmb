<?php

declare(strict_types=1);

namespace App\Modules\Situs\Models;

use App\Modules\Pengaturan\Models\Concerns\TranslatesColumns;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Database\Factories\SiteNewsItemFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Override;

/**
 * One message of the news ticker (D-103, D-235): short text, optional link, optional date window (school days,
 * inclusive). Shown while `site.ticker.enabled` is on. Edited in R16 (audited).
 *
 * @property int $id
 * @property string $text
 * @property string|null $text_en
 * @property string|null $text_ar
 * @property string|null $url
 * @property Carbon|null $starts_on
 * @property Carbon|null $ends_on
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Connection('tenant')]
#[Table(name: 'site_news_items')]
#[Fillable(['text', 'text_en', 'text_ar', 'url', 'starts_on', 'ends_on', 'sort_order', 'is_active'])]
#[UseFactory(SiteNewsItemFactory::class)]
final class SiteNewsItem extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<SiteNewsItemFactory> */
    use HasFactory;

    use SoftDeletes;
    use TranslatesColumns;

    public function auditSensitiveAttributes(): array
    {
        return [];
    }

    public function auditExcludedAttributes(): array
    {
        return [];
    }

    /**
     * Active items whose window contains `$today` (Y-m-d in the school's time zone), in ticker order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function showingOn(Builder $query, string $today): void
    {
        $query->where('is_active', true)
            ->where(static fn (Builder $q) => $q->whereNull('starts_on')->orWhere('starts_on', '<=', $today))
            ->where(static fn (Builder $q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $today))
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
