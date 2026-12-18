<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Models;

use App\Modules\Referensi\Exceptions\ReferenceIsReadOnly;
use App\Modules\Referensi\Models\Builders\ReadOnlyBuilder;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Base of the models on the shared reference database (D-211): `reference` connection, read-only. Saving, deleting
 * and every write through the builder throw ReferenceIsReadOnly; imports write through the `reference_owner`
 * connection with the query builder instead.
 */
#[Connection('reference')]
#[UseEloquentBuilder(ReadOnlyBuilder::class)]
abstract class ReferenceModel extends Model
{
    #[Override]
    public function save(array $options = []): never
    {
        throw ReferenceIsReadOnly::for($this->getTable(), $this->exists ? 'update' : 'insert');
    }

    #[Override]
    public function delete(): never
    {
        throw ReferenceIsReadOnly::for($this->getTable(), 'delete');
    }

    #[Override]
    public function forceDelete(): never
    {
        throw ReferenceIsReadOnly::for($this->getTable(), 'delete');
    }
}
