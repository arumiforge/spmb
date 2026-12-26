<?php

declare(strict_types=1);

namespace App\Modules\Riwayat\Support;

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Forms\FieldCatalogue;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\Flow;
use App\Modules\Pengaturan\Models\FormDefinition;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengguna\Support\InterviewAccess;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\ModelAuditor;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleRegistry;
use App\Platform\Settings\SettingsCatalogue;
use BackedEnum;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Turns the stored values of one audit row into labels and readable lines before and after (D-152). The casts of the
 * audited model tell what a value is (choice, date, moment, list), so a new audited model reads well without changes
 * here; only its labels go in lang/id/Riwayat.php. ProtectedFields decides what is left out or hidden, on the server.
 *
 * @phpstan-type Shown array{lines: list<string>, hidden: bool}
 * @phpstan-type Change array{label: string, before: Shown|null, after: Shown|null}
 */
final readonly class FieldChanges
{
    /** Fields that hold the id of another record. */
    private const array REFERENCES = [
        'wave_id' => RegistrationWave::class, 'gelombang' => RegistrationWave::class,
        'class_type_id' => ClassType::class, 'kelas' => ClassType::class,
        'academic_year_id' => AcademicYear::class, 'tahun' => AcademicYear::class,
        'document_type_id' => DocumentType::class,
        'room_id' => TestRoom::class,
        'received_by' => User::class, 'verified_by' => User::class, 'created_by' => User::class, 'published_by' => User::class,
    ];

    /** Choices of audited values that are not a cast of a model. */
    private const array CHOICES = [
        'roles' => SchoolRole::class,
        'interview_access' => InterviewAccess::class,
        'status' => RegistrationStatus::class,
        'berkas' => DocumentProgress::class,
        'security.two_factor_required_roles' => SchoolRole::class,
        'tes.eligible_statuses' => RegistrationStatus::class,
    ];

    /** Events on a registration whose values are those of its test seat, not of the registration itself. */
    private const array SEAT_EVENTS = [
        AuditEvent::TestAllocated,
        AuditEvent::TestAssigned,
        AuditEvent::TestMoved,
        AuditEvent::TestRemoved,
        AuditEvent::TestAttendance,
    ];

    private const array LANGUAGES = ['id', 'en', 'ar'];

    public function __construct(private SettingsCatalogue $settings, private ModuleRegistry $modules, private Text $text) {}

    /**
     * Labels of the changed fields, for the list.
     *
     * @return list<string>
     */
    public function labels(AuditLog $row): array
    {
        if ($row->auditable_type === RecordKind::Setting->type()) {
            return [];
        }

        return array_values(array_unique(array_map(
            fn (string $field): string => $this->label($row->auditable_type, $field),
            $this->fields($row),
        )));
    }

    /**
     * @return list<Change>
     */
    public function of(AuditLog $row, bool $seesApplicants): array
    {
        $changes = [];
        $type = in_array($row->event, self::SEAT_EVENTS, true) ? TestAssignment::class : $row->auditable_type;

        foreach ($this->fields($row) as $field) {
            $before = $row->old_values[$field] ?? null;
            $after = $row->new_values[$field] ?? null;

            if ($field === 'custom_fields') {
                array_push($changes, ...$this->answers($row, $before, $after, $seesApplicants));

                continue;
            }

            $changes[] = [
                'label' => $this->label($type, $field),
                'before' => $row->old_values === null ? null : $this->shown($type, $field, $before, $seesApplicants),
                'after' => $row->new_values === null ? null : $this->shown($type, $field, $after, $seesApplicants),
            ];
        }

        return $changes;
    }

    /**
     * True when a part of the row is left out, so the page can say so without naming it.
     */
    public function leavesOut(AuditLog $row): bool
    {
        $fields = [...array_keys($row->old_values ?? []), ...array_keys($row->new_values ?? [])];

        return $this->fields($row) === [] && $fields !== [];
    }

    /**
     * @return list<string>
     */
    private function fields(AuditLog $row): array
    {
        $fields = array_map(strval(...), array_keys([...($row->old_values ?? []), ...($row->new_values ?? [])]));

        return array_values(array_filter($fields, static fn (string $field): bool => ! ProtectedFields::isEconomic($field)
            && ! ProtectedFields::isTechnical($field)
            && (($row->old_values[$field] ?? null) !== null || ($row->new_values[$field] ?? null) !== null)));
    }

    private function label(string $type, string $field): string
    {
        if ($type === RecordKind::Setting->type() && $this->settings->has($field)) {
            return $this->settings->get($field)->label ?? Text::line('unknownField');
        }

        if (preg_match('/^(.+)_(en|ar)$/', $field, $parts) === 1) {
            return Text::line('inLanguage', ['field' => $this->label($type, $parts[1]), 'language' => Text::line('languages.'.$parts[2])]);
        }

        // Dots are levels in a language file, so a key with a dot is only looked up for settings.
        return Text::find('kindFields.'.RecordKind::ofType($type)->value.'.'.$field)
            ?? Text::find(($type === RecordKind::Setting->type() ? 'settings.' : 'fields.').$field)
            ?? Text::line('unknownField');
    }

    /**
     * @return Shown
     */
    private function shown(string $type, string $field, mixed $value, bool $seesApplicants): array
    {
        $hidden = $value === ModelAuditor::MASK
            || ProtectedFields::isSecret($field)
            || (ProtectedFields::isIdentity($field) && ! $seesApplicants)
            || ($type === RecordKind::Setting->type() && $this->settings->has($field) && $this->settings->get($field)->isSecret());

        if ($hidden && $value !== null) {
            return ['lines' => [], 'hidden' => true];
        }

        $lines = $this->lines($type, $field, $value);

        return ['lines' => $seesApplicants ? $lines : array_map(ProtectedFields::withoutLongNumbers(...), $lines), 'hidden' => false];
    }

    /**
     * @return list<string>
     */
    private function lines(string $type, string $field, mixed $value): array
    {
        if (in_array($value, [null, '', []], true)) {
            return [];
        }

        if (is_bool($value)) {
            return [Text::line($value ? 'yes' : 'no')];
        }

        if (is_array($value)) {
            return match (true) {
                $type === FormDefinition::class && $field === 'definition' => $this->questions($value),
                $type === Flow::class && $field === 'definition' => $this->stages($value),
                default => $this->nested($type, $field, $value),
            };
        }

        $text = is_scalar($value) ? (string) $value : '';

        return [$this->reference($field, $text) ?? $this->choice($type, $field, $text) ?? $this->moment($type, $field, $text) ?? $this->plain($type, $text)];
    }

    /**
     * A translated value per language, a list as one line per item, and named parts as "name: value".
     *
     * @param  array<array-key, mixed>  $value
     * @return list<string>
     */
    private function nested(string $type, string $field, array $value): array
    {
        $lines = [];
        $translated = array_diff(array_keys($value), self::LANGUAGES) === [];

        foreach ($value as $key => $item) {
            $key = (string) $key;

            if (! $translated && ! is_numeric($key) && (ProtectedFields::isEconomic($key) || ProtectedFields::isTechnical($key) || ProtectedFields::isSecret($key))) {
                continue;
            }

            $inner = $this->lines($type, is_numeric($key) || $translated ? $field : $key, $item);

            if ($inner === []) {
                continue;
            }

            if (is_numeric($key)) {
                $lines[] = implode(' · ', $inner);

                continue;
            }

            $name = $translated ? Text::line('languages.'.$key) : (Text::find('kindFields.'.RecordKind::ofType($type)->value.'.'.$key) ?? Text::find('fields.'.$key) ?? Text::line('unknownField'));
            $lines[] = $name.': '.implode(', ', $inner);
        }

        return $lines;
    }

    private function reference(string $field, string $text): ?string
    {
        if ($field === 'current_version_id') {
            $number = ctype_digit($text) ? $this->uploadNumber((int) $text) : 0;

            return $number > 0 ? Text::line('upload', ['number' => $number]) : Text::line('gone');
        }

        if ($field === 'session_id' && ctype_digit($text)) {
            $session = TestSession::query()->withTrashed()->with(['room' => static fn (Relation $room) => $room->withoutGlobalScope(SoftDeletingScope::class)])
                ->whereKey((int) $text)->first();

            return $session instanceof TestSession ? RecordNames::ofSession($session) : Text::line('gone');
        }

        if ($field === 'weekdays' && preg_match('/^[1-7]$/', $text) === 1) {
            // 1 January 2024 was a Monday, ISO day 1.
            return CarbonImmutable::create(2024, 1, (int) $text)?->translatedFormat('l');
        }

        $class = self::REFERENCES[$field] ?? null;

        if ($class === null || ! ctype_digit($text)) {
            return null;
        }

        $name = $class::query()->withoutGlobalScope(SoftDeletingScope::class)->whereKey((int) $text)->value('name');

        return is_string($name) ? $name : Text::line('gone');
    }

    /** "The second upload" of a document: the audit row only knows the id of the file. */
    private function uploadNumber(int $versionId): int
    {
        return DB::connection('tenant')->table('student_document_versions')->where('id', '<=', $versionId)
            ->whereIn('student_document_id', static fn (Builder $query): Builder => $query->select('student_document_id')
                ->from('student_document_versions')->where('id', $versionId))
            ->count();
    }

    private function choice(string $type, string $field, string $text): ?string
    {
        $cast = $this->cast($type, $field) ?? self::CHOICES[$field] ?? '';

        if (enum_exists($cast) && is_subclass_of($cast, BackedEnum::class)) {
            $case = $cast::tryFrom($text);
            $label = $case !== null && method_exists($case, 'label') ? $case->label() : null;

            return is_string($label) ? $label : null;
        }

        if ($field === ModuleManager::SETTING && $this->modules->has($text)) {
            return $this->modules->label($text);
        }

        return preg_match('#^[A-Za-z0-9_/-]+$#', $text) === 1 && ($type === RecordKind::Setting->type() || in_array($field, ['method', 'reason'], true))
            ? Text::find('choices.'.$text)
            : null;
    }

    private function moment(string $type, string $field, string $text): ?string
    {
        $cast = $this->cast($type, $field);

        if (preg_match('/^\d{2}:\d{2}(:\d{2})?(–\d{2}:\d{2})?$/u', $text) === 1) {
            return Text::clock($text);
        }

        $isMoment = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $text) === 1;

        if (! $isMoment && preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) !== 1) {
            return null;
        }

        try {
            $at = CarbonImmutable::parse($text);
        } catch (Throwable) {
            return null;
        }

        return ! $isMoment || preg_match('/^(immutable_)?date(:|$)/', (string) $cast) === 1
            ? $at->translatedFormat('j F Y')
            : $this->text->moment($at);
    }

    private function plain(string $type, string $text): string
    {
        return $type === RecordKind::Setting->type() && preg_match('#^[\w./-]+\.(webp|png|jpe?g|svg|pdf|avif)$#i', $text) === 1
            ? Text::line('file')
            : $text;
    }

    private function cast(string $type, string $field): ?string
    {
        if ($type !== TestAssignment::class && ! RecordNames::isModel($type)) {
            return null;
        }

        $cast = (new $type)->getCasts()[$field] ?? null;

        return is_string($cast) ? $cast : null;
    }

    /**
     * The school's own questions of a registration, only those whose answer changed, with the question as the label.
     *
     * @return list<Change>
     */
    private function answers(AuditLog $row, mixed $before, mixed $after, bool $seesApplicants): array
    {
        $before = is_array($before) ? $before : [];
        $after = is_array($after) ? $after : [];
        $questions = $this->ownQuestions($row);
        $changes = [];

        foreach (array_keys([...$before, ...$after]) as $key) {
            $key = (string) $key;
            $question = $questions[$key] ?? null;

            if (($before[$key] ?? null) === ($after[$key] ?? null) || ProtectedFields::isEconomic($key.' '.$question)) {
                continue;
            }

            // The name of the question counts too: "NIK ayah" stays hidden for who may not open applicants.
            $name = ProtectedFields::isIdentity((string) $question) ? 'nik' : $key;
            $changes[] = [
                'label' => $question ?? Text::line('ownQuestion'),
                'before' => $row->old_values === null ? null : $this->shown('', $name, $before[$key] ?? null, $seesApplicants),
                'after' => $row->new_values === null ? null : $this->shown('', $name, $after[$key] ?? null, $seesApplicants),
            ];
        }

        return $changes;
    }

    /**
     * @return array<string, string> question key => its Indonesian text
     */
    private function ownQuestions(AuditLog $row): array
    {
        $registration = Registration::query()->withTrashed()->whereKey((int) $row->auditable_id)->first(['id', 'form_definition_id']);
        $form = $registration instanceof Registration && $registration->form_definition_id !== null
            ? FormDefinition::query()->whereKey($registration->form_definition_id)->first()
            : null;
        $questions = [];

        foreach ($form instanceof FormDefinition ? $this->formFields($form->definition) : [] as $field) {
            $label = Arr::get($field, 'label.id');

            if (is_string($field['key'] ?? null) && is_string($label)) {
                $questions[$field['key']] = $label;
            }
        }

        return $questions;
    }

    /**
     * @param  array<array-key, mixed>  $definition
     * @return list<string>
     */
    private function questions(array $definition): array
    {
        $lines = [];

        foreach ($this->formFields($definition) as $field) {
            $key = is_string($field['key'] ?? null) ? $field['key'] : '';
            $label = Arr::get($field, 'label.id') ?? FieldCatalogue::get($key)?->label['id'] ?? null;
            $mode = Text::find('modes.'.(is_string($field['mode'] ?? null) ? $field['mode'] : 'none'));
            $lines[] = (is_string($label) ? $label : Text::line('ownQuestion')).($mode === null ? '' : ' ('.$mode.')');
        }

        return $lines;
    }

    /**
     * @param  array<array-key, mixed>  $definition
     * @return list<array<array-key, mixed>>
     */
    private function formFields(array $definition): array
    {
        $fields = [];

        foreach (Arr::wrap($definition['steps'] ?? []) as $step) {
            foreach (Arr::wrap(is_array($step) ? ($step['sections'] ?? []) : []) as $section) {
                foreach (Arr::wrap(is_array($section) ? ($section['fields'] ?? []) : []) as $field) {
                    if (is_array($field)) {
                        $fields[] = $field;
                    }
                }
            }
        }

        return $fields;
    }

    /**
     * @param  array<array-key, mixed>  $definition
     * @return list<string>
     */
    private function stages(array $definition): array
    {
        $lines = [];

        foreach (Arr::wrap($definition['stages'] ?? []) as $stage) {
            if (is_array($stage) && is_string($stage['key'] ?? null)) {
                $name = Text::find('stages.'.$stage['key']) ?? Text::line('unknownField');
                $lines[] = $name.': '.Text::line(($stage['enabled'] ?? false) === true ? 'used' : 'unused');
            }
        }

        return $lines;
    }
}
