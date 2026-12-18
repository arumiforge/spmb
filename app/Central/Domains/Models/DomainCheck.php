<?php

declare(strict_types=1);

namespace App\Central\Domains\Models;

use App\Central\Models\Domain;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One run of a domain's checklist (central database, D-220). No school data: only the host's technical state.
 *
 * @property int $id
 * @property int $domain_id
 * @property list<array{key: string, state: string, hint: string|null}> $results
 * @property bool $ok
 * @property CarbonImmutable $checked_at
 * @property-read Domain $domain
 */
#[Connection('central')]
#[Fillable(['domain_id', 'results', 'ok', 'checked_at'])]
#[Table(name: 'domain_checks')]
#[WithoutTimestamps]
class DomainCheck extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'results' => 'array',
            'ok' => 'boolean',
            'checked_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Domain, $this>
     */
    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }
}
