<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Riwayat;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Enums\ScheduleChangeKind;
use App\Modules\Tes\Models\TestScheduleChange;
use App\Modules\Tes\Support\ScheduleChangeRow;
use App\Support\Security\BlindIndex;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Riwayat Jadwal" (`/admin/tes/riwayat-jadwal`, permission `tes.kehadiran`, D-059): the append-only log of test seat
 * changes, newest first, filtered by applicant (name or registration number), day (school time zone, last day
 * included) and kind. Read-only. Changes of a deleted registration stay in the list.
 */
final readonly class RiwayatJadwalController
{
    public const int PER_PAGE = 50;

    public function __construct(private SchoolTime $time, private ScheduleChangeRow $rows) {}

    public function __invoke(Request $request): Response
    {
        $title = Copy::get('TesRiwayat.title');
        $filters = $this->filters($request);
        $changes = $this->query($filters)->paginate(self::PER_PAGE)->withQueryString();

        return Inertia::render('Tes/RiwayatJadwal', [
            'title' => $title,
            'description' => Copy::get('TesRiwayat.description'),
            'breadcrumbs' => [['label' => Copy::get('TesRiwayat.crumb')], ['label' => $title]],
            'filters' => $filters,
            'changes' => array_values(array_map($this->rows->of(...), $changes->items())),
            'pagination' => [
                'page' => $changes->currentPage(),
                'lastPage' => $changes->lastPage(),
                'total' => $changes->total(),
                'previous' => $changes->previousPageUrl(),
                'next' => $changes->nextPageUrl(),
            ],
            'kinds' => array_map(
                static fn (ScheduleChangeKind $kind): array => ['value' => $kind->value, 'label' => $kind->label()],
                ScheduleChangeKind::cases(),
            ),
            'urls' => ['index' => route('tes.riwayat-jadwal', absolute: false)],
        ]);
    }

    /**
     * The filters from the query string; a value that makes no sense counts as empty.
     *
     * @return array{q: string, kind: string, from: string, to: string}
     */
    private function filters(Request $request): array
    {
        $text = static fn (string $key): string => is_string($value = $request->query($key)) ? trim($value) : '';
        $date = fn (string $key): string => $this->time->isValid($text($key).' 00:00') ? $text($key) : '';

        return [
            'q' => mb_substr($text('q'), 0, 100),
            'kind' => ScheduleChangeKind::tryFrom($text('jenis'))->value ?? '',
            'from' => $date('dari'),
            'to' => $date('sampai'),
        ];
    }

    /**
     * @param  array{q: string, kind: string, from: string, to: string}  $filters
     * @return Builder<TestScheduleChange>
     */
    private function query(array $filters): Builder
    {
        return TestScheduleChange::query()
            ->with(ScheduleChangeRow::relations())
            ->when($filters['q'] !== '', fn (Builder $query): Builder => $query->whereIn('registration_id', $this->applicants($filters['q'])))
            ->when($filters['kind'] !== '', static fn (Builder $query): Builder => $query->where('kind', $filters['kind']))
            ->when($filters['from'] !== '', fn (Builder $query): Builder => $query->where('created_at', '>=', $this->time->toUtc($filters['from'].' 00:00')))
            ->when($filters['to'] !== '', fn (Builder $query): Builder => $query->where('created_at', '<', $this->endOf($filters['to'])))
            ->latest()
            ->latest('id');
    }

    /** The instant the day after `$date` starts in the school's time zone. */
    private function endOf(string $date): CarbonImmutable
    {
        return $this->time->toUtc($date.' 00:00')->setTimezone($this->time->zone())->addDay()->utc();
    }

    /**
     * Ids of the registrations, deleted ones too, whose number or applicant name contains the text.
     *
     * @return Builder<Registration>
     */
    private function applicants(string $text): Builder
    {
        $contains = static fn (string $value): string => '%'.addcslashes($value, '%_\\').'%';
        $name = BlindIndex::normalisedName($text);

        return Registration::withTrashed()
            ->select('id')
            ->where(static function (Builder $query) use ($text, $name, $contains): void {
                $query->whereRaw('lower(registration_number) like ?', [$contains(mb_strtolower($text))]);

                if ($name !== '') {
                    $query->orWhereIn('student_id', Student::withTrashed()->select('id')->where('name_key', 'like', $contains($name)));
                }
            });
    }
}
