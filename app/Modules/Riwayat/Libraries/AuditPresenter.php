<?php

declare(strict_types=1);

namespace Modules\Riwayat\Libraries;

use App\Libraries\AuditLogger;
use CodeIgniter\Database\ConnectionInterface;
use DateTimeImmutable;
use Throwable;

/**
 * Turns raw audit_logs rows into plain Indonesian for the history pages:
 * event and subject labels, field labels, readable old/new values.
 *
 * Unknown events, subjects and fields fall back to a tidied version of the
 * raw key, so new modules show up readably before they add a label.
 */
class AuditPresenter
{
    /**
     * Colour of the event badge (text is always shown too).
     */
    private const EVENT_COLORS = [
        'created'          => 'green',
        'updated'          => 'blue',
        'deleted'          => 'red',
        'purged'           => 'red',
        'user_deactivated' => 'red',
        'user_activated'   => 'green',
        '2fa_failed'       => 'yellow',
        '2fa_disabled'     => 'yellow',
        '2fa_enabled'      => 'green',
    ];

    /**
     * Fields whose values are role keys (shown as role titles).
     */
    private const ROLE_FIELDS = ['roles', 'requiredRoles'];

    /**
     * Fields stored as 0/1 (shown as Ya/Tidak).
     */
    private const BOOL_FIELDS = ['active', 'languageEn', 'languageAr'];

    /**
     * Stored codes shown with the label the app already uses for them: "<event>.<field>", "<subject>.<field>"
     * or "<field>" (first match wins) => language group holding code => label. Modules add or override
     * entries with a `values` section in their Config/Audit.php.
     */
    private const VALUE_LABELS = [
        'registrations.status'     => 'Status.applicant',
        'student_documents.status' => 'Status.document',
        'academic_years.status'    => 'Pendaftaran.years.statuses',
        'test_assignments.status'  => 'Status.test',
        'test_assigned.status'     => 'Status.test',
        'test_moved.status'        => 'Status.test',
        'test_removed.status'      => 'Status.test',
        'test_attendance.status'   => 'Status.test',
        'document_status'          => 'Status.documents',
        'test_status'              => 'Status.test',
        'method'                   => 'Status.method',
        'channel'                  => 'Status.channel',
        'gender'                   => 'Status.gender',
        'contact_phone_owner'      => 'Pendaftar.owners',
        'relation'                 => 'Pendaftar.owners',
        'quota_mode'               => 'Pendaftaran.waves.quotaModes',
        'source'                   => 'Referensi.source',
        'ownership'                => 'Referensi.ownership',
        'kind'                     => 'Riwayat.values.kind',
        'due_self'                 => 'Riwayat.values.due',
        'due_assisted'             => 'Riwayat.values.due',
    ];

    /**
     * Fields holding the id of a row elsewhere, shown by that row's name: field => [table, name column].
     * test_sessions has no single name column (see sessionNames()).
     */
    private const ID_FIELDS = [
        'wave_id'            => ['registration_waves', 'name'],
        'class_type_id'      => ['class_types', 'name'],
        'academic_year_id'   => ['academic_years', 'name'],
        'origin_school_id'   => ['ref_sekolah', 'name'],
        'document_type_id'   => ['document_types', 'name'],
        'room_id'            => ['test_rooms', 'name'],
        'student_id'         => ['students', 'full_name'],
        'current_version_id' => ['student_document_versions', 'original_name'],
        'session_id'         => ['test_sessions', ''],
    ];

    /**
     * Fields holding a staff account id, shown by the account's name.
     */
    private const USER_FIELDS = ['created_by', 'received_by', 'verified_by', 'uploaded_by', 'recorded_by', 'assigned_by'];

    /**
     * @param array<string, string>                $roleTitles   Role key => title (Config\AuthGroups)
     * @param array<string, array<string, string>> $moduleLabels Labels from modules' Config/Audit.php,
     *                                                           by section (events, subjects, settingGroups, fields,
     *                                                           eventColors, boolFields)
     */
    public function __construct(private readonly array $roleTitles = [], private readonly array $moduleLabels = [])
    {
    }

