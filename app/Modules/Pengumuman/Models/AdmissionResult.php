<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Models;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use Database\Factories\AdmissionResultFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The selection result of one applicant (D-156; data dictionary C.7). Written only by the services in
 * App\Modules\Pengumuman\Results, which record every step on the registration in the audit log; so the model itself is
 * not Auditable. The applicant sees it only through a visible announcement (Applicant\ApplicantResult).
 *
 * @property int $id
 * @property int $registration_id
 * @property int|null $announcement_id
 * @property int $outcome_id
 * @property int|null $class_type_id
 * @property string|null $note shown to the applicant with the result
 * @property PublicationStatus $status
 * @property int|null $decided_by
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Registration $registration
 * @property-read Announcement|null $announcement
 * @property-read ResultOutcome $outcome
 * @property-read ClassType|null $classType
 */
#[Connection('tenant')]
#[Table(name: 'admission_results')]
#[Fillable(['registration_id', 'announcement_id', 'outcome_id', 'class_type_id', 'note', 'status', 'decided_by', 'approved_by', 'approved_at', 'published_at'])]
#[UseFactory(AdmissionResultFactory::class)]
final class AdmissionResult extends Model
{
    /** @use HasFactory<AdmissionResultFactory> */
    use HasFactory;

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
     * @return BelongsTo<Announcement, $this>
     */
    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    /**
     * @return BelongsTo<ResultOutcome, $this>
     */
    public function outcome(): BelongsTo
    {
        return $this->belongsTo(ResultOutcome::class, 'outcome_id');
    }

    /**
     * @return BelongsTo<ClassType, $this>
     */
    public function classType(): BelongsTo
    {
        return $this->belongsTo(ClassType::class)->withTrashed();
    }

    /** Whether the applicant can see it now: not a draft and attached to an announcement the public can read. */
    public function isShown(): bool
    {
        return $this->status !== PublicationStatus::Draft && $this->announcement?->isVisible() === true;
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'registration_id' => 'integer',
            'announcement_id' => 'integer',
            'outcome_id' => 'integer',
            'class_type_id' => 'integer',
            'status' => PublicationStatus::class,
            'decided_by' => 'integer',
            'approved_by' => 'integer',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
