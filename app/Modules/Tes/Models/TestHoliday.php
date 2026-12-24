<?php

declare(strict_types=1);

namespace App\Modules\Tes\Models;

use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Carbon\CarbonInterface;
use Database\Factories\TestHolidayFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * A day without placement tests (D-059; data dictionary C.6): no session is generated or filled on it. Audited.
 *
 * @property int $id
 * @property Carbon $date
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Connection('tenant')]
#[Table(name: 'test_holidays')]
#[Fillable(['date', 'note'])]
#[UseFactory(TestHolidayFactory::class)]
final class TestHoliday extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<TestHolidayFactory> */
    use HasFactory;

    /** Whether the date (`Y-m-d` or a date value) is a test holiday. */
    public static function covers(CarbonInterface|string $date): bool
    {
        $day = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return self::query()->whereDate('date', $day)->exists();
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
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }
}
