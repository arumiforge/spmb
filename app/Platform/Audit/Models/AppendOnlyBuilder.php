<?php

declare(strict_types=1);

namespace App\Platform\Audit\Models;

use App\Platform\Audit\Exceptions\AppendOnlyViolation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Query builder of the audit log models: mass updates and deletes through Eloquent are refused. Raw queries
 * (`DB::table('audit_logs')->update(...)`) bypass this; there the database revoke (App\Support\Database\AppendOnly)
 * is the guard, and code review keeps raw writes to audit tables out.
 *
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
final class AppendOnlyBuilder extends Builder
{
    /**
     * @param  array<mixed>  $values
     */
    public function update(array $values): never
    {
        throw $this->violation('update');
    }

    public function delete(): never
    {
        throw $this->violation('delete');
    }

    public function forceDelete(): never
    {
        throw $this->violation('delete');
    }

    /**
     * @param  array<mixed>  $extra
     */
    public function increment($column, $amount = 1, array $extra = []): never
    {
        throw $this->violation('update');
    }

    /**
     * @param  array<mixed>  $extra
     */
    public function decrement($column, $amount = 1, array $extra = []): never
    {
        throw $this->violation('update');
    }

    /**
     * @param  array<mixed>  $columns
     * @param  array<mixed>  $extra
     */
    public function incrementEach(array $columns, array $extra = []): never
    {
        throw $this->violation('update');
    }

    /**
     * @param  array<mixed>  $columns
     * @param  array<mixed>  $extra
     */
    public function decrementEach(array $columns, array $extra = []): never
    {
        throw $this->violation('update');
    }

    /**
     * @param  array<mixed>  $values
     * @param  array<mixed>|string  $uniqueBy
     * @param  array<mixed>|null  $update
     */
    public function upsert(array $values, $uniqueBy, $update = null): never
    {
        throw $this->violation('update');
    }

    public function truncate(): never
    {
        throw $this->violation('truncate');
    }

    private function violation(string $operation): AppendOnlyViolation
    {
        return AppendOnlyViolation::for($this->getModel()->getTable(), $operation);
    }
}
