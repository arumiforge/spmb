<?php

declare(strict_types=1);

namespace Modules\Tes\Models;

use App\Models\Concerns\Auditable;
use CodeIgniter\Model;

/**
 * Test components per academic year (table test_components, D-123). Shared interface of overhaul stage 12; the
 * settings package (a1) may add methods, other code uses only the documented ones.
 */
class TestComponentModel extends Model
{
    use Auditable;

    public const SCORE = 'score';
    public const GRADE = 'grade';

    /**
     * @var list<string>
     */
    public const KINDS = [self::SCORE, self::GRADE];

    public const CODE_MAX      = 30;
    public const NAME_MAX      = 80;
    public const VALUE_MIN     = -9999.99;
    public const VALUE_MAX     = 9999.99;
    public const WEIGHT_MAX    = 999.99;
    public const OPTIONS_MIN   = 2;
    public const OPTIONS_MAX   = 10;
    public const OPTION_LENGTH = 10;

    /**
     * Columns of a component that cannot change once results use it (values already entered would break).
     *
     * @var list<string>
     */
    public const LOCKED_WHEN_USED = ['kind', 'min_score', 'max_score', 'grade_options'];

    protected $table          = 'test_components';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'academic_year_id', 'code', 'name', 'kind', 'min_score', 'max_score', 'weight', 'grade_options',
        'sort_order', 'is_active',
    ];

    protected function initialize(): void
    {
        $this->registerAuditCallbacks();
    }

    /**
     * Components of a year in display order; `grade_options` decoded to a list of strings.
     *
     * @return list<array<string, mixed>>
     */
    public function forYear(int $academicYearId, bool $activeOnly = false): array
    {
        $this->where('academic_year_id', $academicYearId);

        if ($activeOnly) {
            $this->where('is_active', 1);
        }

        $rows = $this->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();

        return array_map(static fn (array $row): array => self::decode($row), $rows);
    }

    /**
     * One row with `grade_options` decoded.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function decode(array $row): array
    {
        $options = $row['grade_options'] ?? null;

        if (is_string($options) && $options !== '') {
            $decoded = json_decode($options, true);
            $options = is_array($decoded) ? array_values(array_map('strval', $decoded)) : [];
        }

        $row['grade_options'] = is_array($options) ? $options : [];

        return $row;
    }

    /**
     * Whether any result uses the component (then it can be switched off, not deleted).
     */
    public function isUsed(int $componentId): bool
    {
        return $this->db->table('test_results')->where('component_id', $componentId)->countAllResults() > 0;
    }

    /**
     * One component of a year (decoded), or null.
     *
     * @return array<string, mixed>|null
     */
    public function findInYear(int $academicYearId, int $id): ?array
    {
        $row = $this->where('academic_year_id', $academicYearId)->where('id', $id)->first();

        return $row === null ? null : self::decode($row);
    }

    /**
     * Whether another component of the year already has this code.
     */
    public function codeTaken(int $academicYearId, string $code, ?int $exceptId = null): bool
    {
        $this->where('academic_year_id', $academicYearId)->where('code', $code);

        if ($exceptId !== null) {
            $this->where('id !=', $exceptId);
        }

        return $this->countAllResults() > 0;
    }

    /**
     * Display order for a new component: after the last one of the year.
     */
    public function nextSortOrder(int $academicYearId): int
    {
        $row = $this->db->table($this->table)->selectMax('sort_order', 'last')
            ->where('academic_year_id', $academicYearId)->get()->getRowArray();

        return min(65535, (int) ($row['last'] ?? 0) + 10);
    }

    /**
     * Number of results per component, for the components given (components without results are left out).
     *
     * @param list<int> $componentIds
     *
     * @return array<int, int> component id => results
     */
    public function resultCounts(array $componentIds): array
    {
        if ($componentIds === []) {
            return [];
        }

        $rows = $this->db->table('test_results')->select('component_id, COUNT(*) AS n')
            ->whereIn('component_id', $componentIds)->groupBy('component_id')->get()->getResultArray();

        return array_map('intval', array_column($rows, 'n', 'component_id'));
    }

    /**
     * Puts the components of a year in the order of $ids (every id of that year, each once), in one transaction
     * and with one audit entry (old and new order of names, D-152). False when $ids is not exactly that set.
     *
     * @param list<int> $ids
     */
    public function reorder(int $academicYearId, array $ids): bool
    {
        $current = $this->forYear($academicYearId);
        $names   = array_column($current, 'name', 'id');
        $before  = array_map('intval', array_column($current, 'id'));

        if ($before === [] || count($ids) !== count($before) || count(array_unique($ids)) !== count($ids)
                           || array_diff($ids, $before) !== []) {
            return false;
        }

        if ($ids === $before) {
            return true;
        }

        $this->db->transException(true)->transStart();

        try {
            foreach ($ids as $position => $id) {
                $this->db->table($this->table)->where('id', $id)->update(['sort_order' => ($position + 1) * 10]);
            }

            service('audit')->log(
                'updated',
                $this->table,
                null,
                ['sort_order' => implode(', ', array_map(static fn (int $id): string => (string) $names[$id], $before))],
                ['sort_order' => implode(', ', array_map(static fn (int $id): string => (string) $names[$id], $ids))],
                lang('TesNilai.orderSaved'),
            );

            $this->db->transComplete();
        } finally {
            $this->db->transException(false);
        }

        return true;
    }

    /**
     * Checks a component form (Pengaturan → Komponen Nilai) and turns it into columns. Rules: name 1…80
     * characters; code of lowercase letters, digits and single hyphens (1…30), unique in the year; kind score or
     * grade. A score needs min and max (numbers with at most 2 decimals, min < max) and takes an optional weight
     * above 0; a grade needs 2…10 different short options (comma-separated text or a list). When results already
     * use the component ($used), kind, min, max and options must stay as they are.
     *
     * @param array<string, mixed>      $input    posted values
     * @param array<string, mixed>|null $existing decoded row being edited
     *
     * @return array{data: array<string, mixed>, errors: array<string, string>}
     */
    public function validateComponent(int $academicYearId, array $input, ?array $existing = null, bool $used = false): array
    {
        $errors = [];
        $name   = trim((string) ($input['name'] ?? ''));
        $code   = strtolower(trim((string) ($input['code'] ?? '')));
        $kind   = (string) ($input['kind'] ?? '');

        if ($name === '' || mb_strlen($name) > self::NAME_MAX) {
            $errors['name'] = lang('TesNilai.errName', [self::NAME_MAX]);
        }

        if (strlen($code) > self::CODE_MAX || preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $code) !== 1) {
            $errors['code'] = lang('TesNilai.errCode', [self::CODE_MAX]);
        } elseif ($this->codeTaken($academicYearId, $code, $existing === null ? null : (int) $existing['id'])) {
            $errors['code'] = lang('TesNilai.errCodeTaken');
        }

        if (! in_array($kind, self::KINDS, true)) {
            $errors['kind'] = lang('TesNilai.errKind');
        }

        $data = [
            'academic_year_id' => $academicYearId,
            'code'             => $code,
            'name'             => $name,
            'kind'             => $kind,
            'min_score'        => null,
            'max_score'        => null,
            'weight'           => null,
            'grade_options'    => null,
            'is_active'        => in_array($input['is_active'] ?? '0', ['1', 1, true, 'on'], true) ? 1 : 0,
        ];

        if ($kind === self::SCORE) {
            $numberError = lang('TesNilai.errNumber', [self::plain(self::VALUE_MIN), self::plain(self::VALUE_MAX)]);
            $min         = self::parseDecimal($input['min_score'] ?? null, self::VALUE_MIN, self::VALUE_MAX);
            $max         = self::parseDecimal($input['max_score'] ?? null, self::VALUE_MIN, self::VALUE_MAX);

            if ($min === null) {
                $errors['min_score'] = $numberError;
            }

            if ($max === null) {
                $errors['max_score'] = $numberError;
            } elseif ($min !== null && (float) $max <= (float) $min) {
                $errors['max_score'] = lang('TesNilai.errMinMax');
            }

            $rawWeight = trim((string) ($input['weight'] ?? ''));

            if ($rawWeight !== '') {
                $weight = self::parseDecimal($rawWeight, 0.0, self::WEIGHT_MAX);

                if ($weight === null || (float) $weight <= 0) {
                    $errors['weight'] = lang('TesNilai.errWeight', [self::plain(self::WEIGHT_MAX)]);
                } else {
                    $data['weight'] = $weight;
                }
            }

            $data['min_score'] = $min;
            $data['max_score'] = $max;
        } elseif ($kind === self::GRADE) {
            $options = self::parseOptions($input['grade_options'] ?? null);
            $error   = self::optionsError($options);

            if ($error !== null) {
                $errors['grade_options'] = $error;
            }

            $data['grade_options'] = $options;
        }

        if ($used && $existing !== null && ! isset($errors['kind']) && self::lockedChanged($existing, $data)) {
            $errors['kind'] = lang('TesNilai.errUsedLocked');
        }

        return ['data' => $data, 'errors' => $errors];
    }

    /**
     * A number with at most two decimals (a comma counts as the decimal mark) within [min, max], as a string with
     * two decimals ("87.50"); null when empty or not such a number.
     */
    public static function parseDecimal(mixed $value, float $min, float $max): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = str_replace(',', '.', trim((string) $value));

        if (preg_match('/\A-?\d{1,6}(?:\.\d{1,2})?\z/', $text) !== 1) {
            return null;
        }

        $number = round((float) $text, 2);

        if ($number < $min - 0.000001 || $number > $max + 0.000001) {
            return null;
        }

        return number_format($number, 2, '.', '');
    }

    /**
     * "87.50" → "87.5", "80.00" → "80" (for messages and the page).
     */
    public static function plain(float|int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $text = number_format((float) $value, 2, '.', '');

        return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
    }

    /**
     * Grade options from "A, B, C" (comma or new line) or a list; trimmed, empty ones dropped.
     *
     * @return list<string>
     */
    public static function parseOptions(mixed $value): array
    {
        $parts = is_array($value) ? $value : preg_split('/[,\n]/', is_scalar($value) ? (string) $value : '');

        return array_values(array_filter(
            array_map(static fn (mixed $part): string => is_scalar($part) ? trim((string) $part) : '', (array) $parts),
            static fn (string $part): bool => $part !== '',
        ));
    }

    /**
     * @param list<string> $options
     */
    private static function optionsError(array $options): ?string
    {
        if (count($options) < self::OPTIONS_MIN || count($options) > self::OPTIONS_MAX) {
            return lang('TesNilai.errOptionsCount', [self::OPTIONS_MIN, self::OPTIONS_MAX]);
        }

        foreach ($options as $option) {
            if (mb_strlen($option) > self::OPTION_LENGTH) {
                return lang('TesNilai.errOptionLength', [self::OPTION_LENGTH]);
            }
        }

        if (count(array_unique(array_map('mb_strtolower', $options))) !== count($options)) {
            return lang('TesNilai.errOptionsUnique');
        }

        return null;
    }

    /**
     * Whether kind, min, max or the options differ between a decoded row and new columns.
     *
     * @param array<string, mixed> $existing
     * @param array<string, mixed> $data
     */
    private static function lockedChanged(array $existing, array $data): bool
    {
        $number = static fn (mixed $value): ?string => $value === null || $value === '' ? null : number_format((float) $value, 2, '.', '');

        return (string) $existing['kind'] !== (string) $data['kind']
            || $number($existing['min_score'] ?? null) !== $number($data['min_score'])
            || $number($existing['max_score'] ?? null) !== $number($data['max_score'])
            || ($data['kind'] === self::GRADE && array_values((array) $existing['grade_options']) !== array_values((array) $data['grade_options']));
    }
}
