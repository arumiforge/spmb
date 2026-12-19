<?php

declare(strict_types=1);

namespace App\Modules\Situs\Models;

use App\Modules\Pengaturan\Models\Concerns\TranslatesColumns;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Database\Factories\SiteQnaItemFactory;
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
 * A question and answer of the public "Tanya jawab" page (D-072, D-235), grouped by `topic`. Read with
 * `translated('question')` and friends (English and Arabic fall back to Indonesian). Edited in R16 (audited).
 *
 * @property int $id
 * @property string $topic
 * @property string|null $topic_en
 * @property string|null $topic_ar
 * @property string $question
 * @property string|null $question_en
 * @property string|null $question_ar
 * @property string $answer
 * @property string|null $answer_en
 * @property string|null $answer_ar
 * @property int $sort_order
 * @property bool $is_published
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Connection('tenant')]
#[Table(name: 'site_qna_items')]
#[Fillable(['topic', 'topic_en', 'topic_ar', 'question', 'question_en', 'question_ar', 'answer', 'answer_en', 'answer_ar', 'sort_order', 'is_published'])]
#[UseFactory(SiteQnaItemFactory::class)]
final class SiteQnaItem extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<SiteQnaItemFactory> */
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
     * Published items in the page order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }
}
