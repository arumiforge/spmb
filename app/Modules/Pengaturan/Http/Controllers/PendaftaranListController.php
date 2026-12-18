<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\Copy;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Shared steps of the registration-setup list pages (`pengaturan.pendaftaran`, D-224): academic years, classes and
 * statements, waves. The pages send a translated text as `{ id, en, ar }` (TranslationFields); the save actions take
 * the kept-table columns `<col>`, `<col>_en`, `<col>_ar`. Errors go back under the form's names, and a refusal about
 * the whole row (`row`: still in use, overlapping wave) becomes an error toast instead of a field message.
 */
abstract class PendaftaranListController
{
    /**
     * The request's values with each translated field spread into its columns.
     *
     * @param  list<string>  $translated  columns sent as `{ id, en, ar }`
     * @return array<string, mixed>
     */
    protected static function input(Request $request, array $translated = []): array
    {
        /** @var array<string, mixed> $data */
        $data = $request->all();

        foreach ($translated as $column) {
            $value = $data[$column] ?? null;

            if (is_array($value)) {
                $data[$column] = $value['id'] ?? null;
                $data[$column.'_en'] = $value['en'] ?? null;
                $data[$column.'_ar'] = $value['ar'] ?? null;
            }
        }

        return $data;
    }

    /**
     * Runs one write and returns to `$to` with a success toast. Validation errors go back to the form (translated
     * columns renamed to `<col>.id|en|ar`); a `row` error returns to `$to` with an error toast.
     *
     * @param  Closure(): mixed  $write
     * @param  list<string>  $translated
     *
     * @throws ValidationException
     */
    protected static function attempt(Closure $write, string $success, string $to, array $translated = []): RedirectResponse
    {
        try {
            $write();
        } catch (ValidationException $exception) {
            $errors = self::messages($exception);

            if (isset($errors['row'][0])) {
                Inertia::flash('error', $errors['row'][0]);

                return redirect($to);
            }

            throw ValidationException::withMessages(self::formErrors($errors, $translated));
        }

        Inertia::flash('success', Copy::get($success));

        return redirect($to);
    }

    /**
     * Saves a new order: `sort_order` 1…n in the order of `$ids`, only for rows whose place changed (each change
     * audited through the model). Ids that are not in `$rows` are refused.
     *
     * @param  iterable<Model>  $rows  the rows that may be ordered, keyed by nothing in particular
     * @param  list<int>  $ids
     *
     * @throws ValidationException
     */
    protected static function saveOrder(iterable $rows, array $ids): void
    {
        $byId = [];

        foreach ($rows as $row) {
            $byId[self::whole($row->getKey())] = $row;
        }

        if (array_diff($ids, array_keys($byId)) !== [] || count(array_unique($ids)) !== count($ids)) {
            throw ValidationException::withMessages(['row' => Copy::get('PengaturanPendaftaran.reorderStale')]);
        }

        DB::connection('tenant')->transaction(static function () use ($ids, $byId): void {
            foreach ($ids as $index => $id) {
                $row = $byId[$id];
                $row->setAttribute('sort_order', $index + 1);

                if ($row->isDirty('sort_order')) {
                    $row->save();
                }
            }
        });
    }

    /**
     * The ids of a reorder request (`ids`: a list of whole numbers).
     *
     * @return list<int>
     */
    protected static function ids(Request $request): array
    {
        $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer']]);

        return array_map(self::whole(...), array_values((array) $request->input('ids')));
    }

    /** A whole number from a query result or request value (0 when it is not a number). */
    protected static function whole(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * The messages of a validation error, as strings per field.
     *
     * @return array<string, list<string>>
     */
    private static function messages(ValidationException $exception): array
    {
        $messages = [];

        foreach ($exception->errors() as $key => $list) {
            $messages[(string) $key] = is_array($list) ? array_values(array_filter($list, is_string(...))) : [];
        }

        return $messages;
    }

    /**
     * @param  array<string, list<string>>  $errors
     * @param  list<string>  $translated
     * @return array<string, list<string>>
     */
    private static function formErrors(array $errors, array $translated): array
    {
        $names = [];

        foreach ($translated as $column) {
            $names[$column] = $column.'.id';
            $names[$column.'_en'] = $column.'.en';
            $names[$column.'_ar'] = $column.'.ar';
        }

        $mapped = [];

        foreach ($errors as $key => $messages) {
            $mapped[$names[$key] ?? $key] = $messages;
        }

        return $mapped;
    }
}
