<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Deletes a settings row only when nothing refers to it (D-224). The row is first deleted for real inside a savepoint
 * that is always rolled back: a foreign-key violation (SQLSTATE 23503, or 23001 for `RESTRICT`) means the row is in use and the
 * staff member gets a friendly message to switch it off instead. Otherwise the row is deleted through the model
 * (soft delete where the model has it, audited).
 */
final class GuardedDelete
{
    /** SQLSTATE of a foreign key (NO ACTION) and of a RESTRICT violation. */
    private const array IN_USE_STATES = ['23503', '23001'];

    /**
     * @throws ValidationException when the row is still in use
     */
    public static function delete(Model $model, string $inUseMessage): void
    {
        $connection = $model->getConnection();
        $connection->beginTransaction();

        try {
            $connection->table($model->getTable())->where($model->getKeyName(), $model->getKey())->delete();
        } catch (QueryException $exception) {
            $connection->rollBack();

            if (in_array($exception->getCode(), self::IN_USE_STATES, true)) {
                throw ValidationException::withMessages(['row' => $inUseMessage]);
            }

            throw $exception;
        } catch (Throwable $exception) {
            $connection->rollBack();

            throw $exception;
        }

        $connection->rollBack();
        $model->delete();
    }
}
