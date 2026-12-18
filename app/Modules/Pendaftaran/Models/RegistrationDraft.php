<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Models;

use App\Modules\Berkas\Models\UploadDraft;
use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\FormDefinition;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A public form being filled (D-241). The random token lives only in the applicant's session; the row keeps its
 * SHA-256 (`token_hash`, hidden). `data` holds the step answers as encrypted JSON, because drafts hold NIK. Not
 * audited: a draft is not applicant data until submit moves it into the registration tables.
 *
 * @property int $id
 * @property string $token_hash
 * @property int $academic_year_id
 * @property int|null $wave_id
 * @property int|null $class_type_id
 * @property int|null $form_definition_id
 * @property RegistrationMethod|null $method
 * @property string $locale
 * @property string|null $current_step
 * @property array<string, mixed>|null $data
 * @property Carbon $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AcademicYear $academicYear
 * @property-read RegistrationWave|null $wave
 * @property-read ClassType|null $classType
 * @property-read FormDefinition|null $formDefinition
 */
#[Connection('tenant')]
#[Table(name: 'registration_drafts')]
#[Fillable([
    'token_hash', 'academic_year_id', 'wave_id', 'class_type_id', 'form_definition_id', 'method', 'locale',
    'current_step', 'data', 'expires_at',
])]
#[Hidden(['token_hash', 'data'])]
final class RegistrationDraft extends Model
{
    /**
     * SHA-256 of a draft token, as stored in `token_hash`.
     */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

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
     * @return BelongsTo<ClassType, $this>
     */
    public function classType(): BelongsTo
    {
        return $this->belongsTo(ClassType::class);
    }

    /**
     * @return BelongsTo<FormDefinition, $this>
     */
    public function formDefinition(): BelongsTo
    {
        return $this->belongsTo(FormDefinition::class);
    }

    /**
     * @return HasMany<UploadDraft, $this>
     */
    public function uploads(): HasMany
    {
        return $this->hasMany(UploadDraft::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'academic_year_id' => 'integer',
            'wave_id' => 'integer',
            'class_type_id' => 'integer',
            'form_definition_id' => 'integer',
            'method' => RegistrationMethod::class,
            'data' => 'encrypted:array',
            'expires_at' => 'datetime',
        ];
    }
}