    public static function fromConfig(): self
    {
        return new self(
            array_map(static fn (array $g): string => $g['title'], config('AuthGroups')->groups),
            self::moduleLabels(service('modules')->all()),
        );
    }

    /**
     * Collects Config/Audit.php of every module, switched on or off (old
     * history must stay readable). Riwayat's own language file wins on a clash.
     *
     * @param list<string> $modules
     *
     * @return array<string, array<string, string>>
     */
    public static function moduleLabels(array $modules, string $path = APPPATH . 'Modules'): array
    {
        $labels = [];

        foreach ($modules as $module) {
            $file = rtrim($path, '/') . '/' . $module . '/Config/Audit.php';
            $data = is_file($file) ? require $file : [];

            foreach (is_array($data) ? $data : [] as $section => $entries) {
                if (! is_array($entries)) {
                    continue;
                }

                $entries = array_map('strval', $entries);
                // Lists (boolFields) are joined; keyed sections keep the first label of a key.
                $labels[$section] = array_is_list($entries)
                    ? array_values(array_unique([...$labels[$section] ?? [], ...$entries]))
                    : ($labels[$section] ?? []) + $entries;
            }
        }

        return $labels;
    }

    public function eventLabel(string $event): string
    {
        return $this->lookup('Riwayat.events.' . $event, $event);
    }

    public function eventColor(string $event): string
    {
        return self::EVENT_COLORS[$event] ?? $this->moduleLabels['eventColors'][$event] ?? 'gray';
    }

    public function subjectLabel(?string $type): string
    {
        if ($type === null || $type === '') {
            return lang('Riwayat.noSubject');
        }

        return $this->lookup('Riwayat.subjects.' . $type, $type);
    }

    public function fieldLabel(string $field): string
    {
        // Translations of school texts (D-109): "motto_en" → "Slogan sekolah (English)".
        if (preg_match('/\A(.+)_(en|ar)\z/', $field, $m) === 1 && $this->lookup('Riwayat.fields.' . $field, '') === ''
            && $this->lookup('Riwayat.fields.' . $m[1], '') !== '') {
            return lang('Riwayat.translationField.' . $m[2], [$this->fieldLabel($m[1])]);
        }

        return $this->lookup('Riwayat.fields.' . $field, $field);
    }

    /**
     * Readable name of one record, e.g. "Pengguna · Siti Aminah" or "Pengaturan · Keamanan".
     *
     * @param array<int, string> $userNames user id => display name
     */
    public function subjectName(?string $type, ?string $id, array $userNames = []): string
    {
        if ($id === null || $id === '') {
            return $this->subjectLabel($type);
        }

        $name = match ($type) {
            'users'    => $userNames[(int) $id] ?? lang('Riwayat.deletedUser', [$id]),
            'settings' => $this->lookup('Riwayat.settingGroups.' . $id, $id),
            default    => '#' . $id,
        };

        return $this->subjectLabel($type) . ' · ' . $name;
    }

    /**
     * Decodes the JSON value columns of a row.
     *
     * @param array<string, mixed> $row
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public function values(array $row): array
    {
        $decode = static function (mixed $json): array {
            if (! is_string($json) || $json === '') {
                return [];
            }

            $data = json_decode($json, true);

            return is_array($data) ? $data : ['nilai' => $data];
        };

        return [$decode($row['old_values'] ?? null), $decode($row['new_values'] ?? null)];
    }

    /**
     * One line per changed field: label, old and new value as display text.
     *
     * @param array<string, mixed>                 $row
     * @param array<string, array<string, string>> $idNames names of referenced rows, from idNames()
     *
     * @return list<array{field: string, label: string, old: string|null, new: string|null}>
     */
    public function changes(array $row, array $idNames = []): array
    {
        $context     = ['subject' => (string) ($row['subject_type'] ?? ''), 'event' => (string) ($row['event'] ?? ''), 'ids' => $idNames];
        [$old, $new] = $this->values($row);
        $changes     = [];

        foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $field) {
            $field     = (string) $field;
            $changes[] = [
                'field' => $field,
                'label' => $this->fieldLabel($field),
                'old'   => array_key_exists($field, $old) ? $this->format($field, $old[$field], $context) : null,
                'new'   => array_key_exists($field, $new) ? $this->format($field, $new[$field], $context) : null,
            ];
        }

