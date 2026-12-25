<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Results;

use App\Http\Frontend\Locales;
use App\Modules\Pengaturan\Support\GuardedDelete;
use App\Modules\Pengumuman\Models\ResultOutcome;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The results a school can give (D-156, D-274), every rule in one place: the label in the languages of the school,
 * the code (typed once or made from the label), whether the applicant gets a place in a class, order, active and
 * deleting. Code and place are fixed while a result uses the outcome, and an active outcome that gives a place has to
 * remain, else nobody could be accepted. Refusals name the form field, `row` or `ids`.
 */
final readonly class ResultOutcomes
{
    public const int LABEL_MAX = 100;

    public const int CODE_MAX = 30;

    /**
     * @param  array<string, mixed>  $input  label (by language), code (empty: made from the label), is_placed
     *
     * @throws ValidationException
     */
    public function create(array $input): ResultOutcome
    {
        return $this->alone(function () use ($input): ResultOutcome {
            $label = $this->label($input);
            $typed = $input['code'] ?? '';
            $typed = is_string($typed) ? trim($typed) : '';
            $last = ResultOutcome::query()->max('sort_order');

            return ResultOutcome::query()->create([
                'label' => $label,
                'code' => $typed === '' ? $this->codeFrom($label['id'] ?? '') : $this->code($typed, null),
                'is_placed' => self::flag($input['is_placed'] ?? false),
                'sort_order' => (is_numeric($last) ? (int) $last : 0) + 10,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $input  as for create(); a missing or empty code or is_placed keeps its value
     *
     * @throws ValidationException
     */
    public function update(ResultOutcome $outcome, array $input): ResultOutcome
    {
        return $this->changing($outcome, 'is_placed', function (ResultOutcome $locked) use ($input): void {
            $typed = $input['code'] ?? null;
            $code = is_string($typed) && trim($typed) !== '' && trim($typed) !== $locked->code ? $this->code(trim($typed), $locked) : $locked->code;
            $placed = isset($input['is_placed']) ? self::flag($input['is_placed']) : $locked->is_placed;

            if (($code !== $locked->code || $placed !== $locked->is_placed) && $locked->isUsed()) {
                $this->refuse($code === $locked->code ? 'is_placed' : 'code', 'fixed');
            }

            $locked->fill(['label' => $this->label($input, $locked->label), 'code' => $code, 'is_placed' => $placed])->save();
        });
    }

    /**
     * @throws ValidationException when it is the last active outcome that gives a place
     */
    public function setActive(ResultOutcome $outcome, bool $active): ResultOutcome
    {
        return $this->changing($outcome, 'row', static function (ResultOutcome $locked) use ($active): void {
            $locked->fill(['is_active' => $active])->save();
        });
    }

    /**
     * @throws ValidationException when a result uses the outcome, or it is the last active one that gives a place
     */
    public function delete(ResultOutcome $outcome): void
    {
        $this->changing($outcome, 'row', function (ResultOutcome $locked): void {
            GuardedDelete::delete($locked, $this->message('deleteInUse', ['name' => $locked->labelIn('id')]));
        });
    }

    /**
     * @param  list<int>  $ids  every outcome in the new order
     *
     * @throws ValidationException when the list is not complete (someone else added or deleted one)
     */
    public function reorder(array $ids): void
    {
        $this->alone(function () use ($ids): void {
            $outcomes = ResultOutcome::query()->get()->keyBy('id');

            if (count($ids) !== $outcomes->count() || array_diff($outcomes->modelKeys(), $ids) !== []) {
                $this->refuse('ids', 'order');
            }

            foreach ($ids as $position => $id) {
                $outcomes->get($id)?->fill(['sort_order' => ($position + 1) * 10])->save();
            }
        });
    }

    /**
     * One change of the list at a time, and none while a decision holds a row of it (ResultDecisions takes a shared
     * row lock, which this waits for in changing()).
     *
     * @template T
     *
     * @param  Closure(): T  $change
     * @return T
     */
    private function alone(Closure $change): mixed
    {
        return DB::connection('tenant')->transaction(static function () use ($change): mixed {
            DB::connection('tenant')->statement('lock table result_outcomes in share row exclusive mode');

            return $change();
        });
    }

    /**
     * @param  string  $field  the field that is told when no active outcome with a place would remain
     * @param  Closure(ResultOutcome): void  $change
     *
     * @throws ValidationException
     */
    private function changing(ResultOutcome $outcome, string $field, Closure $change): ResultOutcome
    {
        return $this->alone(function () use ($outcome, $field, $change): ResultOutcome {
            $locked = ResultOutcome::query()->lockForUpdate()->findOrFail($outcome->id);
            $before = $this->placesLeft();
            $change($locked);

            if ($before && ! $this->placesLeft()) {
                $this->refuse($field, 'lastPlaced');
            }

            return $locked;
        });
    }

    private function placesLeft(): bool
    {
        return ResultOutcome::query()->where('is_active', true)->where('is_placed', true)->exists();
    }

    /**
     * The label in the languages of the school; a language the school does not use now keeps its text.
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, string|null>  $current
     * @return array<string, string>
     *
     * @throws ValidationException
     */
    private function label(array $input, array $current = []): array
    {
        $given = is_array($input['label'] ?? null) ? $input['label'] : [];
        $label = array_filter($current, static fn (?string $text): bool => $text !== null && $text !== '');
        $errors = [];

        foreach (Locales::enabled() as $locale) {
            $text = $given[$locale] ?? '';
            $text = is_string($text) ? trim($text) : '';
            unset($label[$locale]);

            if ($text === '' && $locale === Locales::DEFAULT) {
                $errors['label.'.$locale] = $this->message('labelRequired');
            } elseif (mb_strlen($text) > self::LABEL_MAX) {
                $errors['label.'.$locale] = $this->message('labelTooLong', ['max' => (string) self::LABEL_MAX]);
            } elseif ($text !== '') {
                $label[$locale] = $text;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $label;
    }

    /**
     * @throws ValidationException
     */
    private function code(string $code, ?ResultOutcome $current): string
    {
        if (preg_match('/\A[a-z0-9_]{1,'.self::CODE_MAX.'}\z/', $code) !== 1) {
            $this->refuse('code', 'code', ['max' => (string) self::CODE_MAX]);
        }

        // `belum` is the filter word for "no result yet".
        if ($code === ResultFilters::NO_RESULT || ResultOutcome::query()->where('code', $code)->whereKeyNot($current->id ?? 0)->exists()) {
            $this->refuse('code', 'codeTaken');
        }

        return $code;
    }

    /** A free code from the Indonesian label: "Tidak diterima" becomes `tidak_diterima`, then `tidak_diterima_2`. */
    private function codeFrom(string $label): string
    {
        $base = trim(mb_substr(Str::slug($label, '_'), 0, self::CODE_MAX - 4), '_');
        $base = $base === '' ? 'hasil' : $base;
        $taken = [ResultFilters::NO_RESULT, ...ResultOutcome::query()->pluck('code')->all()];

        for ($code = $base, $next = 2; in_array($code, $taken, true); $next++) {
            $code = $base.'_'.$next;
        }

        return $code;
    }

    private static function flag(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function message(string $key, array $replace = []): string
    {
        return (string) __('HasilSeleksi.outcomeErrors.'.$key, $replace);
    }

    /**
     * @param  array<string, string>  $replace
     *
     * @throws ValidationException
     */
    private function refuse(string $field, string $key, array $replace = []): never
    {
        throw ValidationException::withMessages([$field => $this->message($key, $replace)]);
    }
}
