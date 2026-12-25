<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scores;

use App\Modules\Pengaturan\Support\GuardedDelete;
use App\Modules\Tes\Enums\ComponentKind;
use App\Modules\Tes\Models\TestComponent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Adds, changes, orders, switches and deletes the test components of a year (`nilai.atur`; D-123, D-155). Every change
 * holds the year (ScoreLocks), so no value arrives meanwhile, and recomputes the totals of the year when the set of
 * active components or a weight changed. A component with results keeps its kind, range and choices and is switched off
 * instead of deleted. Refusals are ValidationExceptions on the field, `row` or `ids` (lang `Nilai`). Holds no state.
 */
final readonly class ScoreComponents
{
    public const int NAME_MAX = 80;

    public const int CODE_MAX = 30;

    public const int OPTION_MAX = 10;

    public const int OPTIONS_MIN = 2;

    public const int OPTIONS_MAX = 10;

    /** Hundredths: a range within ±9999,99 and a weight up to 999,99 (the column sizes). */
    private const int RANGE_LIMIT = 999_999;

    private const int WEIGHT_LIMIT = 99_999;

    public function __construct(private ScoreSummaries $summaries) {}

    /**
     * @param  array<string, mixed>  $input  name, code, kind, min_score, max_score, weight, grade_options
     *
     * @throws ValidationException
     */
    public function create(int $academicYearId, array $input): TestComponent
    {
        return DB::connection('tenant')->transaction(function () use ($academicYearId, $input): TestComponent {
            ScoreLocks::holdYear($academicYearId);
            $values = $this->validate($academicYearId, $input, null);
            $last = TestComponent::query()->where('academic_year_id', $academicYearId)->max('sort_order');

            $component = TestComponent::query()->create([
                ...$values,
                'academic_year_id' => $academicYearId,
                'sort_order' => (is_numeric($last) ? (int) $last : 0) + 10,
            ]);
            $this->summaries->refreshYear($academicYearId);

            return $component;
        });
    }

    /**
     * @param  array<string, mixed>  $input  as for create()
     *
     * @throws ValidationException
     */
    public function update(TestComponent $component, array $input): TestComponent
    {
        return $this->holding($component, function (TestComponent $locked) use ($input): TestComponent {
            $locked->fill($this->validate($locked->academic_year_id, $input, $locked));

            if ($locked->isDirty(['kind', 'min_score', 'max_score', 'grade_options']) && $locked->isUsed()) {
                $this->refuse('kind', 'inUse');
            }

            $recount = $locked->isDirty(['kind', 'weight']);
            $locked->save();

            if ($recount) {
                $this->summaries->refreshYear($locked->academic_year_id);
            }

            return $locked;
        });
    }

    public function setActive(TestComponent $component, bool $active): TestComponent
    {
        return $this->holding($component, function (TestComponent $locked) use ($active): TestComponent {
            if ($locked->is_active !== $active) {
                $locked->fill(['is_active' => $active])->save();
                $this->summaries->refreshYear($locked->academic_year_id);
            }

            return $locked;
        });
    }

    /**
     * @throws ValidationException when the component has results
     */
    public function delete(TestComponent $component): void
    {
        $this->holding($component, function (TestComponent $locked): TestComponent {
            GuardedDelete::delete($locked, $this->message('deleteInUse', ['name' => $locked->name]));
            $this->summaries->refreshYear($locked->academic_year_id);

            return $locked;
        });
    }

    /**
     * @param  list<int>  $ids  every component of the year in the new order
     *
     * @throws ValidationException when the list is not complete (someone else added or deleted one)
     */
    public function reorder(int $academicYearId, array $ids): void
    {
        DB::connection('tenant')->transaction(function () use ($academicYearId, $ids): void {
            ScoreLocks::holdYear($academicYearId);
            $components = TestComponent::query()->where('academic_year_id', $academicYearId)->get()->keyBy('id');

            if (count($ids) !== $components->count() || array_diff($components->modelKeys(), $ids) !== []) {
                $this->refuse('ids', 'order');
            }

            foreach ($ids as $position => $id) {
                $components->get($id)?->fill(['sort_order' => ($position + 1) * 10])->save();
            }
        });
    }

    /**
     * @param  callable(TestComponent): TestComponent  $change
     */
    private function holding(TestComponent $component, callable $change): TestComponent
    {
        return DB::connection('tenant')->transaction(static function () use ($component, $change): TestComponent {
            ScoreLocks::holdYear($component->academic_year_id);

            return $change(TestComponent::query()->lockForUpdate()->findOrFail($component->id));
        });
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed> the values to store
     *
     * @throws ValidationException
     */
    private function validate(int $academicYearId, array $input, ?TestComponent $current): array
    {
        $errors = [];
        $name = $this->text($input, 'name');
        $code = mb_strtolower($this->text($input, 'code'));
        $kind = ComponentKind::tryFrom($this->text($input, 'kind'));

        if ($name === '' || mb_strlen($name) > self::NAME_MAX) {
            $errors['name'] = $this->message('name', ['max' => (string) self::NAME_MAX]);
        }

        if (preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $code) !== 1 || strlen($code) > self::CODE_MAX) {
            $errors['code'] = $this->message('code', ['max' => (string) self::CODE_MAX]);
        } elseif (TestComponent::query()->where('academic_year_id', $academicYearId)->where('code', $code)->whereKeyNot($current->id ?? 0)->exists()) {
            $errors['code'] = $this->message('codeTaken');
        }

        $values = ['name' => $name, 'code' => $code, 'kind' => $kind, 'min_score' => null, 'max_score' => null, 'weight' => null, 'grade_options' => null];

        if (! $kind instanceof ComponentKind) {
            $errors['kind'] = $this->message('kind');
        } elseif ($kind === ComponentKind::Grade) {
            $options = $this->options($input['grade_options'] ?? null);
            $values['grade_options'] = $options;

            if ($options === null) {
                $errors['grade_options'] = $this->message('options', [
                    'min' => (string) self::OPTIONS_MIN, 'max' => (string) self::OPTIONS_MAX, 'length' => (string) self::OPTION_MAX,
                ]);
            }
        } else {
            [$values, $wrong] = $this->numbers($input, $values);
            $errors += $wrong;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $values
     * @return array{array<string, mixed>, array<string, string>} the values with range and weight, and the messages
     */
    private function numbers(array $input, array $values): array
    {
        $errors = [];
        $range = [];

        foreach (['min_score', 'max_score'] as $field) {
            $number = Decimal::parse($this->text($input, $field));

            if ($number === null || abs($number) > self::RANGE_LIMIT) {
                $errors[$field] = $this->message('range');
            } else {
                $range[$field] = $number;
                $values[$field] = Decimal::db($number);
            }
        }

        if (isset($range['min_score'], $range['max_score']) && $range['min_score'] >= $range['max_score']) {
            $errors['max_score'] = $this->message('rangeOrder');
        }

        $typed = $this->text($input, 'weight');

        if ($typed !== '') {
            $weight = Decimal::parse($typed);

            if ($weight === null || $weight <= 0 || $weight > self::WEIGHT_LIMIT) {
                $errors['weight'] = $this->message('weight');
            } else {
                $values['weight'] = Decimal::db($weight);
            }
        }

        return [$values, $errors];
    }

    /**
     * The choices from a list or from text with commas or line breaks; null when they do not fit.
     *
     * @return list<string>|null
     */
    private function options(mixed $input): ?array
    {
        $parts = is_array($input) ? $input : (preg_split('/[,\n]/', is_string($input) ? $input : '') ?: []);
        $options = [];

        foreach ($parts as $part) {
            $option = is_scalar($part) ? trim((string) $part) : '';

            if ($option === '') {
                continue;
            }

            if (mb_strlen($option) > self::OPTION_MAX || isset($options[mb_strtolower($option)])) {
                return null;
            }

            $options[mb_strtolower($option)] = $option;
        }

        return count($options) < self::OPTIONS_MIN || count($options) > self::OPTIONS_MAX ? null : array_values($options);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function text(array $input, string $key): string
    {
        $value = $input[$key] ?? '';

        return $value instanceof ComponentKind ? $value->value : (is_scalar($value) ? trim((string) $value) : '');
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function message(string $key, array $replace = []): string
    {
        return (string) __('Nilai.components.'.$key, $replace);
    }

    /**
     * @throws ValidationException
     */
    private function refuse(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => $this->message($key)]);
    }
}