        return $changes;
    }

    /**
     * Short text for the list: the description, or the changed field labels.
     *
     * @param array<string, mixed> $row
     */
    public function summary(array $row): string
    {
        $description = trim((string) ($row['description'] ?? ''));

        if ($description !== '') {
            return $description;
        }

        $labels = array_column($this->changes($row), 'label');

        if ($labels === []) {
            return $this->eventLabel((string) $row['event']);
        }

        $shown = array_slice($labels, 0, 3);
        $more  = count($labels) - count($shown);

        $key = ($row['event'] ?? '') === 'created' ? 'Riwayat.createdFields' : 'Riwayat.changedFields';

        return lang($key, [implode(', ', $shown)]) . ($more > 0 ? ' ' . lang('Riwayat.andMore', [$more]) : '');
    }

    /**
     * Names of the rows and accounts a log row's values point to (wave_id, verified_by, ...), read in one
     * query per table. Tables of modules that are not installed are skipped; a missing row stays unnamed.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, array<string, string>> table ("users" for accounts) => id => name
     */
    public function idNames(array $row, ?ConnectionInterface $db = null): array
    {
        [$old, $new] = $this->values($row);
        $wanted      = [];

        foreach ([$old, $new] as $values) {
            foreach ($values as $field => $value) {
                $table = $this->idTable((string) $field);

                if ($table !== null && (is_int($value) || (is_string($value) && ctype_digit($value)))) {
                    $wanted[$table][] = (int) $value;
                }
            }
        }

        $db ??= db_connect();
        $names = [];

        foreach ($wanted as $table => $ids) {
            $ids = array_values(array_unique(array_filter($ids)));

            try {
                $names[$table] = match ($table) {
                    'users'         => $this->namesFrom($db, 'users', "COALESCE(NULLIF(full_name, ''), username)", $ids),
                    'test_sessions' => $this->sessionNames($db, $ids),
                    default         => $this->namesFrom($db, $table, $this->nameColumn($table), $ids),
                };
            } catch (Throwable) {
                // Table of a module that is not installed: the id stays as a number.
            }
        }

        return $names;
    }

    /**
     * Display text for one stored value. `$context` holds the log row's subject type and event (codes whose
     * meaning depends on them) and the names from idNames().
     *
     * @param array{subject?: string, event?: string, ids?: array<string, array<string, string>>} $context
     */
    public function format(string $field, mixed $value, array $context = []): string
    {
        if ($value === null || $value === '' || $value === []) {
            return lang('Riwayat.empty');
        }

        if ($value === AuditLogger::REDACTED) {
            return lang('Riwayat.hidden');
        }

        if ($this->isBool($field) && in_array((string) $value, ['0', '1'], true)) {
            $value = (string) $value === '1';
        }

        if (is_bool($value)) {
            return $value ? lang('App.yes') : lang('App.no');
        }

        if (is_array($value)) {
            if (in_array($field, self::ROLE_FIELDS, true)) {
                $value = array_map(fn (mixed $v): mixed => is_string($v) ? ($this->roleTitles[$v] ?? $v) : $v, $value);
            }

            if (array_is_list($value) && array_filter($value, is_scalar(...)) === $value) {
                return implode(', ', array_map('strval', $value));
            }

            // Nested or keyed values read as "Label: value; Label: value", never as raw JSON.
            $parts = [];

            foreach ($value as $key => $item) {
                $text    = $this->format(is_string($key) ? $key : $field, $item, $context);
                $parts[] = is_string($key) ? $this->fieldLabel($key) . ': ' . $text : $text;
            }

            return implode('; ', $parts);
        }

        $text = (string) $value;

        if (preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/', $text) === 1) {
            return tanggal_indo(new DateTimeImmutable($text), true);
        }

        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $text) === 1 && strtotime($text) !== false) {
            return tanggal_indo(new DateTimeImmutable($text));
        }

        $table = $this->idTable($field);

        if ($table !== null && ctype_digit($text)) {
            // Looked up and not found: the row was deleted. Not looked up (list summary): just the number.
            return isset($context['ids'][$table]) ? ($context['ids'][$table][$text] ?? lang('Riwayat.missingRecord', [$text])) : '#' . $text;
        }

        $group = $this->valueGroup($field, $context['subject'] ?? '', $context['event'] ?? '');

        if ($group !== null && preg_match('/\A[A-Za-z0-9_]+\z/', $text) === 1) {
            $label = lang($group . '.' . $text);

            return is_string($label) && $label !== $group . '.' . $text ? $label : $text;
        }

        return $text;
    }

    private function isBool(string $field): bool
    {
        return in_array($field, self::BOOL_FIELDS, true)
            || in_array($field, $this->moduleLabels['boolFields'] ?? [], true)
            || preg_match('/\A(is|has)_[a-z_]+\z/', $field) === 1;
    }

    /**
     * Language group of a field's codes, if it has one.
     */
    private function valueGroup(string $field, string $subject, string $event): ?string
    {
        $labels = ($this->moduleLabels['values'] ?? []) + self::VALUE_LABELS;

        foreach ([$event . '.' . $field, $subject . '.' . $field, $field] as $key) {
            if (isset($labels[$key])) {
                return $labels[$key];
            }
        }

        return null;
    }

    /**
     * Table whose row a field's value is the id of ("users" for staff accounts).
     */
    private function idTable(string $field): ?string
    {
        if (in_array($field, self::USER_FIELDS, true)) {
            return 'users';
        }

        return isset(self::ID_FIELDS[$field]) ? self::ID_FIELDS[$field][0] : null;
    }

    private function nameColumn(string $table): string
    {
        foreach (self::ID_FIELDS as [$known, $column]) {
            if ($known === $table) {
                return $column;
            }
        }

        return 'id';
    }

    /**
     * @param list<int> $ids
     *
     * @return array<string, string>
     */
    private function namesFrom(ConnectionInterface $db, string $table, string $column, array $ids): array
    {
        $rows = $db->table($table)->select('id, ' . $column . ' AS label', false)->whereIn('id', $ids)->get()->getResultArray();

        return array_column(array_map(static fn (array $r): array => ['id' => (string) $r['id'], 'label' => (string) $r['label']], $rows), 'label', 'id');
    }

    /**
     * Test sessions by their name, or date, start time and room: "Rabu, 13 Januari 2027 07.30 · Ruang 1".
     *
     * @param list<int> $ids
     *
     * @return array<string, string>
     */
    private function sessionNames(ConnectionInterface $db, array $ids): array
    {
        $rows = $db->table('test_sessions s')
            ->select('s.id, s.label, s.test_date, s.starts_at, r.name AS room')
            ->join('test_rooms r', 'r.id = s.room_id', 'left')
            ->whereIn('s.id', $ids)
            ->get()->getResultArray();
        $names = [];

        foreach ($rows as $r) {
            $when = trim(tanggal_indo((string) $r['test_date']) . ' ' . str_replace(':', '.', substr((string) $r['starts_at'], 0, 5)));
            $name = trim((string) ($r['label'] ?? '')) !== '' ? (string) $r['label'] : $when;

            $names[(string) $r['id']] = $name . (empty($r['room']) ? '' : ' · ' . $r['room']);
        }

        return $names;
    }

    private function lookup(string $key, string $fallback): string
    {
        $text = lang($key);

        if ($text !== $key) {
            return $text;
        }

        // Riwayat.<section>.<name>: fall back to the labels a module declares.
        $parts = explode('.', $key, 3);

        return $this->moduleLabels[$parts[1] ?? ''][$parts[2] ?? '']
            ?? ucfirst(str_replace(['_', '-', '.'], ' ', $fallback));
    }
}
