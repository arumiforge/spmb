<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Staff;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengumuman\Enums\AnnouncementKind;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\Announcement;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The staff list of announcements: one school year, newest first, searched by title and filtered by state and kind
 * (`q`, `filter[status]`, `filter[jenis]`, `page`, `per_page` in the address, read by the DataTable kit).
 */
final readonly class AnnouncementTable
{
    /** Values of `filter[status]` and the state each one shows. */
    public const array STATES = ['draf' => AnnouncementPresenter::DRAFT, 'terjadwal' => AnnouncementPresenter::SCHEDULED, 'tayang' => AnnouncementPresenter::LIVE];

    /** Values of `filter[jenis]`. */
    public const array KINDS = ['umum' => AnnouncementKind::General, 'hasil' => AnnouncementKind::Result];

    public function __construct(private SchoolSettings $settings, private AnnouncementPresenter $presenter) {}

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function page(Request $request, ?AcademicYear $year): array
    {
        $filters = $this->filters($request);
        $q = Str::limit(trim($request->string('q')->toString()), 100, '');
        $options = $this->perPageOptions();
        $perPage = $request->integer('per_page');
        $perPage = in_array($perPage, $options, true) ? $perPage : $options[0];

        // Without a school year the list is empty, never the announcements of every year.
        $query = Announcement::query()->with('wave')->where('academic_year_id', $year->id ?? 0);

        if ($q !== '') {
            $query->whereRaw("lower(title->>'id') like ?", ['%'.addcslashes(mb_strtolower($q), '%_\\').'%']);
        }

        if (isset($filters['jenis'])) {
            $query->where('kind', self::KINDS[$filters['jenis']]);
        }

        if (isset($filters['status'])) {
            $this->inState($query, self::STATES[$filters['status']]);
        }

        $page = $query->latest()->latest('id')->paginate($perPage)->withQueryString();

        return [
            'data' => array_values(array_map($this->presenter->row(...), $page->items())),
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
     * @param  Builder<Announcement>  $query
     */
    private function inState(Builder $query, string $state): void
    {
        if ($state === AnnouncementPresenter::DRAFT) {
            $query->where('status', PublicationStatus::Draft);

            return;
        }

        $public = Announcement::query()->visible()->select('id');

        if ($state === AnnouncementPresenter::LIVE) {
            $query->whereIn('id', $public);

            return;
        }

        $query->where('status', '!=', PublicationStatus::Draft)->whereNotIn('id', $public);
    }

    /**
     * @return array{status?: key-of<self::STATES>, jenis?: key-of<self::KINDS>}
     */
    private function filters(Request $request): array
    {
        $filters = [];
        $status = $request->string('filter.status')->toString();
        $kind = $request->string('filter.jenis')->toString();

        if (array_key_exists($status, self::STATES)) {
            $filters['status'] = $status;
        }

        if (array_key_exists($kind, self::KINDS)) {
            $filters['jenis'] = $kind;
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
        $size = is_numeric($size) ? clamp((int) $size, 10, 100) : 25;

        return array_values(array_unique([$size, ...array_filter([25, 50, 100], static fn (int $option): bool => $option > $size)]));
    }
}
