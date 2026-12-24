<?php

declare(strict_types=1);

namespace App\Modules\Riwayat\Support;

use App\Models\User;
use App\Modules\Berkas\Staff\BerkasCopy;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Staff\Listing\RegistrationTable;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Support\Security\BlindIndex;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Riwayat pendaftaran: the steps of all registrations (R13), newest first, in the same words as the Riwayat tab of a
 * registration. A step about family economy data is left out by the query itself, so the count does not show that it
 * exists either; in other steps a text that mentions it is left empty (D-126, D-261).
 */
final readonly class HistoryTable
{
    /** The areas with a label in lang/id/PendaftaranStafDetail.php. */
    public const array AREAS = [
        'status', 'class', 'wave', 'document_status', 'berkas', 'data_student', 'data_guardians', 'data_contact',
        'data_origin_school', 'data_custom', 'deleted',
    ];

    public function __construct(private Text $text) {}

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function page(ListRequest $list, bool $seesApplicants): array
    {
        $query = $this->query();
        $filters = [
            'petugas' => $this->byActor($query, $list->filter('petugas')),
            'bagian' => in_array($list->filter('bagian'), self::AREAS, true) ? $list->filter('bagian') : '',
        ];

        if ($filters['bagian'] !== '') {
            $query->where('history.area', $filters['bagian']);
        }

        $list->betweenDates($query, 'history.created_at');
        $this->search($query, $list->search());

        $page = $query->paginate($list->perPage());
        $rows = array_values(array_filter($page->items(), static fn (mixed $row): bool => $row instanceof stdClass));
        $staff = $this->staffNames($rows);
        $documents = $this->documentNames($rows);

        return [
            'data' => array_map(fn (stdClass $row): array => $this->row($row, $staff, $documents, $seesApplicants), $rows),
            'meta' => $list->meta($page, $filters),
        ];
    }

    /**
     * @return array<string, list<array{value: string, label: string}>>
     */
    public function options(): array
    {
        return [
            'staff' => [...ListRequest::staff(), ['value' => ListRequest::SYSTEM, 'label' => Text::line('actors.applicantOrSystem')]],
            'areas' => array_map(static fn (string $area): array => [
                'value' => $area, 'label' => self::areaLabel($area),
            ], self::AREAS),
        ];
    }

    private function query(): Builder
    {
        return DB::connection('tenant')->table('registration_history as history')
            ->join('registrations', 'registrations.id', '=', 'history.registration_id')
            ->join('students', 'students.id', '=', 'registrations.student_id')
            ->select([
                'history.id', 'history.registration_id', 'history.area', 'history.from_value', 'history.to_value',
                'history.reason', 'history.changed_by', 'history.created_at', 'registrations.registration_number',
                'registrations.deleted_at', 'students.full_name',
            ])
            ->whereRaw('history.area !~* ?', [ProtectedFields::ECONOMIC])
            ->orderByDesc('history.id');
    }

    private function search(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $number = '%'.addcslashes(mb_strtolower($search), '%_\\').'%';
        $name = BlindIndex::normalisedName($search);

        $query->where(static function (Builder $where) use ($number, $name): void {
            $where->whereRaw('lower(registrations.registration_number) like ?', [$number]);

            if ($name !== '') {
                $where->orWhere('students.name_key', 'like', '%'.addcslashes($name, '%_\\').'%');
            }
        });
    }

    private function byActor(Builder $query, string $value): string
    {
        if ($value === ListRequest::SYSTEM) {
            $query->whereNull('history.changed_by');

            return $value;
        }

        $id = ListRequest::id($value);

        if ($id === null) {
            return '';
        }

        $query->where('history.changed_by', $id);

        return $value;
    }

    /**
     * @param  array<int, string>  $staff
     * @param  array<string, string>  $documents
     * @return array<string, mixed>
     */
    private function row(stdClass $row, array $staff, array $documents, bool $seesApplicants): array
    {
        $area = self::text($row->area);
        $deleted = $row->deleted_at !== null;
        $id = is_numeric($row->registration_id) ? (int) $row->registration_id : 0;
        $changedBy = is_numeric($row->changed_by) ? (int) $row->changed_by : null;
        $document = $documents[self::documentCode($row)] ?? null;

        return [
            'id' => is_numeric($row->id) ? (int) $row->id : 0,
            'at' => $this->text->moment(CarbonImmutable::parse(self::text($row->created_at))),
            'number' => self::text($row->registration_number),
            'name' => self::text($row->full_name),
            'deleted' => $deleted,
            'url' => $seesApplicants && ! $deleted ? RegistrationTable::detailUrl($id).'?tab=riwayat' : null,
            'area' => $area === 'berkas' && $document !== null
                ? (string) __('PendaftaranStafDetail.history.document', ['name' => $document])
                : self::areaLabel($area),
            'from' => $this->value($area, self::text($row->from_value), $seesApplicants),
            'to' => $this->value($area, self::text($row->to_value), $seesApplicants),
            'reason' => $this->plain(self::text($row->reason), $seesApplicants),
            'actor' => $changedBy === null ? Text::line('actors.applicantOrSystem') : ($staff[$changedBy] ?? Text::line('actors.former')),
        ];
    }

    private static function areaLabel(string $area): string
    {
        if ($area === 'berkas') {
            return Text::line('history.documentArea');
        }

        return in_array($area, self::AREAS, true)
            ? (string) __('PendaftaranStafDetail.history.areas.'.$area)
            : Text::line('history.otherArea');
    }

    private function value(string $area, string $value, bool $seesApplicants): ?string
    {
        if ($value === '') {
            return null;
        }

        return match ($area) {
            'status', 'deleted' => RegistrationStatus::tryFrom($value)?->label() ?? $value,
            'document_status' => BerkasCopy::get('progress.'.$value),
            // Names of a class or a wave: "Kelas Pendidikan Agama" is not family economy data.
            'class', 'wave' => $value,
            'berkas' => str_contains($value, ':') ? BerkasCopy::get('status.'.explode(':', $value, 2)[1]) : null,
            default => $this->plain($value, $seesApplicants),
        };
    }

    private function plain(string $value, bool $seesApplicants): ?string
    {
        if ($value === '' || ProtectedFields::isEconomic($value)) {
            return null;
        }

        return $seesApplicants ? $value : ProtectedFields::withoutLongNumbers($value);
    }

    private static function documentCode(stdClass $row): string
    {
        return $row->area === 'berkas' ? explode(':', self::text($row->to_value ?? $row->from_value), 2)[0] : '';
    }

    /**
     * @param  list<stdClass>  $rows
     * @return array<string, string> document name by code
     */
    private function documentNames(array $rows): array
    {
        $codes = array_values(array_unique(array_filter(array_map(self::documentCode(...), $rows))));

        /** @var array<string, string> $names */
        $names = $codes === [] ? [] : DocumentType::query()->withTrashed()->whereIn('code', $codes)->pluck('name', 'code')->all();

        return $names;
    }

    /**
     * @param  list<stdClass>  $rows
     * @return array<int, string> staff name by account id
     */
    private function staffNames(array $rows): array
    {
        $ids = array_values(array_unique(array_filter(array_map(static fn (stdClass $row): string => self::text($row->changed_by), $rows))));
        $names = [];

        foreach ($ids === [] ? [] : User::query()->whereKey($ids)->get(['id', 'name', 'support_platform_user_id']) as $user) {
            $names[$user->id] = $user->support_platform_user_id === null ? $user->name : Text::line('actors.support');
        }

        return $names;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
