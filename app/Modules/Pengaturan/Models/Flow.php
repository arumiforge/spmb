<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Models;

use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Database\Factories\FlowFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * A flow as data (D-228): the ordered stages an applicant passes, each with a switch and options (shape in
 * App\Modules\Pengaturan\Forms\StandardFlow). Read it through StandardFlow::current(), which falls back to the
 * standard flow when the school saved none.
 *
 * @property int $id
 * @property string $key
 * @property array<string, mixed> $definition
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Connection('tenant')]
#[Table(name: 'flows')]
#[Fillable(['key', 'definition'])]
#[UseFactory(FlowFactory::class)]
final class Flow extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<FlowFactory> */
    use HasFactory;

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
            'definition' => 'array',
        ];
    }
}
