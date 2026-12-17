<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Services;

use CodeIgniter\Model;
use DomainException;
use Modules\DaftarUlang\Models\EducationLevelModel;
use Modules\DaftarUlang\Models\IncomeBandModel;
use Modules\DaftarUlang\Models\OccupationModel;

/**
 * The three lists of the interview (D-126): occupations (pekerjaan), education levels (pendidikan) and income bands
 * (penghasilan, with optional lower and upper monthly amounts). Options for the interview tab, usage counts, and
 * saving one list from Pengaturan → Wawancara: add, rename, order, switch on or off, and delete a row only while no
 * interview uses it (soft delete; a row in use is switched off instead). Writes go through the audited models.
 */
final class InterviewLists
{
    public const LABEL_MAX = 80;
    public const MAX_ROWS  = 100;

    /**
     * Slug => [model class, interview_guardians column].
     *
     * @var array<string, array{0: class-string<Model>, 1: string}>
     */
    public const LISTS = [
        'pekerjaan'   => [OccupationModel::class, 'occupation_id'],
        'pendidikan'  => [EducationLevelModel::class, 'education_level_id'],
        'penghasilan' => [IncomeBandModel::class, 'income_band_id'],
    ];

    public static function exists(string $list): bool
    {
        return array_key_exists($list, self::LISTS);
    }

    public static function hasAmounts(string $list): bool
    {
        return $list === 'penghasilan';
    }

    public static function model(string $list): Model
    {
        return model(self::LISTS[$list][0], false);
    }

    /**
     * Rows of a list for the settings page, in order, with how many interview answers use each.
     *
     * @return list<array{id: int, label: string, min: string, max: string, active: bool, used: int}>
     */
    public static function rows(string $list): array
    {
        $used = self::usage($list);

        return array_map(static fn (array $row): array => [
            'id'     => (int) $row['id'],
            'label'  => (string) $row['label'],
            'min'    => self::plainAmount($row['min_amount'] ?? null),
            'max'    => self::plainAmount($row['max_amount'] ?? null),
            'active' => (int) $row['is_active'] === 1,
            'used'   => $used[(int) $row['id']] ?? 0,
        ], self::model($list)->ordered());
    }

    /**
     * Options for a select in the interview tab: active rows, plus the ones in $keep (already chosen answers) even
     * when switched off or deleted, so a saved answer never disappears from its select.
     *
     * @param list<int> $keep
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(string $list, array $keep = []): array
    {
        $model = self::model($list);
        $rows  = $model->withDeleted()->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
        $out   = [];

        foreach ($rows as $row) {
            $active = (int) $row['is_active'] === 1 && $row['deleted_at'] === null;

            if ($active || in_array((int) $row['id'], $keep, true)) {
                $out[] = ['value' => (string) $row['id'], 'label' => (string) $row['label']];
            }
        }

        return $out;
    }

    /**
     * Ids that may be chosen in a list: active rows plus $keep (already chosen answers).
     *
     * @param list<int> $keep
     *
     * @return list<int>
     */
    public static function choosableIds(string $list, array $keep = []): array
    {
        return array_map(static fn (array $option): int => (int) $option['value'], self::options($list, $keep));
    }

    /**
     * How many interview answers use each row of a list.
     *
     * @return array<int, int>
     */
    public static function usage(string $list): array
    {
        $column = self::LISTS[$list][1];
        $out    = [];

        foreach (db_connect()->table('interview_guardians')->select("{$column} AS ref, COUNT(*) AS n")->where("{$column} IS NOT NULL")->groupBy($column)->get()->getResultArray() as $row) {
            $out[(int) $row['ref']] = (int) $row['n'];
        }

        return $out;
    }

