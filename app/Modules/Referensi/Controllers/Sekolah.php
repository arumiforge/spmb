<?php

declare(strict_types=1);

namespace Modules\Referensi\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Referensi\Libraries\RegionInput;
use Modules\Referensi\Models\SchoolModel;

/**
 * Previous-school list (referensi.kelola, overhaul stage 10): the React page `Referensi/Sekolah` with a
 * server-paged table (search, filters by level, province → regency and state), add and edit in a dialog
 * (`tambah` and `<id>/ubah` open it), activate and deactivate. The demo list holds ~177k schools, so the
 * table pages in SQL: sorted by the indexed name, filters on indexed columns, options from DISTINCT queries
 * on the (province, regency, district) index. Writes go through the audited SchoolModel.
 */
class Sekolah extends BaseController
{
    /**
     * @var list<string>
     */
    private const FIELDS = ['npsn', 'name', 'level', 'ownership', 'province', 'regency', 'district', 'village', 'address'];

    /**
     * Query keys of the PHP page, sent on to the table's `filter[...]`.
     */
    private const LEGACY_FILTERS = ['jenjang', 'kabupaten', 'status'];

    private SchoolModel $schools;

    public function __construct()
    {
        $this->schools = model(SchoolModel::class);
    }

    public function index(): RedirectResponse|ResponseInterface
    {
        return $this->legacyRedirect() ?? $this->page(null);
    }

    /**
     * GET sekolah/tambah: the list with the add dialog open.
     */
    public function new(): ResponseInterface
    {
        return $this->page('new');
    }

    public function create(): RedirectResponse
    {
        $data = $this->posted();
        $data += ['source' => 'manual', 'is_active' => 1];

        if (! $this->schools->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $this->schools->errors());
        }

