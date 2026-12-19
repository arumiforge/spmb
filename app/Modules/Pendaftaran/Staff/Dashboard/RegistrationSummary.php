<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Dashboard;

use App\Models\User;
use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Providers\BerkasServiceProvider;
use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Providers\PendaftaranServiceProvider;
use App\Modules\Pendaftaran\Staff\Listing\RegistrationFilters;
use App\Modules\Pendaftaran\Staff\Listing\RegistrationQuery;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Platform\Modules\ModuleManager;
use Illuminate\Database\Eloquent\Builder;

/**
 * The Data Pendaftar summary on the staff home page (D-250): counts of the current academic year (all but the
 * cancelled ones, today, per wave, per class, per status), registrations with an upload waiting for a check and possible duplicates, each with a link to the list
 * filtered the same way. Only for staff with `pendaftar.view` while the module is on; nobody else runs these queries.
 * Counts only: no names, no numbers and nothing of the interview (D-126, D-161).
 */
final readonly class RegistrationSummary
{
    public function __construct(
        private ModuleManager $modules,
        private SchoolTime $time,
    ) {}

    public function allows(?User $user): bool
    {
        return $user instanceof User
            && $user->can('pendaftar.view')
            && $this->modules->isEnabled(PendaftaranServiceProvider::KEY);
    }

    /**
     * @return array<string, mixed>|null null when the user may not see it
     */
    public function for(?User $user): ?array
    {
        if (! $user instanceof User || ! $this->allows($user)) {
            return null;
        }

        $year = AcademicYear::current();
        $filters = new RegistrationFilters(yearId: $year?->id);
        $count = static fn (callable $where): int => tap(RegistrationQuery::base($filters), $where)->count();
        $today = today($this->time->zone());

        $waves = $this->grouped($filters, 'wave_id');
        $classes = $this->grouped($filters, 'class_type_id');
        $statuses = $this->grouped($filters, 'status');

        return [
            'year' => $year?->name,
            'listUrl' => self::link([]),
            'total' => $count(static fn (Builder $q): Builder => $q->where('registrations.status', '!=', RegistrationStatus::Cancelled->value)),
            'today' => $count(static fn (Builder $q): Builder => $q->where('registrations.registered_at', '>=', $today->utc())),
            'documentsPending' => [
                'count' => $count(static fn (Builder $q): Builder => $q->whereHas(
                    'documents',
                    static fn (Builder $documents): Builder => $documents->where('status', StudentDocumentStatus::Diunggah->value),
                )),
                'url' => $this->documentsUrl($user),
            ],
            'duplicates' => [
                'count' => $count(static fn (Builder $q): Builder => $q->where('registrations.possible_duplicate', true)),
                'url' => self::link(['ganda' => RegistrationFilters::DUPLICATES]),
            ],
            'waves' => $year instanceof AcademicYear ? RegistrationWave::query()->where('academic_year_id', $year->id)->ordered()->get()
                ->map(static fn (RegistrationWave $wave): array => [
                    'label' => $wave->name,
                    'count' => $waves[(string) $wave->id] ?? 0,
                    'url' => self::link(['gelombang' => (string) $wave->id]),
                ])->values()->all() : [],
            'classes' => ClassType::query()->ordered()->get()
                ->filter(static fn (ClassType $class): bool => $class->is_active || isset($classes[(string) $class->id]))
                ->map(static fn (ClassType $class): array => [
                    'label' => $class->name,
                    'count' => $classes[(string) $class->id] ?? 0,
                    'url' => self::link(['kelas' => (string) $class->id]),
                ])->values()->all(),
            'statuses' => array_map(static fn (RegistrationStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
                'count' => $statuses[$status->value] ?? 0,
                'url' => self::link(['status' => $status->value]),
            ], RegistrationStatus::cases()),
        ];
    }

    /**
     * Where the "waiting for a check" tile leads: the Berkas queue for staff who check documents, otherwise the list
     * filtered by document progress.
     */
    private function documentsUrl(User $user): string
    {
        if ($user->can('pendaftar.verifikasi') && $this->modules->isEnabled(BerkasServiceProvider::KEY)) {
            return route('antrean-berkas', absolute: false);
        }

        return self::link(['berkas' => DocumentProgress::Pending->value]);
    }

    /**
     * Counts per value of one registration column.
     *
     * @param  'wave_id'|'class_type_id'|'status'  $column
     * @return array<string, int>
     */
    private function grouped(RegistrationFilters $filters, string $column): array
    {
        $counts = [];

        foreach (RegistrationQuery::base($filters)
            ->reorder()
            ->select([])
            ->selectRaw('registrations.'.$column.' as grouped_value, count(*) as aggregate')
            ->groupBy('registrations.'.$column)
            ->toBase()
            ->get() as $row) {
            /** @var object{grouped_value: int|string, aggregate: int|string} $row */
            $counts[(string) $row->grouped_value] = (int) $row->aggregate;
        }

        return $counts;
    }

    /**
     * @param  array<string, string>  $filter
     */
    private static function link(array $filter): string
    {
        return route('pendaftar', $filter === [] ? [] : ['filter' => $filter], absolute: false);
    }
}
