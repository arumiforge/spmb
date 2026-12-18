<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Presets;

use App\Central\Models\School;
use App\Modules\Pengaturan\Actions\SaveClassType;
use App\Modules\Pengaturan\Models\ClassType;
use App\Platform\Audit\Contracts\AuditActor;
use Illuminate\Database\Eloquent\Model;

/**
 * Preset section `classes` (D-225): `[{code, name, name_en?, name_ar?, description?, description_en?,
 * description_ar?, is_active, sort_order, statements?: [...]}]`, matched by code (0–9, the `{K}` token). The nested
 * statements belong to the class and have the item shape of the `statements` section. Written through SaveClassType
 * and SaveClassStatement.
 */
final class ClassesSection extends ListSection
{
    public const string KEY = 'classes';

    /** Keys of an item, in export order. */
    public const array KEYS = ['code', 'name', 'name_en', 'name_ar', 'description', 'description_en', 'description_ar', 'is_active', 'sort_order', 'statements'];

    public function __construct(private readonly StatementsSection $statements) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function validate(mixed $data): array
    {
        $problems = [];
        $items = self::items($data, self::KEY, $problems);
        $action = resolve(SaveClassType::class);

        foreach ($items as $index => $item) {
            $path = self::KEY.'.'.$index;
            $statements = $item['statements'] ?? [];
            unset($item['statements']);

            $problems = [
                ...$problems,
                ...$this->itemProblems($path, $item, $action->rules(), $action, self::KEYS),
                ...$this->statements->validateItems($statements, $path.'.statements'),
            ];
        }

        return [...$problems, ...self::duplicates(self::KEY, $items, 'code', 'code')];
    }

    public function apply(mixed $data, School $school, bool $overwrite, bool $dryRun, ?AuditActor $actor = null): array
    {
        $problems = [];
        $action = resolve(SaveClassType::class);
        $lines = [];

        foreach (self::items($data, self::KEY, $problems) as $index => $item) {
            $path = self::KEY.'.'.$index;
            $code = is_numeric($item['code'] ?? null) ? (int) $item['code'] : -1;
            $name = is_string($item['name'] ?? null) ? $item['name'] : '';
            $current = ClassType::query()->where('code', $code)->first();
            $values = self::only($item, self::KEYS);
            unset($values['statements']);

            $line = $this->write($current, $overwrite, $dryRun, "class {$code} ({$name})", $path, static fn (?Model $row): Model => $action->handle(
                $values,
                $row instanceof ClassType ? $row : null,
            ));

            if ($line !== null) {
                $lines[] = $line;
            }

            $class = ClassType::query()->where('code', $code)->first();

            if (($item['statements'] ?? []) !== []) {
                $lines = [...$lines, ...$this->statements->applyItems($item['statements'], $class, $path.'.statements', $overwrite, $dryRun, ! $class instanceof ClassType)];
            }
        }

        return $lines;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function export(School $school): array
    {
        return array_values(ClassType::query()->orderBy('sort_order')->orderBy('code')->get()->map(function (ClassType $class): array {
            $item = [
                'code' => $class->code,
                'name' => $class->name,
                'name_en' => $class->name_en,
                'name_ar' => $class->name_ar,
                'description' => $class->description,
                'description_en' => $class->description_en,
                'description_ar' => $class->description_ar,
                'is_active' => $class->is_active,
                'sort_order' => $class->sort_order,
            ];
            $statements = $this->statements->exportItems($class->id);

            return $statements === [] ? $item : [...$item, 'statements' => $statements];
        })->all());
    }
}
