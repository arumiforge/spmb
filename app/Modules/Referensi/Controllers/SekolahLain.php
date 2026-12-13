<?php

declare(strict_types=1);

namespace Modules\Referensi\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Referensi\Libraries\RegionInput;
use Modules\Referensi\Models\SchoolModel;

/**
 * Schools typed during registration because they were not in the list ("Sekolah lain").
 * Staff map each typed name to a list entry (or add it to the list); the
 * registrations are updated through RegistrationModel, so every change is audited.
 * React pages `Referensi/SekolahLain` (server-paged groups) and `Referensi/Petakan`
 * (school search against `referensi.cari`, add-and-assign form), overhaul stage 10.
 */
class SekolahLain extends BaseController
{
    /**
     * Number of registrations still waiting for a mapping (0 when Pendaftaran has no table yet).
     */
    public static function unmappedCount(): int
    {
        $db = db_connect();

        if (! $db->tableExists('registrations')) {
            return 0;
        }

        return self::unmapped($db->table('registrations'))->countAllResults();
    }

    public function index(): ResponseInterface
    {
        $table = TableParams::make()
            ->sortable(['jumlah' => 'total', 'nama' => 'name'], default: '-jumlah')
            ->tiebreaker('name')
            ->searchable(['origin_school_name'])
            ->fromRequest($this->request);

        $rows = static function () use ($table): array {
            $builder = self::unmapped(db_connect()->table('registrations'))
                ->select('MIN(TRIM(origin_school_name)) AS name, COUNT(*) AS total')
                ->groupBy('TRIM(origin_school_name)');

            return $table->paginate($builder, static fn (array $group): array => [
                'name'  => (string) $group['name'],
                'total' => (int) $group['total'],
                'url'   => url_to('referensi.lain.petakan') . '?' . http_build_query(['nama' => (string) $group['name']]),
            ]);
        };

        return Inertia::render('Referensi/SekolahLain', [
            'title'       => lang('Referensi.othersTitle'),
            'description' => lang('Referensi.othersIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Referensi.title'), 'url' => url_to('referensi.sekolah')],
                ['label' => lang('Referensi.others')],
            ],
            'groups' => $rows,
            'links'  => ['schools' => url_to('referensi.sekolah')],
        ], lang: ['Referensi', 'App']);
    }

    public function map(): RedirectResponse|ResponseInterface
    {
        $name = $this->typedName((string) $this->request->getGet('nama'));

        if ($name === '') {
            return redirect()->route('referensi.lain');
        }

        $count = count($this->registrationIds($name));

        if ($count === 0) {
            return redirect()->route('referensi.lain')->with('warning', lang('Referensi.mapNothing'));
        }

        $q          = mb_substr(trim((string) ($this->request->getGet('q') ?? $name)), 0, 100);
        $suggested  = SchoolModel::normaliseName($name);
        $candidates = array_map(static fn (array $school): array => [
            'id'    => (int) $school['id'],
            'npsn'  => (string) ($school['npsn'] ?? ''),
            'name'  => (string) $school['name'],
            'level' => (string) $school['level'],
            'label' => (string) $school['label'],
        ], model(SchoolModel::class)->search($q));

        return Inertia::render('Referensi/Petakan', [
            'title'       => lang('Referensi.mapTitle'),
            'description' => lang('Referensi.mapIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Referensi.title'), 'url' => url_to('referensi.sekolah')],
                ['label' => lang('Referensi.others'), 'url' => url_to('referensi.lain')],
                ['label' => lang('Referensi.othersMap')],
            ],
            'typed'      => ['name' => $name, 'count' => $count],
            'q'          => $q,
            'candidates' => $candidates,
            'levels'     => SchoolModel::LEVELS,
            'newSchool'  => [
                'name'     => $suggested,
                'level'    => str_starts_with(mb_strtoupper($suggested), 'MI') ? 'MI' : 'SD',
                'province' => array_values(array_map('strval', (array) setting('Referensi.provinces')))[0] ?? '',
            ],
            'links' => [
                'assign'       => url_to('referensi.lain.petakan'),
                'add'          => url_to('referensi.lain.tambah'),
                'search'       => url_to('referensi.cari'),
                'back'         => url_to('referensi.lain'),
                'regionSearch' => RegionInput::available() ? url_to('referensi.wilayah.cari') : null,
            ],
        ], lang: ['Referensi', 'App']);
    }

    public function assign(): RedirectResponse
    {
        $name     = $this->typedName((string) $this->request->getPost('nama'));
        $schoolId = (int) $this->request->getPost('school_id');
        $school   = $schoolId > 0 ? model(SchoolModel::class)->find($schoolId) : null;

        if ($school === null) {
            return redirect()->back()->with('error', lang('Referensi.mapChooseFirst'));
        }

        return $this->mapTo($name, $school);
    }

    public function addAndAssign(): RedirectResponse
    {
        $name    = $this->typedName((string) $this->request->getPost('nama'));
        $schools = model(SchoolModel::class);
        $data    = [];

        foreach (['name', 'level', 'ownership', 'province', 'regency', 'district'] as $field) {
            $data[$field] = (string) $this->request->getPost($field);
        }

        $data = SchoolModel::normalise($data) + ['source' => 'manual', 'is_active' => 1];

        if (! $schools->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $schools->errors());
        }

        return $this->mapTo($name, $schools->find($schools->getInsertID()));
    }

    /**
     * Points every unmapped registration that typed $name to $school.
     *
     * @param array<string, mixed> $school
     */
    private function mapTo(string $name, array $school): RedirectResponse
    {
        $ids = $this->registrationIds($name);

        if ($ids === []) {
            return redirect()->route('referensi.lain')->with('warning', lang('Referensi.mapNothing'));
        }

        $registrations = model(RegistrationModel::class);

        foreach ($ids as $id) {
            $registrations->update($id, ['origin_school_id' => (int) $school['id']]);
        }

        service('audit')->log('school_mapped', 'ref_sekolah', (int) $school['id'], ['origin_school_name' => $name], [
            'origin_school_id' => (int) $school['id'],
            'registrations'    => count($ids),
        ], $name . ' → ' . $school['name']);

        return redirect()->route('referensi.lain')
            ->with('message', lang('Referensi.mapped', [count($ids), $school['name']]));
    }

    /**
     * @return list<int>
     */
    private function registrationIds(string $name): array
    {
        $rows = self::unmapped(db_connect()->table('registrations'))
            ->select('id')
            ->where('TRIM(origin_school_name)', $name)
            ->get()->getResultArray();

        return array_map('intval', array_column($rows, 'id'));
    }

    private function typedName(string $name): string
    {
        return mb_substr(trim($name), 0, 150);
    }

    /**
     * @template T of \CodeIgniter\Database\BaseBuilder
     *
     * @param T $builder
     *
     * @return T
     */
    private static function unmapped($builder)
    {
        return $builder->where('origin_school_id', null)
            ->where('origin_school_name IS NOT NULL')
            ->where("TRIM(origin_school_name) != ''")
            ->where('deleted_at', null);
    }
}
