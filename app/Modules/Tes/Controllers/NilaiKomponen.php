<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Services\ScoreSummary;

/**
 * Pengaturan → Komponen Nilai (D-123, overhaul stage 12), permission nilai.atur, React page `Tes/NilaiKomponen`:
 * the test components of one academic year (the current one, or `?tahun=<id>`), added and edited in a dialog,
 * put in order by dragging (one `urutkan` request with every id, D-152), switched on or off, and deleted while no
 * result uses them. Once results use a component its kind, range and grade options are fixed. Writes go through
 * the audited model (the order as one audit entry); a change that affects totals (weight, on/off) recomputes
 * the summaries of the year's registrations that have results.
 */
class NilaiKomponen extends BaseController
{
    private TestComponentModel $components;

    public function __construct()
    {
        $this->components = model(TestComponentModel::class);
    }

    /**
     * GET admin/pengaturan/nilai[?tahun=<id>].
     */
    public function index(): RedirectResponse|ResponseInterface
    {
        $years   = model(AcademicYearModel::class, false);
        $current = $years->currentId();
        $yearId  = (int) ($this->request->getGet('tahun') ?? $current);
        $year    = $years->find($yearId);

        if ($year === null) {
            return redirect()->route('tes.nilai.komponen')->with('error', lang('TesNilai.yearNotFound'));
        }

        $rows   = $this->components->forYear($yearId);
        $counts = $this->components->resultCounts(array_map('intval', array_column($rows, 'id')));

        return Inertia::render('Tes/NilaiKomponen', [
            'title'       => lang('TesNilai.componentsTitle'),
            'description' => lang('TesNilai.componentsIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('TesNilai.settings')],
                ['label' => lang('TesNilai.componentsTitle')],
            ],
            'year'  => ['id' => $yearId, 'code' => (string) $year['code'], 'current' => $yearId === $current],
            'years' => array_map(static fn (array $row): array => [
                'value' => (string) $row['id'],
                'label' => (int) $row['id'] === $current ? lang('TesNilai.yearCurrent', [$row['code']]) : (string) $row['code'],
            ], $years->newestFirst()),
            'components' => array_map(fn (array $row): array => $this->row($row, $counts[(int) $row['id']] ?? 0), $rows),
            'limits'     => [
                'codeMax'      => TestComponentModel::CODE_MAX,
                'nameMax'      => TestComponentModel::NAME_MAX,
                'valueMin'     => TestComponentModel::VALUE_MIN,
                'valueMax'     => TestComponentModel::VALUE_MAX,
                'weightMax'    => TestComponentModel::WEIGHT_MAX,
                'optionsMin'   => TestComponentModel::OPTIONS_MIN,
                'optionsMax'   => TestComponentModel::OPTIONS_MAX,
                'optionLength' => TestComponentModel::OPTION_LENGTH,
            ],
            'links' => [
                'index'  => url_to('tes.nilai.komponen'),
                'create' => url_to('tes.nilai.komponen.tambah'),
                'order'  => url_to('tes.nilai.komponen.urutkan'),
            ],
        ], lang: ['TesNilai', 'App']);
    }

    /**
     * POST admin/pengaturan/nilai/tambah: tahun (year id) plus the component fields.
     */
    public function create(): RedirectResponse
    {
        $yearId = (int) $this->request->getPost('tahun');

        if (model(AcademicYearModel::class, false)->find($yearId) === null) {
            return redirect()->route('tes.nilai.komponen')->with('error', lang('TesNilai.yearNotFound'));
        }

        $checked = $this->components->validateComponent($yearId, (array) $this->request->getPost());

        if ($checked['errors'] !== []) {
            return redirect()->back()->withInput()->with('errors', $checked['errors']);
        }

        $data               = self::columns($checked['data']);
        $data['sort_order'] = $this->components->nextSortOrder($yearId);
        $this->components->insert($data);

        return $this->toList($yearId)->with('message', lang('TesNilai.componentSaved', [$data['name']]));
    }

    /**
     * POST admin/pengaturan/nilai/{id}/ubah.
     */
    public function update(int $id): RedirectResponse
    {
        $component = $this->find($id);

        if ($component === null) {
            return $this->notFound();
        }

        $yearId  = (int) $component['academic_year_id'];
        $used    = $this->components->isUsed($id);
        $checked = $this->components->validateComponent($yearId, (array) $this->request->getPost(), $component, $used);

        if ($checked['errors'] !== []) {
            return redirect()->back()->withInput()->with('errors', $checked['errors']);
        }

        $data = self::columns($checked['data']);
        unset($data['academic_year_id']);
        $this->components->update($id, $data);

        if ($used && self::affectsTotals($component, $data)) {
            $this->recompute($yearId);
        }

        return $this->toList($yearId)->with('message', lang('TesNilai.componentSaved', [$data['name']]));
    }

