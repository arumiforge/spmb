<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Detail;

use App\Models\User;
use App\Modules\Berkas\Staff\BerkasCopy;
use App\Modules\Pendaftaran\Availability\RegistrationAvailability;
use App\Modules\Pendaftaran\Duplicates\DuplicateMatch;
use App\Modules\Pendaftaran\Enums\RegistrationChannel;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Form\FormField;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pendaftaran\Staff\Changes\DuplicateRefresher;
use App\Modules\Pendaftaran\Staff\Changes\StaffForm;
use App\Modules\Pengaturan\Enums\FieldMode;
use App\Modules\Pengaturan\Enums\FieldType;
use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Route;

/**
 * The props of the staff registration page (D-251): summary, the answers labelled by the registration's form version,
 * the edit form (only for `pendaftar.edit`), class and wave choices with full waves marked, the history and possible
 * duplicates, and a link to the applicant's test schedule once the test module has that page. Every staff member who
 * may open the page sees NIK, NISN and KK numbers in full (D-255). Occupation, education and income are never part
 * of a registration (D-126, D-161), so they never reach this page.
 */
final readonly class RegistrationPresenter
{
    public function __construct(
        private DuplicateRefresher $duplicates,
        private RegistrationAvailability $availability,
        private SchoolTime $time,
    ) {}

    /** The test module's page of one applicant's test seat (built by that module, D-062). */
    public const string TEST_SCHEDULE_ROUTE = 'tes.jadwal-pendaftar';

    /**
     * `$canSeeTestSchedule`: the test module is on and the staff member has `tes.kehadiran`.
     * `$canPrintCard`: the card module is on, the staff member has `kartu.cetak` and the registration may have a card.
     *
     * @return array<string, mixed>
     */
    public function props(
        Registration $registration,
        bool $canEdit,
        bool $canDelete,
        bool $canSeeTestSchedule = false,
        bool $canPrintCard = false,
    ): array {
        $registration->loadMissing(['student', 'guardians', 'wave', 'classType', 'academicYear']);
        $form = StaffForm::for($registration);
        $answers = StaffForm::answers($registration);
        $steps = $this->steps($form);
        $name = $registration->student->full_name;
        $id = $registration->id;

        return [
            'title' => $name,
            'description' => $this->line('page.description', ['number' => $registration->registration_number]),
            'breadcrumbs' => [
                ['label' => $this->line('page.list'), 'url' => url('/admin/pendaftar')],
                ['label' => $name],
            ],
            'registration' => $this->summary($registration),
            'sections' => $this->sections($steps, $answers),
            'form' => $canEdit ? ['steps' => $steps] : null,
            'values' => $canEdit ? $answers : null,
            'placement' => $canEdit ? $this->placement($registration) : null,
            'history' => $this->history($registration),
            'duplicates' => $this->duplicateLinks($registration),
            'abilities' => ['edit' => $canEdit, 'delete' => $canDelete],
            'actions' => [
                'list' => url('/admin/pendaftar'),
                'update' => url("/admin/pendaftar/{$id}"),
                'placement' => url("/admin/pendaftar/{$id}/kelas-gelombang"),
                'cancel' => url("/admin/pendaftar/{$id}/batal"),
                'restore' => url("/admin/pendaftar/{$id}/pulihkan"),
                'destroy' => url("/admin/pendaftar/{$id}"),
            ],
            'links' => [
                'testSchedule' => $canSeeTestSchedule && Route::has(self::TEST_SCHEDULE_ROUTE)
                    ? route(self::TEST_SCHEDULE_ROUTE, ['registration' => $id])
                    : null,
                'cardPrint' => $canPrintCard ? route('kartu.cetak', ['registration' => $id]) : null,
                'cardRenew' => $canPrintCard ? route('kartu.baru', ['registration' => $id]) : null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Registration $registration): array
    {
        return [
            'id' => $registration->id,
            'number' => $registration->registration_number,
            'status' => $registration->status->value,
            'status_label' => $registration->status->label(),
            'cancelled' => $registration->status === RegistrationStatus::Cancelled,
            'wave' => $registration->wave?->name,
            'class_type' => $registration->classType?->name,
            'academic_year' => $registration->academicYear?->name,
            'channel' => $registration->channel->label(),
            'method' => $registration->method->label(),
            'registered_at' => $this->date($registration->registered_at, 'j F Y, H.i'),
            'possible_duplicate' => $registration->possible_duplicate,
        ];
    }

    /**
     * The steps and sections of the form version with the fields staff see: the public ones as on the form, then
     * the staff-only ones of each step in their own section. The class is changed in its own dialog.
     *
     * @return list<array{key: string, label: string, sections: list<array{key: string, label: string, fields: list<array<string, mixed>>}>}>
     */
    private function steps(StaffForm $form): array
    {
        $steps = [];
        $props = $form->form->toProps('id');

        foreach ($props['steps'] as $step) {
            $stepKey = is_string($step['key'] ?? null) ? $step['key'] : '';
            $sections = [];

            foreach (is_array($step['sections'] ?? null) ? $step['sections'] : [] as $section) {
                if (! is_array($section)) {
                    continue;
                }

                $fields = [];

                foreach (is_array($section['fields'] ?? null) ? $section['fields'] : [] as $field) {
                    if (is_array($field) && ($field['type'] ?? null) !== FieldType::ClassChoice->value) {
                        /** @var array<string, mixed> $field */
                        $fields[] = $field;
                    }
                }

                if ($fields !== []) {
                    $sections[] = [
                        'key' => is_string($section['key'] ?? null) ? $section['key'] : '',
                        'label' => is_string($section['label'] ?? null) ? $section['label'] : '',
                        'fields' => $fields,
                    ];
                }
            }

            $staff = array_values(array_map(
                static fn (FormField $field): array => $field->toProps('id'),
                array_filter($form->fields($stepKey), static fn (FormField $field): bool => $field->mode === FieldMode::Staff),
            ));

            if ($staff !== []) {
                $sections[] = ['key' => $stepKey.'_staff', 'label' => $this->line('data.staffSection'), 'fields' => $staff];
            }

            if ($sections !== []) {
                $steps[] = ['key' => $stepKey, 'label' => is_string($step['label'] ?? null) ? $step['label'] : $stepKey, 'sections' => $sections];
            }
        }

        return $steps;
    }

    /**
     * @param  list<array{key: string, label: string, sections: list<array{key: string, label: string, fields: list<array<string, mixed>>}>}>  $steps
     * @param  array<string, mixed>  $answers
     * @return list<array{key: string, label: string, items: list<array{key: string, label: string, value: string|null}>}>
     */
    private function sections(array $steps, array $answers): array
    {
        $sections = [];

        foreach ($steps as $step) {
            foreach ($step['sections'] as $section) {
                $items = [];

                foreach ($section['fields'] as $field) {
                    $key = is_string($field['key'] ?? null) ? $field['key'] : '';
                    $visibleIf = is_array($field['visible_if'] ?? null) ? $field['visible_if'] : null;

                    $dependsOn = is_string($visibleIf['field'] ?? null) ? $visibleIf['field'] : null;

                    if ($dependsOn !== null && ($answers[$dependsOn] ?? null) !== ($visibleIf['equals'] ?? true)) {
                        continue;
                    }

                    $items[] = [
                        'key' => $key,
                        'label' => is_string($field['label'] ?? null) ? $field['label'] : $key,
                        'value' => $this->display($field, $answers),
                    ];
                }

                if ($items !== []) {
                    $sections[] = ['key' => $section['key'], 'label' => $section['label'], 'items' => $items];
                }
            }
        }

        return $sections;
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  array<string, mixed>  $answers
     */
    private function display(array $field, array $answers): ?string
    {
        $key = is_string($field['key'] ?? null) ? $field['key'] : '';
        $value = $answers[$key] ?? null;

        if (in_array($value, [null, '', []], true)) {
            return null;
        }

        return match (FieldType::tryFrom(is_string($field['type'] ?? null) ? $field['type'] : '')) {
            FieldType::YesNo => $this->line($value === true ? 'data.yes' : 'data.no'),
            FieldType::Choice => $this->choice($field, $value),
            FieldType::Date => is_string($value) ? $this->date(CarbonImmutable::parse($value), 'j F Y', false) : null,
            FieldType::School => $this->school($answers),
            default => is_scalar($value) ? (string) $value : null,
        };
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function choice(array $field, mixed $value): ?string
    {
        foreach (is_array($field['choices'] ?? null) ? $field['choices'] : [] as $choice) {
            if (is_array($choice) && ($choice['value'] ?? null) === $value && is_string($choice['label'] ?? null)) {
                return $choice['label'];
            }
        }

        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function school(array $answers): ?string
    {
        $name = is_string($answers['origin_school_name'] ?? null) ? $answers['origin_school_name'] : null;
        $npsn = is_string($answers['origin_school_npsn'] ?? null) ? $answers['origin_school_npsn'] : null;

        if ($name === null) {
            return null;
        }

        return $npsn === null ? $name : $this->line('data.school', ['name' => $name, 'npsn' => $npsn]);
    }

    /**
     * @return array{class_type_id: int, wave_id: int, classes: list<array{id: int, name: string}>, waves: list<array{id: int, name: string, full: bool}>}
     */
    private function placement(Registration $registration): array
    {
        $classes = ClassType::query()->active()->ordered()->get()
            ->map(static fn (ClassType $class): array => ['id' => $class->id, 'name' => $class->name])->values()->all();
        $classes = array_values($classes);
        $waves = RegistrationWave::query()->active()->ordered()->where('academic_year_id', $registration->academic_year_id)->get()
            ->map(fn (RegistrationWave $wave): array => [
                'id' => $wave->id,
                'name' => $wave->name,
                'full' => $wave->id !== $registration->wave_id && $this->counts($wave, $registration) && $this->availability->isFull($wave),
            ])->values()->all();
        $waves = array_values($waves);

        return ['class_type_id' => $registration->class_type_id, 'wave_id' => $registration->wave_id, 'classes' => $classes, 'waves' => $waves];
    }

    private function counts(RegistrationWave $wave, Registration $registration): bool
    {
        return match ($wave->quota_mode) {
            QuotaMode::None => false,
            QuotaMode::Close => true,
            QuotaMode::OnlineLimit => $registration->channel === RegistrationChannel::Public,
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function history(Registration $registration): array
    {
        $rows = RegistrationHistory::query()->where('registration_id', $registration->id)->orderByDesc('id')->get();
        $userIds = $rows->pluck('changed_by')->filter()->unique()->values()->all();
        $users = User::query()->whereIn('id', $userIds)->pluck('name', 'id');
        $documentNames = $this->documentNames($rows->where('area', 'berkas')->pluck('to_value')->all());

        return array_values($rows->map(fn (RegistrationHistory $row): array => [
            'id' => $row->id,
            'area' => $row->area,
            'title' => $row->area === 'berkas'
                ? $this->line('history.document', ['name' => $documentNames[$this->documentCode($row->to_value)] ?? $this->documentCode($row->to_value)])
                : $this->areaLabel($row->area),
            'from' => $this->historyValue($row->area, $row->from_value),
            'to' => $this->historyValue($row->area, $row->to_value),
            'reason' => $row->reason,
            'by' => $row->changed_by === null ? null : (is_string($users[$row->changed_by] ?? null) ? $users[$row->changed_by] : null),
            'at' => $this->date($row->created_at, 'j F Y, H.i'),
        ])->all());
    }

    private function areaLabel(string $area): string
    {
        $key = 'history.areas.'.$area;
        $label = $this->line($key);

        return $label !== 'PendaftaranStafDetail.'.$key ? $label : $area;
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        $line = __('PendaftaranStafDetail.'.$key, $replace);

        return is_string($line) ? $line : 'PendaftaranStafDetail.'.$key;
    }

    private function historyValue(string $area, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($area === 'status' || $area === 'deleted') {
            return RegistrationStatus::tryFrom($value)?->label() ?? $value;
        }

        // Berkas rows (StaffDocumentActions) keep `<type code>:<document status>`; the title names the document.
        if ($area === 'berkas') {
            return BerkasCopy::get('status.'.(explode(':', $value, 2)[1] ?? $value));
        }

        if ($area === 'document_status') {
            return BerkasCopy::get('progress.'.$value);
        }

        return $value;
    }

    private function documentCode(?string $value): string
    {
        return explode(':', (string) $value, 2)[0];
    }

    /**
     * Names of the document types in Berkas history rows, by code (removed types included).
     *
     * @param  array<array-key, mixed>  $values
     * @return array<string, string>
     */
    private function documentNames(array $values): array
    {
        $codes = array_values(array_unique(array_map(fn (mixed $value): string => $this->documentCode(is_string($value) ? $value : null), $values)));

        if ($codes === []) {
            return [];
        }

        /** @var array<string, string> $names */
        $names = DocumentType::query()->withTrashed()->whereIn('code', $codes)->pluck('name', 'code')->all();

        return $names;
    }

    /**
     * Other registrations of the year that may be the same child (DuplicateDetector, read only) and how they matched.
     *
     * @return array{matches: list<string>, registrations: list<array{id: int, number: string, name: string, url: string}>}
     */
    private function duplicateLinks(Registration $registration): array
    {
        $result = $this->duplicates->check($registration);

        if ($result->registrationIds === []) {
            return ['matches' => [], 'registrations' => []];
        }

        return [
            'matches' => array_map(fn (DuplicateMatch $match): string => $this->line('duplicates.match.'.$match->value), $result->matches),
            'registrations' => array_values(Registration::query()->with('student')->whereIn('id', $result->registrationIds)->orderBy('id')->get()
                ->map(static fn (Registration $other): array => [
                    'id' => $other->id,
                    'number' => $other->registration_number,
                    'name' => $other->student->full_name,
                    'url' => url("/admin/pendaftar/{$other->id}"),
                ])->all()),
        ];
    }

    private function date(?CarbonInterface $instant, string $format, bool $local = true): ?string
    {
        if (! $instant instanceof CarbonInterface) {
            return null;
        }

        $value = $local ? $instant->copy()->setTimezone($this->time->zone()) : $instant;

        return $value->locale('id')->translatedFormat($format);
    }
}
