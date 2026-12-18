<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Presets;

use App\Modules\Pengaturan\Actions\SaveAcademicYear;
use App\Modules\Pengaturan\Actions\SaveClassStatement;
use App\Modules\Pengaturan\Actions\SaveClassType;
use App\Modules\Pengaturan\Actions\SaveDocumentType;
use App\Modules\Pengaturan\Actions\SaveRegistrationWave;
use App\Platform\Presets\Contracts\PresetSection;
use App\Platform\Presets\Exceptions\InvalidPreset;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Traits\Localizable;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Shared ground of the Pengaturan preset sections (D-225). Items are checked with the rules of the module's save
 * actions (so a preset and the settings pages share one rule set) minus the rules that read the database, and the
 * problems come in English for the Platform Admin (`classes.1.code: The class code is one digit, 0 to 9.`). Items
 * are written through the same actions, so every change is validated and audited like a change on the page.
 *
 * Holds no per-school state: safe in the process-wide section registry under Octane.
 */
abstract class ListSection implements PresetSection
{
    use Localizable;

    /** Language of the problems (shown to the Platform Admin on the console). */
    protected const string LOCALE = 'en';

    /**
     * The items of a list section as arrays, adding a problem for anything else.
     *
     * @param  list<string>  $problems
     * @return array<int, array<string, mixed>>
     */
    protected static function items(mixed $data, string $path, array &$problems): array
    {
        if (! is_array($data) || ! array_is_list($data)) {
            $problems[] = "{$path}: must be a JSON array of objects.";

            return [];
        }

        $items = [];

        foreach ($data as $index => $item) {
            if (! is_array($item) || ($item !== [] && array_is_list($item))) {
                $problems[] = "{$path}.{$index}: must be a JSON object.";

                continue;
            }

            /** @var array<string, mixed> $item */
            $items[$index] = $item;
        }

        return $items;
    }

    /**
     * Problems of one item: keys the section does not know, then the action's rules without those that read the
     * database (uniqueness and existence are matched by code when the preset is applied), each as `<path>.<field>:
     * <message>`. `$after` adds checks across fields; it runs only when the rules pass.
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $rules
     * @param  list<string>  $keys  keys an item may have
     * @param  (Closure(array<string, mixed>): array<string, string>)|null  $after  field => message
     * @return list<string>
     */
    protected function itemProblems(
        string $path,
        array $item,
        array $rules,
        SaveAcademicYear|SaveClassType|SaveClassStatement|SaveRegistrationWave|SaveDocumentType $action,
        array $keys,
        ?Closure $after = null,
    ): array {
        $problems = [];

        foreach (array_keys($item) as $key) {
            if (! in_array($key, $keys, true)) {
                $problems[] = "{$path}.{$key}: unknown key; allowed: ".implode(', ', $keys).'.';
            }
        }

        /** @var list<string> */
        return $this->withLocale(self::LOCALE, function () use ($path, $item, $rules, $action, $after, $problems): array {
            $validator = Validator::make($item, self::withoutDatabaseRules($rules), $action->messages(), $action->attributes());

            foreach ($validator->errors()->messages() as $field => $messages) {
                foreach ($messages as $message) {
                    $problems[] = "{$path}.{$field}: {$message}";
                }
            }

            if ($validator->errors()->isEmpty() && $after instanceof Closure) {
                foreach ($after($item) as $field => $message) {
                    $problems[] = "{$path}.{$field}: {$message}";
                }
            }

            return $problems;
        });
    }

    /**
     * A message of `PengaturanData.<key>` in the problems' language (call inside itemProblems' `$after`).
     *
     * @param  array<string, int|string>  $replace
     */
    protected static function text(string $key, array $replace = []): string
    {
        return (string) __('PengaturanData.'.$key, $replace);
    }

    /**
     * A problem for every value of `$key` that more than one item has.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return list<string>
     */
    protected static function duplicates(string $path, array $items, string $key, string $what): array
    {
        $seen = $problems = [];

        foreach ($items as $index => $item) {
            $value = $item[$key] ?? null;

            if (! is_scalar($value)) {
                continue;
            }

            $value = (string) $value;

            if (isset($seen[$value])) {
                $problems[] = "{$path}.{$index}.{$key}: {$what} [{$value}] is already used by {$path}.{$seen[$value]}.";
            } else {
                $seen[$value] = $index;
            }
        }

        return $problems;
    }

    /**
     * Writes one item through its action: adds it when `$current` is null; otherwise keeps it, or with `$overwrite`
     * replaces its values. In a dry run the action runs inside a transaction that is rolled back, so the line says
     * exactly what a real run would do. A refusal of the action (a rule that reads the database, such as overlapping
     * waves) stops the whole preset with an English message naming the item.
     *
     * @param  Closure(?Model): Model  $save  calls the action with the existing row (or null to add)
     * @return string|null the change line, or null when nothing changes
     */
    protected function write(?Model $current, bool $overwrite, bool $dryRun, string $label, string $path, Closure $save): ?string
    {
        if ($current instanceof Model && ! $overwrite) {
            return null;
        }

        $prefix = $dryRun ? 'would '.($current instanceof Model ? 'change ' : 'add ') : ($current instanceof Model ? 'changed ' : 'added ');

        if ($dryRun && ! $current instanceof Model) {
            return $prefix.$label;
        }

        $connection = DB::connection('tenant');

        if ($dryRun) {
            $connection->beginTransaction();
        }

        try {
            $saved = $save($current);
        } catch (ValidationException $exception) {
            throw new InvalidPreset("Preset section [{$this->key()}], item [{$path}]: ".implode(' ', $exception->validator->errors()->all()), $exception->getCode(), $exception);
        } finally {
            if ($dryRun) {
                $this->rollBack();
            }
        }

        return $current instanceof Model && ! $saved->wasChanged() ? null : $prefix.$label;
    }

    /**
     * Rules without those that query the database (`unique`, `exists`).
     *
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    protected static function withoutDatabaseRules(array $rules): array
    {
        return array_map(static fn (mixed $list): mixed => is_array($list) ? array_values(array_filter(
            $list,
            static fn (mixed $rule): bool => ! $rule instanceof Unique && ! $rule instanceof Exists
                && (! is_string($rule) || ! str_starts_with($rule, 'unique:') && ! str_starts_with($rule, 'exists:')),
        )) : $list, $rules);
    }

    /**
     * The values of `$keys` in that order.
     *
     * @param  array<string, mixed>  $values
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    protected static function only(array $values, array $keys): array
    {
        $result = [];

        foreach ($keys as $key) {
            if (array_key_exists($key, $values)) {
                $result[$key] = $values[$key];
            }
        }

        return $result;
    }

    private function rollBack(): void
    {
        try {
            DB::connection('tenant')->rollBack();
        } catch (Throwable) {
            // The transaction is already gone (the action failed while opening its own); nothing left to undo.
        }
    }
}
