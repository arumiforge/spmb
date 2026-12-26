<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Models;

use App\Modules\Asisten\Enums\AnswerKind;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * One question of a visitor, with long numbers and e-mail addresses masked (D-110). No IP and no visitor key.
 *
 * @property int $id
 * @property string $question
 * @property string $question_key
 * @property string $locale
 * @property AnswerKind $answered_by
 * @property int|null $site_qna_item_id
 * @property string|null $choice_id
 * @property string|null $connection_name
 * @property int|null $tokens_in
 * @property int|null $tokens_out
 * @property Carbon $created_at
 */
#[Connection('tenant')]
#[Table(name: 'asisten_questions')]
#[Fillable(['question', 'question_key', 'locale', 'answered_by', 'site_qna_item_id', 'choice_id', 'connection_name', 'tokens_in', 'tokens_out', 'created_at'])]
final class AsistenQuestion extends Model
{
    public const null UPDATED_AT = null;

    #[Override]
    protected function casts(): array
    {
        return ['answered_by' => AnswerKind::class, 'tokens_in' => 'integer', 'tokens_out' => 'integer'];
    }
}
