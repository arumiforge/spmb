<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Staff;

use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Support\Security\BlindIndex;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The Berkas queue (D-253) in the shape of the DataTable kit (`TableResult` in resources/js/lib/table-query.ts):
 * registrations of the current academic year that are not cancelled. Those with documents waiting for a check come
 * first, the one waiting longest at the top; the others follow by registration. `q` searches the registration number
 * and the student's name; `filter[jenis]` (document type id) and `filter[status]` keep registrations that have such
 * a document (both together: a document of that type in that status); `filter[gelombang]` is the wave id. The page
 * size comes from `staff.list_page_size`.
 */
final readonly class DocumentQueue
{
    public const array STATUSES = ['diunggah', 'diterima', 'ditolak', 'perlu_diperbaiki'];

    public function __construct(private SchoolSettings $settings) {}

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function result(Request $request): array
    {
        $q = trim($request->string('q')->toString());
        $filters = $this->filters($request);
        $options = $this->perPageOptions();
        $perPage = in_array($request->integer('per_page'), $options, true) ? $request->integer('per_page') : $options[0];
        $waiting = StudentDocumentStatus::Diunggah->value;

        $query = Registration::query()
            ->with(['student', 'wave'])
            ->where('status', '!=', RegistrationStatus::Cancelled->value)
            ->withCount(['documents as waiting_count' => static fn (Builder $documents): Builder => $documents->where('status', $waiting)])
            ->addSelect(['waiting_since' => StudentDocument::query()
                ->selectRaw('min(updated_at)')
                ->whereColumn('registration_id', 'registrations.id')
                ->where('status', $waiting)]);

        $year = AcademicYear::current();

        if ($year instanceof AcademicYear) {
            $query->where('academic_year_id', $year->id);
        }

        if ($q !== '') {
            $like = '%'.addcslashes(mb_strtolower($q), '%_\\').'%';
            $nameLike = '%'.addcslashes(BlindIndex::normalisedName($q), '%_\\').'%';
            $query->where(static function (Builder $where) use ($like, $nameLike): void {
                $where->whereRaw('lower(registration_number) like ?', [$like])
                    ->orWhereHas('student', static fn (Builder $student): Builder => $student->where('name_key', 'like', $nameLike));
            });
        }

        if (isset($filters['jenis']) || isset($filters['status'])) {
            $query->whereHas('documents', static function (Builder $documents) use ($filters): void {
                if (isset($filters['jenis'])) {
                    $documents->where('document_type_id', (int) $filters['jenis']);
                }

                if (isset($filters['status'])) {
                    $documents->where('status', $filters['status']);
                }
            });
        }

        if (isset($filters['gelombang'])) {
            $query->where('wave_id', (int) $filters['gelombang']);
        }

        $query->orderByRaw('waiting_since asc nulls last')->oldest('registered_at')->orderBy('id');
        $page = $query->paginate($perPage)->withQueryString();

        return [
            'data' => array_values(array_map($this->row(...), $page->items())),
            'meta' => [
                'page' => $page->currentPage(),
                'perPage' => $page->perPage(),
                'total' => $page->total(),
                'lastPage' => $page->lastPage(),
                'sort' => null,
                'q' => $q,
                'filters' => (object) $filters,
                'sortable' => [],
                'defaultSort' => null,
                'perPageOptions' => $options,
                'defaultPerPage' => $options[0],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Registration $registration): array
    {
        $since = $registration->getAttribute('waiting_since');
        $count = $registration->getAttribute('waiting_count');

        return [
            'id' => $registration->id,
            'number' => $registration->registration_number,
            'name' => $registration->student->full_name ?? '',
            'wave' => $registration->wave->name ?? null,
            'waitingCount' => is_numeric($count) ? (int) $count : 0,
            'waitingSince' => is_string($since) ? CarbonImmutable::parse($since)->toIso8601String() : null,
            'documentStatus' => $registration->document_status->value,
        ];
    }

    /**
     * @return array{jenis?: string, status?: string, gelombang?: string}
     */
    private function filters(Request $request): array
    {
        $filters = [];
        $type = $request->string('filter.jenis')->toString();
        $status = $request->string('filter.status')->toString();
        $wave = $request->string('filter.gelombang')->toString();

        if (ctype_digit($type)) {
            $filters['jenis'] = $type;
        }

        if (in_array($status, self::STATUSES, true)) {
            $filters['status'] = $status;
        }

        if (ctype_digit($wave)) {
            $filters['gelombang'] = $wave;
        }

        return $filters;
    }

    /**
     * The school's page size first, then the usual larger ones.
     *
     * @return non-empty-list<int>
     */
    private function perPageOptions(): array
    {
        $size = $this->settings->get('staff.list_page_size', 25);
        $size = is_numeric($size) ? max(10, min(100, (int) $size)) : 25;

        return array_values(array_unique([$size, ...array_filter([25, 50, 100], static fn (int $option): bool => $option > $size)]));
    }
}
