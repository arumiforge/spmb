<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Models\Concerns;

use App\Platform\Audit\Exceptions\AppendOnlyViolation;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Rows written once (rewrite plan §6.1, D-187): saving an existing row or deleting one throws AppendOnlyViolation.
 * Pair with `#[UseEloquentBuilder(AppendOnlyBuilder::class)]` so mass updates and deletes are refused too; on servers
 * the database revoke (App\Support\Database\AppendOnly) is the last guard.
 *
 * @phpstan-require-extends Model
 */
trait AppendOnlyRows
{
    /**
     * @param  array{touch?: bool|null}  $options
     */
    #[Override]
    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw AppendOnlyViolation::for($this->getTable(), 'update');
        }

        return parent::save($options);
    }

    #[Override]
    public function delete(): never
    {
        throw AppendOnlyViolation::for($this->getTable(), 'delete');
    }
}
