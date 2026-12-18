<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Models;

use App\Models\User;
use App\Modules\Pengaturan\Enums\FormStatus;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Database\Factories\FormDefinitionFactory;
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
 * One version of the applicant form (D-228): steps → sections → fields as jsonb (shape in
 * App\Modules\Pengaturan\Forms\FormDefinitionValidator). Change it through the form actions (SaveFormDraft,
 * PublishForm, DiscardFormDraft), which keep one draft and at most one published version.
 *
 * @property int $id
 * @property int $version
 * @property FormStatus $status
 * @property array<string, mixed> $definition
 * @property Carbon|null $published_at
 * @property int|null $published_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $publisher
 */
#[Connection('tenant')]
#[Table(name: 'form_definitions')]
#[Fillable(['version', 'status', 'definition', 'published_at', 'published_by'])]
#[UseFactory(FormDefinitionFactory::class)]
final class FormDefinition extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<FormDefinitionFactory> */
    use HasFactory;

    public static function published(): ?self
    {
        return self::query()->where('status', FormStatus::Published)->first();
    }

    public static function draft(): ?self
    {
        return self::query()->where('status', FormStatus::Draft)->first();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function auditSensitiveAttributes(): array
    {
        return [];
    }

    public function auditExcludedAttributes(): array
    {
        return [];
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => FormStatus::class,
            'definition' => 'array',
            'published_at' => 'datetime',
            'published_by' => 'integer',
        ];
    }
}
