<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Presets;

use App\Central\Models\School;
use App\Modules\Pengaturan\Actions\SaveClassStatement;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Platform\Audit\Contracts\AuditActor;
use Illuminate\Database\Eloquent\Model;

/**
 * Preset section `statements` (D-225): statements for every class (`class_type_id` NULL),
 * `[{code, text, text_en?, text_ar?, is_required, is_active, sort_order}]`, matched by code. The same item shape is
 * used for the statements nested in a class of the `classes` section (ClassesSection reuses the methods here).
 * Written through SaveClassStatement, so a changed text raises the statement's version.
 */
final class StatementsSection extends ListSection
{
    public const string KEY = 'statements';

    /** Keys of an item, in export order. */
    public const array KEYS = ['code', 'text', 'text_en', 'text_ar', 'is_required', 'is_active', 'sort_order'];

    public function key(): string
    {
        return self::KEY;
    }

    public function validate(mixed $data): array
    {
        return $this->validateItems($data, self::KEY);
    }

    public function apply(mixed $data, School $school, bool $overwrite, bool $dryRun, ?AuditActor $actor = null): array
    {
        return $this->applyItems($data, null, self::KEY, $overwrite, $dryRun);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function export(School $school): array
    {
        return $this->exportItems(null);
    }

    /**
     * @return list<string>
     */
    public function validateItems(mixed $data, string $path): array
    {
        $problems = [];
        $items = self::items($data, $path, $problems);
        $action = resolve(SaveClassStatement::class);
        $rules = $action->rules();
        unset($rules['class_type_id']);

        foreach ($items as $index => $item) {
            $problems = [...$problems, ...$this->itemProblems("{$path}.{$index}", $item, $rules, $action, self::KEYS)];
        }

        return [...$problems, ...self::duplicates($path, $items, 'code', 'code')];
    }

    /**
     * Writes the statements of `$class` (null: for every class). With `$class` null in a dry run for a class that
     * does not exist yet, call with `$classMissing` so every statement is reported as to be added.
     *
     * @return list<string>
     */
    public function applyItems(mixed $data, ?ClassType $class, string $path, bool $overwrite, bool $dryRun, bool $classMissing = false): array
    {
        $problems = [];
        $action = resolve(SaveClassStatement::class);
        $owner = $class instanceof ClassType ? "class {$class->code}" : ($classMissing ? 'the new class' : 'every class');
        $lines = [];

        foreach (self::items($data, $path, $problems) as $index => $item) {
            $code = is_string($item['code'] ?? null) ? $item['code'] : '';
            $current = $classMissing ? null : ClassStatement::query()
                ->where('code', $code)
                ->when($class instanceof ClassType, static fn ($query) => $query->where('class_type_id', $class?->id), static fn ($query) => $query->whereNull('class_type_id'))
                ->first();
            $values = [...self::only($item, self::KEYS), 'class_type_id' => $class?->id];

            $line = $this->write($current, $overwrite, $dryRun, "statement {$code} for {$owner}", "{$path}.{$index}", static fn (?Model $row): Model => $action->handle(
                $values,
                $row instanceof ClassStatement ? $row : null,
            ));

            if ($line !== null) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /**
     * Statements of the class (null: for every class) in the preset shape, by order then code.
     *
     * @return list<array<string, mixed>>
     */
    public function exportItems(?int $classId): array
    {
        return array_values(ClassStatement::query()
            ->when($classId !== null, static fn ($query) => $query->where('class_type_id', $classId), static fn ($query) => $query->whereNull('class_type_id'))
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get()
            ->map(static fn (ClassStatement $statement): array => [
                'code' => $statement->code,
                'text' => $statement->text,
                'text_en' => $statement->text_en,
                'text_ar' => $statement->text_ar,
                'is_required' => $statement->is_required,
                'is_active' => $statement->is_active,
                'sort_order' => $statement->sort_order,
            ])
            ->all());
    }
}