        return redirect()->route('referensi.sekolah')->with('message', lang('Referensi.created', [$data['name']]));
    }

    /**
     * GET sekolah/<id>/ubah: the list with the school's edit dialog open.
     */
    public function edit(int $id): ResponseInterface
    {
        return $this->page($this->findOr404($id));
    }

    public function update(int $id): RedirectResponse
    {
        $this->findOr404($id);
        $data = $this->posted();

        // is_unique needs the id placeholder value.
        if (! $this->schools->update($id, $data + ['id' => $id])) {
            return redirect()->back()->withInput()->with('errors', $this->schools->errors());
        }

        return $this->toList()->with('message', lang('Referensi.updated', [$data['name']]));
    }

    public function deactivate(int $id): RedirectResponse
    {
        $school = $this->findOr404($id);
        $this->schools->skipValidation()->update($id, ['is_active' => 0]);

        return $this->toList()->with('message', lang('Referensi.deactivated', [$school['name']]));
    }

    public function activate(int $id): RedirectResponse
    {
        $school = $this->findOr404($id);
        $this->schools->skipValidation()->update($id, ['is_active' => 1]);

        return $this->toList()->with('message', lang('Referensi.activated', [$school['name']]));
    }

    /**
     * @param 'new'|array<string, mixed>|null $editing the school whose dialog opens, 'new' for the add dialog
     */
    private function page(array|string|null $editing): ResponseInterface
    {
        $query     = (array) $this->request->getGet();
        $provinces = $this->schools->provinces();
        $chosen    = is_array($query['filter'] ?? null) ? ($query['filter']['provinsi'] ?? null) : null;
        $chosen    = is_string($chosen) && in_array($chosen, $provinces, true) ? $chosen : null;
        $regencies = $chosen === null ? [] : $this->schools->regenciesOf($chosen);

        $make = static fn (): TableParams => TableParams::make()
            ->sortable(['nama' => 'name', 'npsn' => 'npsn'], default: 'nama')
            ->tiebreaker('id')
            ->searchable(['name'])
            ->filter('jenjang', 'level', SchoolModel::LEVELS)
            ->filter('provinsi', 'province', $provinces)
            ->filter('kabupaten', 'regency', $regencies)
            ->filter('status', 'is_active', ['aktif' => 1, 'nonaktif' => 0]);

        $table = $make()->fromQuery($query);
        // Filters through TableParams; the search keeps the school-name rules of the old list (SchoolModel::searchWords).
        $where = $make()->fromQuery(['q' => ''] + $query);

        $dialog = is_array($editing) ? $this->row($editing, $this->usedBy([(int) $editing['id']])) : $editing;

        return Inertia::render('Referensi/Sekolah', [
            'title'       => lang('Referensi.listTitle'),
            'description' => lang('Referensi.listIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Referensi.settingsCrumb')],
                ['label' => lang('Referensi.title')],
            ],
            'schools' => fn (): array => $this->rows($table, $where),
            'editing' => $dialog,
            'options' => [
                'levels'    => SchoolModel::LEVELS,
                'provinces' => $provinces,
                'regencies' => $regencies,
            ],
            'defaults' => ['province' => array_values(array_map('strval', (array) setting('Referensi.provinces')))[0] ?? ''],
            'unmapped' => SekolahLain::unmappedCount(),
            'links'    => [
                'index'        => url_to('referensi.sekolah'),
                'create'       => url_to('referensi.sekolah.tambah'),
                'import'       => url_to('referensi.impor'),
                'others'       => url_to('referensi.lain'),
                'address'      => url_to('referensi.alamat'),
                'regionSearch' => RegionInput::available() ? url_to('referensi.wilayah.cari') : null,
            ],
        ], lang: ['Referensi', 'App']);
    }

    /**
     * The current page of the table.
     *
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    private function rows(TableParams $table, TableParams $where): array
    {
        $builder = db_connect()->table('ref_sekolah')
            ->select('id, npsn, name, level, ownership, province, regency, district, village, address, source, is_active');
        $where->applyWhere($builder);
        $this->search($builder, $table->search());

        $total = (int) $builder->countAllResults(false);
        $meta  = $table->meta($total);
        $table->applySort($builder);

        $schools = $builder->limit((int) $meta['perPage'], ((int) $meta['page'] - 1) * (int) $meta['perPage'])->get()->getResultArray();
        $usedBy  = $this->usedBy(array_map(static fn (array $row): int => (int) $row['id'], $schools));

        return [
            'data' => array_map(fn (array $row): array => $this->row($row, $usedBy), $schools),
            'meta' => $meta,
        ];
    }

    /**
     * Every word must appear in the name, district or regency, or start the NPSN ("sdn jati" finds
     * "SD NEGERI 1 JATI KULON").
     */
    private function search(BaseBuilder $builder, string $q): void
    {
        if ($q === '') {
            return;
        }

        $words = SchoolModel::searchWords($q);

        foreach ($words === [] ? [mb_strtolower($q)] : $words as $word) {
            $builder->groupStart()
                ->like('name', $word)
                ->orLike('npsn', $word, 'after')
                ->orLike('district', $word)
                ->orLike('regency', $word)
                ->groupEnd();
        }
    }

    /**
     * @param array<string, mixed> $school
     * @param array<int, int>      $usedBy school id => registrations
     *
     * @return array<string, mixed>
     */
    private function row(array $school, array $usedBy): array
    {
        $id     = (int) $school['id'];
        $active = (int) $school['is_active'] === 1;
        $place  = array_filter([
            (string) ($school['district'] ?? '') !== '' ? 'Kec. ' . $school['district'] : '',
            (string) ($school['regency'] ?? ''),
        ], static fn (string $part): bool => $part !== '');

        return [
            'id'        => $id,
            'npsn'      => (string) ($school['npsn'] ?? ''),
            'name'      => (string) $school['name'],
            'level'     => (string) $school['level'],
            'ownership' => (string) ($school['ownership'] ?? ''),
            'province'  => (string) ($school['province'] ?? ''),
            'regency'   => (string) ($school['regency'] ?? ''),
            'district'  => (string) ($school['district'] ?? ''),
            'village'   => (string) ($school['village'] ?? ''),
            'address'   => (string) ($school['address'] ?? ''),
            'place'     => implode(', ', $place),
            'source'    => (string) $school['source'],
            'active'    => $active,
            'usedBy'    => $usedBy[$id] ?? 0,
            'links'     => [
                'edit'   => url_to('referensi.sekolah.ubah', $id),
                'toggle' => url_to($active ? 'referensi.sekolah.nonaktifkan' : 'referensi.sekolah.aktifkan', $id),
            ],
        ];
    }

    /**
     * Registrations that chose each school (one grouped query for the page).
     *
     * @param list<int> $ids
     *
     * @return array<int, int>
     */
    private function usedBy(array $ids): array
    {
        $db = db_connect();

        if ($ids === [] || ! $db->tableExists('registrations')) {
            return [];
        }

        $rows = $db->table('registrations')
            ->select('origin_school_id, COUNT(*) AS total')
            ->whereIn('origin_school_id', $ids)
            ->where('deleted_at', null)
            ->groupBy('origin_school_id')
            ->get()->getResultArray();

        return array_map('intval', array_column($rows, 'total', 'origin_school_id'));
    }

    /**
     * Back to the list the action came from (keeps its search, filters and page), else the plain list.
     */
    private function toList(): RedirectResponse
    {
        $list    = url_to('referensi.sekolah');
        $referer = $this->request->getHeaderLine('Referer');

        if ($referer !== '' && str_starts_with($referer, $list) && in_array(substr($referer, strlen($list), 1), ['', '?'], true)) {
            return redirect()->to($referer);
        }

        return redirect()->to($list);
    }

    /**
     * Addresses of the PHP list (`?jenjang=MI&status=aktif`) are sent on to the table's parameters.
     */
    private function legacyRedirect(): ?RedirectResponse
    {
        $query  = (array) $this->request->getGet();
        $legacy = array_intersect_key($query, array_flip(self::LEGACY_FILTERS));

        if ($legacy === []) {
            return null;
        }

        $query  = array_diff_key($query, $legacy);
        $filter = is_array($query['filter'] ?? null) ? $query['filter'] : [];

        foreach ($legacy as $key => $value) {
            if (is_string($value) && $value !== '' && ! isset($filter[$key])) {
                $filter[$key] = $value;
            }
        }

        // The regency filter works inside a province: take the province of that regency.
        if (isset($filter['kabupaten']) && ! isset($filter['provinsi'])) {
            $row = db_connect()->table('ref_sekolah')->select('province')->where('regency', $filter['kabupaten'])->where('province IS NOT NULL')->limit(1)->get()->getRowArray();

            if ($row !== null) {
                $filter['provinsi'] = (string) $row['province'];
            }
        }

        if ($filter !== []) {
            $query['filter'] = $filter;
        }

        return redirect()->to(url_to('referensi.sekolah') . ($query === [] ? '' : '?' . http_build_query($query)));
    }

    /**
     * @return array<string, mixed>
     */
    private function posted(): array
    {
        $data = [];

        foreach (self::FIELDS as $field) {
            $data[$field] = (string) $this->request->getPost($field);
        }

        $data['npsn'] = preg_replace('/\s+/', '', $data['npsn']);

        /** @var array<string, mixed> */
        return SchoolModel::normalise($data);
    }

    /**
     * @return array<string, mixed>
     */
    private function findOr404(int $id): array
    {
        $school = $this->schools->find($id);

        if ($school === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $school;
    }
}
