<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Models\Builders;

use App\Modules\Referensi\Exceptions\ReferenceIsReadOnly;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent builder of the reference models: every write is refused (D-211). Raw queries on the `reference`
 * connection bypass it; there the database grants are the guard (the application role may only SELECT).
 *
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
final class ReadOnlyBuilder extends Builder
{
    /**
     * @param  array<mixed>  $values
     */
    public function insert(array $values): never
    {
        throw $this->refused('insert');
    }

    /**
     * @param  array<mixed>  $values
     */
    public function insertOrIgnore(array $values): never
    {
        throw $this->refused('insert');
    }

    /**
     * @param  array<mixed>  $values
     * @param  array<mixed>|string  $uniqueBy
     * @param  array<mixed>|null  $update
     */
    public function upsert(array $values, $uniqueBy, $update = null): never
    {
        throw $this->refused('upsert');
    }

    /**
     * @param  array<mixed>  $values
     */
    public function update(array $values): never
    {
        throw $this->refused('update');
    }

    public function delete(): never
    {
        throw $this->refused('delete');
    }

    public function forceDelete(): never
    {
        throw $this->refused('delete');
    }

    /**
     * @param  array<mixed>  $extra
     */
    public function increment($column, $amount = 1, array $extra = []): never
    {
        throw $this->refused('update');
    }

    /**
     * @param  array<mixed>  $extra
     */
    public function decrement($column, $amount = 1, array $extra = []): never
    {
        throw $this->refused('update');
    }

    private function refused(string $operation): ReferenceIsReadOnly
    {
        return ReferenceIsReadOnly::for($this->getModel()->getTable(), $operation);
    }
}
