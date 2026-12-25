<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Models;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengumuman\Enums\AnnouncementKind;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use App\Support\Casts\Translations;
use Database\Factories\AnnouncementFactory;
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
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Override;

/**
 * An announcement of the school (D-156; data dictionary C.7). Everything goes through
 * App\Modules\Pengumuman\Announcements\Announcements. Audited: its text by Eloquent, its steps by explicit events.
 *
 * Whether the public can read it is one rule, checked when it is read: approved or published, and `publish_at` passed.
 * Use visible() in queries and isVisible() on a loaded row; never compare the status alone.
 *
 * @property int $id
 * @property int $academic_year_id
 * @property int|null $wave_id
 * @property AnnouncementKind $kind
 * @property string $slug
 * @property array{id: string, en?: string|null, ar?: string|null} $title
 * @property array{id: string, en?: string|null, ar?: string|null} $body Markdown
 * @property PublicationStatus $status
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $publish_at
 * @property Carbon|null $published_at the first time it was public; kept when it goes back to draft
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read RegistrationWave|null $wave
 */
#[Connection('tenant')]
#[Table(name: 'announcements')]
#[Fillable(['academic_year_id', 'wave_id', 'kind', 'slug', 'title', 'body', 'status', 'approved_by', 'approved_at', 'publish_at', 'published_at', 'created_by'])]
#[UseFactory(AnnouncementFactory::class)]
final class Announcement extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory;

    use SoftDeletes;

    /** @var array<string, mixed> */
    #[Override]
    protected $attributes = ['kind' => 'general', 'status' => 'draft'];

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<RegistrationWave, $this>
     */
    public function wave(): BelongsTo
    {
        return $this->belongsTo(RegistrationWave::class, 'wave_id');
    }

    /**
     * @return HasMany<AdmissionResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(AdmissionResult::class, 'announcement_id');
    }

    public function isVisible(): bool
    {
        return $this->deleted_at === null && $this->status !== PublicationStatus::Draft && $this->publish_at?->lessThanOrEqualTo(now()) === true;
    }

    /** Someone may know its address, so the slug is fixed. */
    public function hasBeenPublic(): bool
    {
        return $this->published_at !== null || $this->isVisible();
    }

    public function auditSensitiveAttributes(): array
    {
        return [];
    }

    public function auditExcludedAttributes(): array
    {
        return [];
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('status', '!=', PublicationStatus::Draft)->where('publish_at', '<=', now());
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'academic_year_id' => 'integer',
            'wave_id' => 'integer',
            'kind' => AnnouncementKind::class,
            'title' => Translations::class,
            'body' => Translations::class,
            'status' => PublicationStatus::class,
            'approved_by' => 'integer',
            'approved_at' => 'datetime',
            'publish_at' => 'datetime',
            'published_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }
}
