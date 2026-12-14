<?php

declare(strict_types=1);

namespace App\Libraries\Branding;

use CodeIgniter\Database\BaseConnection;
use Config\Pendaftaran;
use DateTimeImmutable;
use Modules\Berkas\Database\Seeds\InstallSeeder;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Services\RegistrationNumber;
use Modules\Pendaftaran\Services\WaveRules;
use Throwable;

/**
 * Loads a school's setup from a branding pack's setup.json (spmb:branding): classes with their extra
 * statements (D-115, D-116), statements for every class, the registration number format and counter scope
 * (D-117), the kind and due dates of existing document types (D-118) and the waves of an academic year
 * (D-121). Keys are the column or setting names; keys starting with "_" are notes and ignored:
 *
 *   {"classes": [{"code": 2, "name": "Kelas Tahfidz", "name_en": "…", "is_active": true, "sort_order": 2,
 *                 "statements": [{"code": "siap_mondok", "text": "…", "text_en": "…", "is_required": true}]}],
 *    "statements": [{"code": "data_benar", "text": "…"}],
 *    "registration": {"numberFormat": "{YY}{G}{K}{NNN}", "numberScope": "year"},
 *    "documentTypes": [{"code": "kk", "kind": "paper", "due_self": "reregistration", "due_assisted": "registration"}],
 *    "waves": {"2027/2028": [{"number": 1, "opens_at": "2027-01-01 00:00", "closes_at": "2027-02-28 23:59"}]}}
 *
 * The school's own changes win: a class, statement or wave is added only when missing (matched by class
 * code, class + statement code, year + wave number; deleted rows count as present), otherwise it is left
 * as it is ("sudah ada, tidak diubah"). A document type is never created or deleted; a field is changed
 * only while it still holds the install default (Berkas InstallSeeder). A setting is changed only while it
 * still holds the config default. With $update (spmb:branding --perbarui-setup) existing rows and settings
 * take the file's values. The whole file is checked first and written in one transaction: on any problem
 * SetupRejected is thrown and nothing is written. Every change goes through the audited models, settings
 * through the audit log like the settings page.
 */
final class SetupLoader
{
    public const STATUS_ADDED    = 'ditambahkan';
    public const STATUS_UPDATED  = 'diperbarui';
    public const STATUS_KEPT     = 'sudah ada, tidak diubah';
    public const STATUS_SAME     = 'sudah sesuai';
    public const STATUS_SKIPPED  = 'tidak ada di instalasi ini, dilewati';
    private const TOP_KEYS       = ['classes', 'statements', 'registration', 'documentTypes', 'waves'];
    private const CLASS_KEYS     = ['code', 'name', 'name_en', 'name_ar', 'description', 'description_en', 'description_ar', 'is_active', 'sort_order', 'statements'];
    private const STATEMENT_KEYS = ['code', 'text', 'text_en', 'text_ar', 'is_required', 'is_active', 'sort_order'];
    private const DOCUMENT_KEYS  = ['code', 'kind', 'in_form', 'due_self', 'due_assisted', 'show_on_card', 'is_required', 'may_follow', 'max_size_kb'];
    private const WAVE_KEYS      = [
        'number', 'name', 'name_en', 'name_ar', 'opens_at', 'closes_at', 'quota', 'quota_mode', 'online_quota', 'announcement_at',
        'reregistration_starts_at', 'reregistration_ends_at', 'test_schedule_pending', 'description', 'description_en', 'description_ar', 'is_active',
    ];
    private const SETTING_KEYS = ['numberFormat', 'numberScope'];
    private const SCOPES       = ['year', 'never'];

    /**
     * Lines for the command output: [text, colour or null].
     *
     * @var list<array{0: string, 1: string|null}>
     */
    private array $lines = [];

    /**
     * @var array<string, int>
     */
    private array $counts = [];

    private BaseConnection $db;

    public function __construct(private readonly bool $update = false, ?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
        $this->reset();
    }

    /**
     * @return list<array{0: string, 1: string|null}>
     */
    public function lines(): array
    {
        return $this->lines;
    }

