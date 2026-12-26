<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Staff\Support;

use App\Modules\Asisten\Support\QuickChoices;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\DatabaseSchoolSettings;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Changes to the quick choices (setting `asisten.quick_choices`). Every change reads the list again under a lock, so
 * two staff members do not overwrite each other, and writes the setting once: one audit entry (D-152). The first
 * change of the built-in list writes that list with the change in it, so nothing disappears.
 *
 * @phpstan-import-type Choice from QuickChoices
 *
 * @phpstan-type Content array{kind: string, label: array<string, string|null>, page: string|null, answer: array<string, string|null>|null}
 */
final readonly class ChoiceList
{
    private const string KEY = 'asisten.quick_choices';

    public function __construct(private SchoolSettings $settings, private QuickChoices $choices) {}

    /**
     * @param  Content  $content
     *
     * @throws ValidationException under `list` when the list is full
     */
    public function add(array $content): void
    {
        $this->change(static function (array $rows) use ($content): array {
            if (count($rows) >= QuickChoices::MAX) {
                self::refuse('AsistenAdmin.choices.full', ['max' => QuickChoices::MAX]);
            }

            return [...$rows, ['id' => Str::lower(Str::random(16)), ...$content]];
        });
    }

    /**
     * @param  Content  $content
     */
    public function update(string $id, array $content): void
    {
        $this->change(static function (array $rows) use ($id, $content): array {
            abort_unless(in_array($id, array_column($rows, 'id'), true), 404);

            return array_map(static fn (array $row): array => $row['id'] === $id ? ['id' => $id, ...$content] : $row, $rows);
        });
    }

    /**
     * @throws ValidationException under `list` for the last choice: an empty list means the built-in one
     */
    public function remove(string $id): void
    {
        $this->change(static function (array $rows) use ($id): array {
            abort_unless(in_array($id, array_column($rows, 'id'), true), 404);

            if (count($rows) === 1) {
                self::refuse('AsistenAdmin.choices.last');
            }

            return array_values(array_filter($rows, static fn (array $row): bool => $row['id'] !== $id));
        });
    }

    /**
     * @param  list<string>  $ids  every id of the list, each once
     *
     * @throws ValidationException under `list` when the list has changed since the page was opened
     */
    public function reorder(array $ids): void
    {
        $this->change(static function (array $rows) use ($ids): array {
            $byId = array_column($rows, null, 'id');

            if (count($ids) !== count($rows) || count(array_unique($ids)) !== count($ids) || array_diff($ids, array_keys($byId)) !== []) {
                self::refuse('AsistenAdmin.choices.stale');
            }

            return array_map(static fn (string $id): array => $byId[$id], $ids);
        });
    }

    public function reset(): void
    {
        $this->locked(function (): void {
            $this->settings->forget(self::KEY);
        });
    }

    /**
     * @param  Closure(list<Choice>): list<Choice>  $change  returning the same list writes nothing
     */
    private function change(Closure $change): void
    {
        $this->locked(function () use ($change): void {
            $rows = $this->choices->all();
            $changed = $change($rows);

            if ($changed !== $rows) {
                $this->settings->set(self::KEY, $changed);
            }
        });
    }

    /** @param  Closure(): void  $write */
    private function locked(Closure $write): void
    {
        try {
            DB::connection('tenant')->transaction(function () use ($write): void {
                // Not a row lock: a school on the built-in list has no row yet.
                DB::connection('tenant')->select('SELECT pg_advisory_xact_lock(hashtext(?))', [self::KEY]);
                $this->refresh();
                $write();
            });
        } finally {
            // A reader may have put the old rows back in the cache before the commit.
            $this->refresh();
        }
    }

    private function refresh(): void
    {
        Cache::forget(DatabaseSchoolSettings::CACHE_KEY);

        if ($this->settings instanceof DatabaseSchoolSettings) {
            $this->settings->flush();
        }
    }

    /**
     * @param  array<string, string|int>  $replace
     */
    private static function refuse(string $key, array $replace = []): never
    {
        throw ValidationException::withMessages(['list' => Copy::get($key, $replace)]);
    }
}
