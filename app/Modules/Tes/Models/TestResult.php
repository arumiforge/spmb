<?php

declare(strict_types=1);

namespace App\Modules\Tes\Models;

use App\Models\User;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\ResultStatus;
use Database\Factories\TestResultFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * One applicant's value for one test component (D-123, D-155; data dictionary C.6). Written only by
 * App\Modules\Tes\Scores\ScoreEntry and ScoreApproval, which add a TestResultVersion for every write and one event per
 * applicant on the registration (`score_entered`, `score_approved`, `score_reopened`) instead of generic row changes.
 * `note` belongs to the applicant and is the same on all their results.
 *
 * @property int $id
 * @property int $registration_id
 * @property int $component_id
 * @property int|null $session_id
 * @property string|null $score
 * @property string|null $grade
 * @property string|null $note
 * @property ResultStatus $status
 * @property int $version
 * @property int|null $entered_by
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Registration $registration
 * @property-read TestComponent $component
 */
#[Connection('tenant')]
#[Table(name: 'test_results')]
#[Fillable([
    'registration_id', 'component_id', 'session_id', 'score', 'grade', 'note', 'status', 'version', 'entered_by',
    'approved_by', 'approved_at', 'published_at',
])]
#[UseFactory(TestResultFactory::class)]
final class TestResult extends Model
{
    /** @use HasFactory<TestResultFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    #[Override]
    protected $attributes = ['status' => 'draft', 'version' => 1];

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * @return BelongsTo<TestComponent, $this>
     */
    public function component(): BelongsTo
    {
        return $this->belongsTo(TestComponent::class, 'component_id');
    }

    /**
     * @return HasMany<TestResultVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(TestResultVersion::class)->orderBy('version');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function enterer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function hasValue(): bool
    {
        return $this->score !== null || $this->grade !== null;
    }

    /**
     * Results that hold a value (a draft may have been emptied again).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withValue(Builder $query): void
    {
        $query->where(static function (Builder $value): void {
            $value->whereNotNull('score')->orWhereNotNull('grade');
        });
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'registration_id' => 'integer',
            'component_id' => 'integer',
            'session_id' => 'integer',
            'score' => 'decimal:2',
            'status' => ResultStatus::class,
            'version' => 'integer',
            'entered_by' => 'integer',
            'approved_by' => 'integer',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
