<?php

declare(strict_types=1);

namespace App\Modules\Tes\Models;

use App\Models\User;
use App\Modules\Pendaftaran\Models\Concerns\AppendOnlyRows;
use App\Modules\Tes\Enums\ResultStatus;
use App\Platform\Audit\Models\AppendOnlyBuilder;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One state a test result has had (D-123, D-155; data dictionary C.6), append-only.
 *
 * @property int $id
 * @property int $test_result_id
 * @property int $version
 * @property string|null $score
 * @property string|null $grade
 * @property ResultStatus $status
 * @property string|null $note
 * @property string|null $reason
 * @property int|null $changed_by
 * @property Carbon $created_at
 * @property-read TestResult $result
 */
#[Connection('tenant')]
#[Table(name: 'test_result_versions')]
#[Fillable(['test_result_id', 'version', 'score', 'grade', 'status', 'note', 'reason', 'changed_by'])]
#[UseEloquentBuilder(AppendOnlyBuilder::class)]
final class TestResultVersion extends Model
{
    use AppendOnlyRows;

    public const null UPDATED_AT = null;

    /** Copies the result as it is now. */
    public static function record(TestResult $result, int $by, ?string $reason = null): self
    {
        return self::query()->create([
            'test_result_id' => $result->id,
            'version' => $result->version,
            'score' => $result->score,
            'grade' => $result->grade,
            'status' => $result->status,
            'note' => $result->note,
            'reason' => $reason,
            'changed_by' => $by,
        ]);
    }

    /**
     * @return BelongsTo<TestResult, $this>
     */
    public function result(): BelongsTo
    {
        return $this->belongsTo(TestResult::class, 'test_result_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'test_result_id' => 'integer',
            'version' => 'integer',
            'score' => 'decimal:2',
            'status' => ResultStatus::class,
            'changed_by' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
