<?php

declare(strict_types=1);

namespace App\Central\Ai\Models;

use App\Central\Ai\AiProvider;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * One AI connection of the platform (D-278). The key is encrypted and hidden; pages only learn whether one is saved
 * (`hasKey()`). Rest and rotation columns change without an audit entry.
 *
 * @property int $id
 * @property string $name
 * @property AiProvider $provider
 * @property string|null $base_url
 * @property string $model
 * @property string|null $api_key
 * @property int $timeout_seconds
 * @property int $max_tokens
 * @property float|null $temperature
 * @property bool $is_active
 * @property int $sort_order
 * @property int $used_seq
 * @property Carbon|null $last_used_at
 * @property Carbon|null $rested_until
 * @property Carbon|null $last_error_at
 * @property string|null $last_error
 */
#[Connection('central')]
#[Table(name: 'ai_connections')]
#[Fillable(['name', 'provider', 'base_url', 'model', 'api_key', 'timeout_seconds', 'max_tokens', 'temperature', 'is_active', 'sort_order'])]
#[Hidden(['api_key'])]
final class AiConnection extends Model implements Auditable
{
    use AuditsChanges;

    public function auditSensitiveAttributes(): array
    {
        return ['api_key'];
    }

    public function auditExcludedAttributes(): array
    {
        return ['used_seq', 'last_used_at', 'rested_until', 'last_error_at', 'last_error'];
    }

    public function hasKey(): bool
    {
        return ($this->getRawOriginal('api_key') ?? '') !== '';
    }

    public function isResting(): bool
    {
        return $this->rested_until?->isFuture() === true;
    }

    /**
     * Active connections that are not resting, least recently used first, then the order set by the Platform Admin.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function rotation(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(static fn (Builder $q): Builder => $q->whereNull('rested_until')->orWhere('rested_until', '<=', now()))
            ->orderBy('used_seq')->orderBy('sort_order')->orderBy('id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'provider' => AiProvider::class,
            'api_key' => 'encrypted',
            'timeout_seconds' => 'integer',
            'max_tokens' => 'integer',
            'temperature' => 'float',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'used_seq' => 'integer',
            'last_used_at' => 'datetime',
            'rested_until' => 'datetime',
            'last_error_at' => 'datetime',
        ];
    }
}