    /**
     * Rows and settings per status (STATUS_* constants).
     *
     * @return array<string, int>
     */
    public function counts(): array
    {
        return $this->counts;
    }

    /**
     * Checks and loads a decoded setup.json. Throws SetupRejected (nothing written) on bad input.
     *
     * @param array<string, mixed> $data
     */
    public function load(array $data): void
    {
        $this->reset();
        $setup = $this->validate($data);

        $this->db->transBegin();

        try {
            foreach ($setup['classes'] as $class) {
                $this->applyClass($class);
            }

            foreach ($setup['statements'] as $statement) {
                $this->applyStatement(null, 'semua kelas', $statement);
            }

            if ($setup['classes'] !== [] && model(ClassTypeModel::class, false)->active() === []) {
                throw new SetupRejected('paling sedikit satu kelas harus aktif.');
            }

            foreach ($setup['documentTypes'] as $type) {
                $this->applyDocumentType($type);
            }

            foreach ($setup['waves'] as $code => $waves) {
                $this->applyWaves((string) $code, $waves);
            }

            // Settings last: the settings cache cannot be rolled back, so nothing may fail after them.
            $this->applySettings($setup['registration']);

            if ($this->db->transStatus() === false) {
                throw new SetupRejected('database menolak perubahan.');
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            $this->reset();

            throw $e instanceof SetupRejected ? $e : new SetupRejected($e->getMessage(), 0, $e);
        }
    }

    private function reset(): void
    {
        $this->lines  = [];
        $this->counts = array_fill_keys([self::STATUS_ADDED, self::STATUS_UPDATED, self::STATUS_KEPT, self::STATUS_SAME, self::STATUS_SKIPPED], 0);
    }

    private function report(string $label, string $status): void
    {
        $this->counts[$status]++;
        $colour = match ($status) {
            self::STATUS_ADDED, self::STATUS_UPDATED => 'green',
            self::STATUS_KEPT, self::STATUS_SKIPPED  => 'yellow',
            default                                  => null,
        };
        $this->lines[] = ['  ' . $label . ': ' . $status . '.', $colour];
    }

    // ---------------------------------------------------------------- checks (no database writes)

    /**
     * @param array<string, mixed> $data
     *
     * @return array{classes: list<array<string, mixed>>, statements: list<array<string, mixed>>, registration: array<string, string>, documentTypes: list<array<string, mixed>>, waves: array<string, list<array<string, mixed>>>}
     */
    private function validate(array $data): array
    {
        $this->keys($data, self::TOP_KEYS, 'setup.json');
        $setup = ['classes' => [], 'statements' => [], 'registration' => [], 'documentTypes' => [], 'waves' => []];

        foreach ($this->items($data, 'classes', 'classes') as $i => $item) {
            $class = $this->validateClass($item, 'classes #' . ($i + 1));

            if (in_array($class['row']['code'], array_column(array_column($setup['classes'], 'row'), 'code'), true)) {
                throw new SetupRejected("classes: kode kelas {$class['row']['code']} dipakai dua kali.");
            }

            $setup['classes'][] = $class;
        }

        $setup['statements'] = $this->validateStatements($this->items($data, 'statements', 'statements'), 'statements');

        if (array_key_exists('registration', $data)) {
            $setup['registration'] = $this->validateSettings($data['registration']);
        }

        foreach ($this->items($data, 'documentTypes', 'documentTypes') as $i => $item) {
            $type = $this->validateDocumentType($item, 'documentTypes #' . ($i + 1));

            if (in_array($type['code'], array_column($setup['documentTypes'], 'code'), true)) {
                throw new SetupRejected("documentTypes: kode berkas {$type['code']} dipakai dua kali.");
            }

            $setup['documentTypes'][] = $type;
        }

        if (count(array_filter($setup['documentTypes'], static fn (array $t): bool => ($t['show_on_card'] ?? 0) === 1)) > 1) {
            throw new SetupRejected('documentTypes: hanya satu jenis berkas yang boleh dicetak di kartu (show_on_card).');
        }

        if (array_key_exists('waves', $data)) {
            if (! is_array($data['waves']) || ($data['waves'] !== [] && array_is_list($data['waves']))) {
                throw new SetupRejected('waves harus berupa daftar per tahun ajaran, misalnya {"2027/2028": [...]}.');
            }

            foreach ($data['waves'] as $code => $items) {
                $code = (string) $code;

                if (str_starts_with($code, '_')) {
                    continue;
                }

                if (AcademicYearModel::validCode($code) !== $code) {
                    throw new SetupRejected("waves: tahun ajaran \"{$code}\" tidak valid (contoh 2027/2028).");
                }

                if (! is_array($items) || ! array_is_list($items)) {
                    throw new SetupRejected("waves {$code}: isinya harus daftar gelombang.");
                }

                $waves = [];

                foreach ($items as $i => $item) {
                    $wave = $this->validateWave($item, "waves {$code} #" . ($i + 1));

                    if (in_array($wave['number'], array_column($waves, 'number'), true)) {
                        throw new SetupRejected("waves {$code}: nomor gelombang {$wave['number']} dipakai dua kali.");
                    }

                    $waves[] = $wave;
                }

                $setup['waves'][$code] = $waves;
            }
        }

        return $setup;
    }

    /**
     * @return array{row: array<string, mixed>, statements: list<array<string, mixed>>}
     */
    private function validateClass(mixed $item, string $where): array
    {
        $item = $this->object($item, $where);
        $this->keys($item, self::CLASS_KEYS, $where);
        $code = $this->int($item, 'code', $where, 0, 9, null);
        $row  = [
            'code'           => $code,
            'name'           => $this->text($item, 'name', $where, 60, true),
            'name_en'        => $this->text($item, 'name_en', $where, 60),
            'name_ar'        => $this->text($item, 'name_ar', $where, 60),
            'description'    => $this->text($item, 'description', $where, 1000),
            'description_en' => $this->text($item, 'description_en', $where, 1000),
            'description_ar' => $this->text($item, 'description_ar', $where, 1000),
            'is_active'      => $this->flag($item, 'is_active', $where, 1),
            'sort_order'     => $this->int($item, 'sort_order', $where, 0, 65535, $code),
        ];
        $statements = $this->validateStatements(array_key_exists('statements', $item) ? $this->listOf($item['statements'], $where . ' statements') : [], $where . ' statements');

        return ['row' => $row, 'statements' => $statements];
    }

    /**
     * @param list<mixed> $items
     *
     * @return list<array<string, mixed>>
     */
    private function validateStatements(array $items, string $where): array
    {
        $rows = [];

        foreach ($items as $i => $item) {
            $at   = $where . ' #' . ($i + 1);
            $item = $this->object($item, $at);
            $this->keys($item, self::STATEMENT_KEYS, $at);
            $code = $this->text($item, 'code', $at, 40, true);

            if (preg_match('/\A[a-z0-9_]+\z/', (string) $code) !== 1) {
                throw new SetupRejected("{$at}: code hanya boleh huruf kecil, angka dan garis bawah.");
            }

            if (in_array($code, array_column($rows, 'code'), true)) {
                throw new SetupRejected("{$at}: kode pernyataan {$code} dipakai dua kali.");
            }

            $rows[] = [
                'code'        => $code,
                'text'        => $this->text($item, 'text', $at, 1000, true),
                'text_en'     => $this->text($item, 'text_en', $at, 1000),
                'text_ar'     => $this->text($item, 'text_ar', $at, 1000),
                'is_required' => $this->flag($item, 'is_required', $at, 1),
                'is_active'   => $this->flag($item, 'is_active', $at, 1),
                'sort_order'  => $this->int($item, 'sort_order', $at, 0, 65535, $i + 1),
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    private function validateSettings(mixed $item): array
    {
        $item = $this->object($item, 'registration');
        $this->keys($item, self::SETTING_KEYS, 'registration');
        $values = [];

        if (array_key_exists('numberFormat', $item)) {
            $format = $this->text($item, 'numberFormat', 'registration', 40, true);

            if (! RegistrationNumber::isValidFormat((string) $format)) {
                throw new SetupRejected("registration: numberFormat \"{$format}\" bukan format nomor yang valid (contoh {YY}{G}{K}{NNN}).");
            }

            $values['numberFormat'] = (string) $format;
        }

        if (array_key_exists('numberScope', $item)) {
            $scope = $this->text($item, 'numberScope', 'registration', 5, true);

            if (! in_array($scope, self::SCOPES, true)) {
                throw new SetupRejected('registration: numberScope harus "year" atau "never".');
            }

            $values['numberScope'] = (string) $scope;
        }

        return $values;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDocumentType(mixed $item, string $where): array
    {
        $item = $this->object($item, $where);
        $this->keys($item, self::DOCUMENT_KEYS, $where);
        $code = (string) $this->text($item, 'code', $where, 40, true);
        $row  = ['code' => $code];

        if (preg_match('/\A[a-z0-9-]+\z/', $code) !== 1) {
            throw new SetupRejected("{$where}: code hanya boleh huruf kecil, angka dan tanda minus.");
        }

        foreach (['kind' => DocumentTypeModel::KINDS, 'due_self' => DocumentTypeModel::DUE, 'due_assisted' => DocumentTypeModel::DUE] as $key => $allowed) {
            if (array_key_exists($key, $item)) {
                $value = $this->text($item, $key, $where, 16, true);

                if (! in_array($value, $allowed, true)) {
                    throw new SetupRejected("{$where}: {$key} harus salah satu dari " . implode(', ', $allowed) . '.');
                }

                $row[$key] = $value;
            }
        }

        foreach (['in_form', 'show_on_card', 'is_required', 'may_follow'] as $key) {
            if (array_key_exists($key, $item)) {
                $row[$key] = $this->flag($item, $key, $where, 0);
            }
        }

        if (array_key_exists('max_size_kb', $item)) {
            $row['max_size_kb'] = $this->int($item, 'max_size_kb', $where, 100, 10240, null);
        }

        if (count($row) === 1) {
            throw new SetupRejected("{$where}: tidak ada yang diatur untuk berkas {$code}.");
        }

        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateWave(mixed $item, string $where): array
    {
        $item = $this->object($item, $where);
        $this->keys($item, self::WAVE_KEYS, $where);
        $number = (int) $this->int($item, 'number', $where, 1, 9, null);
        $mode   = $this->text($item, 'quota_mode', $where, 12) ?? 'none';

        if (! in_array($mode, RegistrationWaveModel::QUOTA_MODES, true)) {
            throw new SetupRejected("{$where}: quota_mode harus salah satu dari " . implode(', ', RegistrationWaveModel::QUOTA_MODES) . '.');
        }

        $wave = [
            'number'                   => $number,
            'name'                     => $this->text($item, 'name', $where, 60) ?? lang('Pendaftaran.waves.nameDefault', [$number]),
            'name_en'                  => $this->text($item, 'name_en', $where, 60),
            'name_ar'                  => $this->text($item, 'name_ar', $where, 60),
            'opens_at'                 => $this->dateTime($item, 'opens_at', $where, true, false),
            'closes_at'                => $this->dateTime($item, 'closes_at', $where, true, true),
            'quota'                    => $this->int($item, 'quota', $where, 1, 99999, null),
            'quota_mode'               => $mode,
            'online_quota'             => $this->int($item, 'online_quota', $where, 1, 99999, null),
            'announcement_at'          => $this->dateTime($item, 'announcement_at', $where, false, false),
            'reregistration_starts_at' => $this->dateTime($item, 'reregistration_starts_at', $where, false, false),
            'reregistration_ends_at'   => $this->dateTime($item, 'reregistration_ends_at', $where, false, true),
            'test_schedule_pending'    => $this->flag($item, 'test_schedule_pending', $where, 0),
            'description'              => $this->text($item, 'description', $where, 1000),
            'description_en'           => $this->text($item, 'description_en', $where, 1000),
            'description_ar'           => $this->text($item, 'description_ar', $where, 1000),
            'is_active'                => $this->flag($item, 'is_active', $where, 1),
        ];

        if ($wave['closes_at'] <= $wave['opens_at']) {
            throw new SetupRejected("{$where}: closes_at harus sesudah opens_at.");
        }

        if ($mode === 'close' && $wave['quota'] === null) {
            throw new SetupRejected("{$where}: quota_mode close butuh quota.");
        }

        if ($mode === 'online_limit' && $wave['online_quota'] === null) {
            throw new SetupRejected("{$where}: quota_mode online_limit butuh online_quota.");
        }

        if ($mode !== 'online_limit' && $wave['online_quota'] !== null) {
            throw new SetupRejected("{$where}: online_quota hanya dipakai dengan quota_mode online_limit.");
        }

        return $wave;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<mixed>
     */
    private function items(array $data, string $key, string $where): array
    {
        return array_key_exists($key, $data) ? $this->listOf($data[$key], $where) : [];
    }

    /**
     * @return list<mixed>
     */
    private function listOf(mixed $value, string $where): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            throw new SetupRejected("{$where} harus berupa daftar [ ... ].");
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function object(mixed $value, string $where): array
    {
        if (! is_array($value) || ($value !== [] && array_is_list($value))) {
            throw new SetupRejected("{$where} harus berupa objek { ... }.");
        }

        return $value;
    }

    /**
     * Unknown keys are refused, so a typo never goes unnoticed; "_…" keys are notes.
     *
     * @param array<string, mixed> $item
     * @param list<string>         $allowed
     */
    private function keys(array $item, array $allowed, string $where): void
    {
        foreach (array_keys($item) as $key) {
            if (! str_starts_with((string) $key, '_') && ! in_array($key, $allowed, true)) {
                throw new SetupRejected("{$where}: kolom \"{$key}\" tidak dikenal.");
            }
        }
    }

    /**
     * @param array<string, mixed> $item
     */
    private function text(array $item, string $key, string $where, int $max, bool $required = false): ?string
    {
        $value = $item[$key] ?? null;

        if ($value !== null && ! is_string($value)) {
            throw new SetupRejected("{$where}: {$key} harus berupa teks.");
        }

        $value = $value === null ? '' : trim($value);

        if ($value === '') {
            if ($required) {
                throw new SetupRejected("{$where}: {$key} wajib diisi.");
            }

            return null;
        }

        if (mb_strlen($value) > $max) {
            throw new SetupRejected("{$where}: {$key} paling panjang {$max} karakter.");
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $item
     */
    private function int(array $item, string $key, string $where, int $min, int $max, ?int $default): ?int
    {
        $value = $item[$key] ?? null;

        if ($value === null) {
            if ($default === null && in_array($key, ['code', 'number', 'max_size_kb'], true)) {
                throw new SetupRejected("{$where}: {$key} wajib diisi.");
            }

            return $default;
        }

        if (! is_int($value) || $value < $min || $value > $max) {
            throw new SetupRejected("{$where}: {$key} harus bilangan bulat {$min} sampai {$max}.");
        }

        return $value;
    }

    /**
     * true/false (or 1/0) → 1/0.
     *
     * @param array<string, mixed> $item
     */
    private function flag(array $item, string $key, string $where, int $default): int
    {
        $value = $item[$key] ?? null;

        if ($value === null) {
            return $default;
        }

        if (! is_bool($value) && $value !== 0 && $value !== 1) {
            throw new SetupRejected("{$where}: {$key} harus true atau false.");
        }

        return (int) $value;
    }

    /**
     * "YYYY-MM-DD HH:MM[:SS]" in WIB. Without seconds a closing time ends at :59 (D-145).
     *
     * @param array<string, mixed> $item
     */
    private function dateTime(array $item, string $key, string $where, bool $required, bool $endOfMinute): ?string
    {
        $value = $this->text($item, $key, $where, 19, $required);

        if ($value === null) {
            return null;
        }

        if (preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}\z/', $value) === 1) {
            $value .= $endOfMinute ? ':59' : ':00';
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);

        if ($parsed === false || $parsed->format('Y-m-d H:i:s') !== $value) {
            throw new SetupRejected("{$where}: {$key} \"{$value}\" harus tanggal dan jam, misalnya 2027-01-01 08:00.");
        }

        return $value;
    }

    // ---------------------------------------------------------------- writes (inside the transaction)

    /**
     * @param array{row: array<string, mixed>, statements: list<array<string, mixed>>} $class
     */
    private function applyClass(array $class): void
    {
        $model = model(ClassTypeModel::class, false);
        $row   = $class['row'];
        $label = "Kelas {$row['code']} ({$row['name']})";
        $found = $model->withDeleted()->where('code', $row['code'])->first();

        if ($found === null) {
            $id = $model->insert($row);

            if ($id === false) {
                throw new SetupRejected($label . ': ' . implode(' ', $model->errors()));
            }

            $this->report($label, self::STATUS_ADDED);
        } else {
            $id = (int) $found['id'];
            $this->applyExisting($model, $found, $row, $label);

            if ($found['deleted_at'] !== null) {
                // A class the school deleted keeps its statements as they are.
                return;
            }
        }

        foreach ($class['statements'] as $statement) {
            $this->applyStatement((int) $id, $label, $statement);
        }
    }

    /**
     * @param array<string, mixed> $statement
     */
    private function applyStatement(?int $classId, string $owner, array $statement): void
    {
        $model = model(ClassStatementModel::class, false);
        $label = "Pernyataan {$statement['code']} ({$owner})";
        $found = $model->withDeleted()->where('class_type_id', $classId)->where('code', $statement['code'])->first();

        if ($found !== null) {
            $this->applyExisting($model, $found, $statement, $label);

            return;
        }

        if ($model->insert(['class_type_id' => $classId] + $statement) === false) {
            throw new SetupRejected($label . ': ' . implode(' ', $model->errors()));
        }

        $this->report($label, self::STATUS_ADDED);
    }

    /**
     * Rule for rows that exist: left as they are, unless --perbarui-setup (then changed fields only).
     * Deleted rows are never brought back.
     *
     * @param array<string, mixed> $found
     * @param array<string, mixed> $wanted
     */
    private function applyExisting(ClassStatementModel|ClassTypeModel|RegistrationWaveModel $model, array $found, array $wanted, string $label, ?callable $check = null): void
    {
        if (! $this->update || $found['deleted_at'] !== null) {
            $this->report($label, self::STATUS_KEPT);

            return;
        }

        $diff = self::diff($found, $wanted);

        if ($diff === []) {
            $this->report($label, self::STATUS_SAME);

            return;
        }

        if ($check !== null) {
            $check();
        }

        if ($model->update((int) $found['id'], $diff) === false) {
            throw new SetupRejected($label . ': ' . implode(' ', $model->errors()));
        }

        $this->report($label, self::STATUS_UPDATED);
    }

    /**
     * @param array<string, mixed> $type
     */
    private function applyDocumentType(array $type): void
    {
        $model = model(DocumentTypeModel::class, false);
        $code  = (string) $type['code'];
        $label = "Berkas {$code}";
        $found = $model->where('code', $code)->first();

        if ($found === null) {
            $this->report($label, self::STATUS_SKIPPED);

            return;
        }

        $wanted = $type;
        unset($wanted['code']);
        $merged = $wanted + $found;
        $upload = ($merged['kind'] ?? 'upload') === 'upload';

        if (! $upload && ((int) $merged['in_form'] === 1 || (int) $merged['show_on_card'] === 1)) {
            throw new SetupRejected("{$label}: berkas kertas (paper) tidak bisa diminta di formulir (in_form) atau dicetak di kartu (show_on_card).");
        }

        if ((int) $merged['in_form'] === 1 && $merged['due_self'] !== 'registration') {
            throw new SetupRejected("{$label}: berkas di formulir (in_form) harus due_self \"registration\".");
        }

        if ((int) $merged['show_on_card'] === 1 && array_diff(DocumentTypeModel::extensionsOf($merged), ['jpg', 'jpeg', 'png']) !== []) {
            throw new SetupRejected("{$label}: hanya berkas foto JPG/PNG yang bisa dicetak di kartu (show_on_card).");
        }

        $diff = self::diff($found, $wanted);

        if ($diff === []) {
            $this->report($label, self::STATUS_SAME);

            return;
        }

        $defaults = array_column(InstallSeeder::DEFAULTS, null, 'code')[$code] ?? null;
        $pristine = $defaults !== null && array_filter(
            array_keys($diff),
            static fn (string $key): bool => ! array_key_exists($key, $defaults) || (string) $found[$key] !== (string) $defaults[$key],
        ) === [];

        if (! $this->update && ! $pristine) {
            $this->report($label, self::STATUS_KEPT);

            return;
        }

        $model->update((int) $found['id'], $diff);

        if ((int) ($diff['show_on_card'] ?? 0) === 1) {
            // One card photo only, as on the settings page (each change audited by the model).
            foreach ($model->where('show_on_card', 1)->where('id !=', (int) $found['id'])->findAll() as $other) {
                $model->update((int) $other['id'], ['show_on_card' => 0]);
            }
        }

        $this->report($label, self::STATUS_UPDATED);
    }

    /**
     * @param list<array<string, mixed>> $waves
     */
    private function applyWaves(string $code, array $waves): void
    {
        $year = model(AcademicYearModel::class, false)->byCode($code);

        if ($year === null) {
            throw new SetupRejected("waves: tahun ajaran {$code} belum ada. Buat dulu di Pengaturan → Tahun Ajaran.");
        }

        $model = model(RegistrationWaveModel::class, false);
        $rules = new WaveRules($model);

        foreach ($waves as $wave) {
            $data  = ['academic_year_id' => (int) $year['id']] + $wave;
            $label = "{$wave['name']} ({$code})";
            $found = $model->withDeleted()->where('academic_year_id', (int) $year['id'])->where('number', $wave['number'])->first();
            $check = static function (?int $exceptId) use ($rules, $data, $label): void {
                $errors = $rules->check($data, $exceptId);

                if ($errors !== []) {
                    throw new SetupRejected($label . ': ' . implode(' ', array_unique($errors)));
                }
            };

            if ($found !== null) {
                $this->applyExisting($model, $found, $data, $label, static fn () => $check((int) $found['id']));

                continue;
            }

            $check(null);

            if ($model->insert($data) === false) {
                throw new SetupRejected($label . ': ' . implode(' ', $model->errors()));
            }

            $this->report($label, self::STATUS_ADDED);
        }
    }

    /**
     * @param array<string, string> $values
     */
    private function applySettings(array $values): void
    {
        $defaults = new Pendaftaran();
        $old      = [];
        $new      = [];

        foreach ($values as $key => $value) {
            $label   = $key === 'numberFormat' ? 'Format nomor pendaftaran' : 'Nomor mulai dari 1 lagi';
            $current = (string) setting('Pendaftaran.' . $key);

            if ($current === $value) {
                $this->report($label, self::STATUS_SAME);

                continue;
            }

            if (! $this->update && $current !== (string) $defaults->{$key}) {
                $this->report($label, self::STATUS_KEPT);

                continue;
            }

            setting('Pendaftaran.' . $key, $value);
            $old[$key] = $current;
            $new[$key] = $value;
            $this->report($label . " ({$value})", self::STATUS_UPDATED);
        }

        if ($new !== []) {
            service('audit')->log('settings_updated', 'settings', 'Pendaftaran', $old, $new, 'Pengaturan pendaftaran dimuat dari paket branding');
        }
    }

    /**
     * Columns of $wanted whose value differs from the stored row (compared as text, NULL as empty).
     *
     * @param array<string, mixed> $found
     * @param array<string, mixed> $wanted
     *
     * @return array<string, mixed>
     */
    private static function diff(array $found, array $wanted): array
    {
        return array_filter(
            $wanted,
            static fn (mixed $value, string $key): bool => (string) ($found[$key] ?? '') !== (string) ($value ?? ''),
            ARRAY_FILTER_USE_BOTH,
        );
    }
}