    /**
     * Checks a posted list: rows[n] = {id?, label, min?, max?, active}. Field errors use `rows.<n>.<field>` and
     * `rows` for the whole list.
     *
     * @param list<mixed> $rows
     *
     * @return array{rows: list<array{id: int|null, label: string, min: string|null, max: string|null, active: bool}>, errors: array<string, string>}
     */
    public static function check(string $list, array $rows): array
    {
        $errors = [];
        $out    = [];
        $seen   = [];

        if (count($rows) > self::MAX_ROWS) {
            $errors['rows'] = lang('Wawancara.settings.tooMany', [self::MAX_ROWS]);
        }

        foreach (array_values($rows) as $n => $row) {
            $row   = is_array($row) ? $row : [];
            $id    = self::text($row['id'] ?? '');
            $label = trim(preg_replace('/\s+/u', ' ', self::text($row['label'] ?? '')) ?? '');
            $item  = [
                'id'     => ctype_digit($id) ? (int) $id : null,
                'label'  => $label,
                'min'    => null,
                'max'    => null,
                'active' => in_array(self::text($row['active'] ?? '1'), ['1', 'true', 'on'], true),
            ];

            if ($label === '') {
                $errors["rows.{$n}.label"] = lang('Wawancara.settings.labelRequired');
            } elseif (mb_strlen($label) > self::LABEL_MAX) {
                $errors["rows.{$n}.label"] = lang('Wawancara.settings.labelTooLong', [self::LABEL_MAX]);
            } elseif (isset($seen[mb_strtolower($label)])) {
                $errors["rows.{$n}.label"] = lang('Wawancara.settings.labelTaken');
            }

            $seen[mb_strtolower($label)] = true;

            if (self::hasAmounts($list)) {
                foreach (['min', 'max'] as $bound) {
                    $value = self::text($row[$bound] ?? '');

                    if ($value === '') {
                        continue;
                    }

                    $amount = IncomeRules::parseAmount($value);

                    if ($amount === null || $amount > IncomeRules::AMOUNT_MAX) {
                        $errors["rows.{$n}.{$bound}"] = lang('Wawancara.settings.amountInvalid');
                    } else {
                        $item[$bound] = (string) $amount;
                    }
                }

                if ($item['min'] !== null && $item['max'] !== null && (int) $item['min'] > (int) $item['max']) {
                    $errors["rows.{$n}.max"] = lang('Wawancara.settings.rangeInvalid');
                }
            }

            $out[] = $item;
        }

        return ['rows' => $out, 'errors' => $errors];
    }

    /**
     * Saves a checked list in one transaction. Returns how many rows changed (0 = nothing to do).
     *
     * @param list<array{id: int|null, label: string, min: string|null, max: string|null, active: bool}> $rows
     *
     * @throws DomainException a row of another list, or a removed row that is in use
     */
    public static function save(string $list, array $rows): int
    {
        $model    = self::model($list);
        $existing = array_column($model->findAll(), null, 'id');
        $used     = self::usage($list);
        $kept     = [];

        foreach ($rows as $row) {
            if ($row['id'] !== null) {
                if (! isset($existing[$row['id']])) {
                    throw new DomainException(lang('Wawancara.settings.unknownRow'));
                }

                $kept[$row['id']] = true;
            }
        }

        foreach ($existing as $id => $row) {
            if (! isset($kept[$id]) && ($used[(int) $id] ?? 0) > 0) {
                throw new DomainException(lang('Wawancara.settings.inUse', [$row['label'], $used[(int) $id]]));
            }
        }

        $db = db_connect();
        $db->transException(true)->transStart();
        $changes = 0;

        foreach ($existing as $id => $row) {
            if (! isset($kept[$id])) {
                $model->delete((int) $id);
                $changes++;
            }
        }

        foreach ($rows as $n => $row) {
            $values = ['label' => $row['label'], 'sort_order' => $n + 1, 'is_active' => $row['active'] ? 1 : 0];

            if (self::hasAmounts($list)) {
                $values['min_amount'] = $row['min'] === null ? null : $row['min'] . '.00';
                $values['max_amount'] = $row['max'] === null ? null : $row['max'] . '.00';
            }

            if ($row['id'] === null) {
                $model->insert($values);
                $changes++;

                continue;
            }

            $before = $existing[$row['id']];

            if (self::differs($before, $values)) {
                $model->update($row['id'], $values);
                $changes++;
            }
        }

        $db->transComplete();

        return $changes;
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $values
     */
    private static function differs(array $before, array $values): bool
    {
        foreach ($values as $key => $value) {
            $old = $before[$key] ?? null;

            if (in_array($key, ['min_amount', 'max_amount'], true)) {
                if (self::plainAmount($old) !== self::plainAmount($value)) {
                    return true;
                }
            } elseif ((string) $old !== (string) $value) {
                return true;
            }
        }

        return false;
    }

    /**
     * "2500000.00" → "2500000"; null or "" → "".
     */
    public static function plainAmount(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return (string) (int) round((float) $value);
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
