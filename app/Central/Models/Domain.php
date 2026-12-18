<?php

declare(strict_types=1);

namespace App\Central\Models;

use App\Central\Domains\Models\DomainCheck;
use App\Enums\DomainStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

/**
 * A host name that resolves to a school (central database, D-166).
 *
 * @property int $id
 * @property string $school_id
 * @property string $host
 * @property bool $is_primary
 * @property DomainStatus $status result of the last status check (D-220)
 * @property CarbonImmutable|null $checked_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read School $school
 * @property-read Collection<int, DomainCheck> $checks
 */
#[Connection('central')]
#[Fillable(['school_id', 'host', 'is_primary', 'status', 'checked_at'])]
#[Table(name: 'domains')]
class Domain extends Model
{
    /**
     * @var array<string, mixed>
     */
    #[Override]
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Host names are compared lower case and without a trailing dot.
     */
    public static function normalizeHost(string $host): string
    {
        return rtrim(mb_strtolower(trim($host)), '.');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'status' => DomainStatus::class,
            'checked_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return Attribute<string, string>
     */
    protected function host(): Attribute
    {
        return Attribute::make(set: static fn (string $value): string => self::normalizeHost($value));
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Checklist runs, newest first (D-220).
     *
     * @return HasMany<DomainCheck, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(DomainCheck::class)->latest('checked_at')->latest('id');
    }
}
