<?php

declare(strict_types=1);

namespace App\Modules\Tes\Models;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\ResultStatus;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One applicant's test totals (D-123, D-155; data dictionary C.6), computed by App\Modules\Tes\Scores\ScoreSummaries,
 * and the committee's own note (`recommendation`, written by ScoreApproval). Never decides admission.
 *
 * @property int $id
 * @property int $registration_id
 * @property string|null $total
 * @property string|null $weighted_total
 * @property string|null $recommendation
 * @property ResultStatus $status
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Registration $registration
 */
#[Connection('tenant')]
#[Table(name: 'test_summaries')]
#[Fillable(['registration_id', 'total', 'weighted_total', 'recommendation', 'status', 'published_at'])]
final class TestSummary extends Model
{
    /** @var array<string, mixed> */
    #[Override]
    protected $attributes = ['status' => 'draft'];

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'registration_id' => 'integer',
            'total' => 'decimal:2',
            'weighted_total' => 'decimal:2',
            'status' => ResultStatus::class,
            'published_at' => 'datetime',
        ];
    }
}
