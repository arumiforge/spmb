<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Listing;

use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Data Pendaftar in the shape of the DataTable kit (`TableResult` in resources/js/lib/table-query.ts), with the
 * options of its filters (D-250). Rows per page default to the school setting `staff.list_page_size`. A row carries
 * only what the list shows: no NIK, NISN, KK number, address or family data.
 */
final readonly class RegistrationTable
{
    private const array PER_PAGE = [25, 50, 100];

    private const int DEFAULT_PAGE_SIZE = 25;

    public function __construct(private SchoolSettings $settings) {}

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function result(Request $request, RegistrationFilters $filters): array
    {
        $default = $this->pageSize();
        $options = array_values(array_unique([$default, ...self::PER_PAGE]));
        sort($options);
        $perPage = in_array($request->integer('per_page'), $options, true) ? $request->integer('per_page') : $default;

        $page = RegistrationQuery::for($filters)
            ->with(['student:id,full_name', 'wave:id,name,number', 'classType:id,name,code'])
            ->paginate($perPage)
            ->withQueryString();

        return [
            'data' => array_values(array_map($this->row(...), $page->items())),
            'meta' => [
                'page' => $page->currentPage(),
                'perPage' => $page->perPage(),
                'total' => $page->total(),
                'lastPage' => $page->lastPage(),
                'sort' => $filters->sort,
                'q' => $filters->search,
                'filters' => (object) $filters->chosen(),
                'sortable' => RegistrationFilters::SORTABLE,
                'defaultSort' => RegistrationFilters::DEFAULT_SORT,
                'perPageOptions' => $options,
                'defaultPerPage' => $default,
            ],
        ];
    }

    /**
     * Choices of the filter selects: the years, the waves of the shown year, the classes and the statuses.
     *
     * @return array<string, list<array{value: string, label: string}>>
     */
    public function options(RegistrationFilters $filters): array
    {
        $choice = static fn (string $value, string $label): array => ['value' => $value, 'label' => $label];

        return [
            'years' => array_values(AcademicYear::query()->ordered()->get()
                ->map(static fn (AcademicYear $year): array => $choice((string) $year->id, $year->name))->all()),
            'waves' => $filters->yearId === null ? [] : array_values(RegistrationWave::query()
                ->where('academic_year_id', $filters->yearId)->ordered()->get()
                ->map(static fn (RegistrationWave $wave): array => $choice((string) $wave->id, $wave->name))->all()),
            'classes' => array_values(ClassType::query()->ordered()->get()
                ->map(static fn (ClassType $class): array => $choice((string) $class->id, $class->name))->all()),
            'statuses' => array_map(
                static fn (RegistrationStatus $status): array => $choice($status->value, $status->label()),
                RegistrationStatus::cases(),
            ),
            'documents' => array_map(
                static fn (DocumentProgress $status): array => $choice($status->value, $status->label()),
                DocumentProgress::cases(),
            ),
        ];
    }

    /**
     * The address of a registration's detail page (`pendaftar.show`, built in the same stage).
     */
    public static function detailUrl(int $id): string
    {
        return Route::has('pendaftar.show')
            ? route('pendaftar.show', $id, absolute: false)
            : '/admin/pendaftar/'.$id;
    }

    private function pageSize(): int
    {
        $value = $this->settings->get('staff.list_page_size', self::DEFAULT_PAGE_SIZE);

        return is_int($value) && $value >= 10 && $value <= 100 ? $value : self::DEFAULT_PAGE_SIZE;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Registration $registration): array
    {
        return [
            'id' => $registration->id,
            'number' => $registration->registration_number,
            'name' => $registration->student->full_name,
            'wave' => $registration->wave->name,
            'classType' => $registration->classType->name,
            'originSchool' => $registration->origin_school_name,
            'registeredAt' => $registration->registered_at->toIso8601String(),
            'status' => ['value' => $registration->status->value, 'label' => $registration->status->label()],
            'documents' => ['value' => $registration->document_status->value, 'label' => $registration->document_status->label()],
            'possibleDuplicate' => $registration->possible_duplicate,
            'url' => self::detailUrl($registration->id),
        ];
    }
}