    /**
     * POST admin/pengaturan/nilai/{id}/aktif: aktif = 1 (use again) or 0 (stop using; values stay).
     */
    public function toggle(int $id): RedirectResponse
    {
        $component = $this->find($id);

        if ($component === null) {
            return $this->notFound();
        }

        $on     = $this->request->getPost('aktif') === '1';
        $yearId = (int) $component['academic_year_id'];

        if ((int) $component['is_active'] !== ($on ? 1 : 0)) {
            $this->components->update($id, ['is_active' => $on ? 1 : 0]);

            if ($this->components->isUsed($id)) {
                $this->recompute($yearId);
            }
        }

        return $this->toList($yearId)->with('message', lang($on ? 'TesNilai.componentTurnedOn' : 'TesNilai.componentTurnedOff', [$component['name']]));
    }

    /**
     * POST admin/pengaturan/nilai/{id}/hapus: only while no result uses the component.
     */
    public function delete(int $id): RedirectResponse
    {
        $component = $this->find($id);

        if ($component === null) {
            return $this->notFound();
        }

        $yearId = (int) $component['academic_year_id'];

        if ($this->components->isUsed($id)) {
            return $this->toList($yearId)->with('error', lang('TesNilai.componentInUse', [$component['name']]));
        }

        $this->components->delete($id);

        return $this->toList($yearId)->with('message', lang('TesNilai.componentDeleted', [$component['name']]));
    }

    /**
     * POST admin/pengaturan/nilai/urutkan: tahun and ids = every component id of that year in the new order.
     */
    public function reorder(): RedirectResponse
    {
        $yearId = (int) $this->request->getPost('tahun');
        $ids    = $this->request->getPost('ids');
        $valid  = is_array($ids) && array_is_list($ids)
            && array_filter($ids, static fn (mixed $id): bool => ! is_string($id) || ! ctype_digit($id)) === [];

        if (! $valid || ! $this->components->reorder($yearId, array_map('intval', $ids))) {
            return $this->toList($yearId)->with('error', lang('TesNilai.orderInvalid'));
        }

        return $this->toList($yearId)->with('message', lang('TesNilai.orderSaved'));
    }

    /**
     * A component for the page.
     *
     * @param array<string, mixed> $row decoded row
     *
     * @return array<string, mixed>
     */
    private function row(array $row, int $results): array
    {
        $id = (int) $row['id'];

        return [
            'id'      => $id,
            'code'    => (string) $row['code'],
            'name'    => (string) $row['name'],
            'kind'    => (string) $row['kind'],
            'min'     => TestComponentModel::plain($row['min_score']),
            'max'     => TestComponentModel::plain($row['max_score']),
            'weight'  => TestComponentModel::plain($row['weight']),
            'options' => $row['grade_options'],
            'active'  => (int) $row['is_active'] === 1,
            'results' => $results,
            'links'   => [
                'update' => url_to('tes.nilai.komponen.ubah', $id),
                'toggle' => url_to('tes.nilai.komponen.aktif', $id),
                'delete' => $results === 0 ? url_to('tes.nilai.komponen.hapus', $id) : null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null decoded row
     */
    private function find(int $id): ?array
    {
        $row = $this->components->find($id);

        return $row === null ? null : TestComponentModel::decode($row);
    }

    /**
     * Checked data → table columns (options as JSON).
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private static function columns(array $data): array
    {
        $data['grade_options'] = $data['grade_options'] === null ? null : json_encode(array_values($data['grade_options']), JSON_UNESCAPED_UNICODE);

        return $data;
    }

    /**
     * Whether an edit of a used component changes how totals are worked out (weight or on/off).
     *
     * @param array<string, mixed> $before decoded row
     * @param array<string, mixed> $after  columns
     */
    private static function affectsTotals(array $before, array $after): bool
    {
        $weight = static fn (mixed $value): ?string => $value === null || $value === '' ? null : number_format((float) $value, 2, '.', '');

        return $weight($before['weight']) !== $weight($after['weight']) || (int) $before['is_active'] !== (int) $after['is_active'];
    }

    /**
     * Recomputes the summaries of every registration of the year that has a result.
     */
    private function recompute(int $yearId): void
    {
        $ids = db_connect()->table('test_results tr')->distinct()->select('tr.registration_id')
            ->join('test_components c', 'c.id = tr.component_id')
            ->where('c.academic_year_id', $yearId)
            ->get()->getResultArray();

        (new ScoreSummary())->recomputeMany(array_map('intval', array_column($ids, 'registration_id')));
    }

    private function toList(int $yearId): RedirectResponse
    {
        $current = model(AcademicYearModel::class, false)->currentId();

        return redirect()->to(url_to('tes.nilai.komponen') . ($yearId > 0 && $yearId !== $current ? '?tahun=' . $yearId : ''));
    }

    private function notFound(): RedirectResponse
    {
        return redirect()->route('tes.nilai.komponen')->with('error', lang('TesNilai.componentNotFound'));
    }
}
