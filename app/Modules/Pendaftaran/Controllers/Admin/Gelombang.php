<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Libraries\TranslationInput;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use Modules\Pendaftaran\Controllers\Admin\Concerns\SettingsPage;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Services\WaveResolver;
use Modules\Pendaftaran\Services\WaveRules;

/**
 * Registration waves per academic year (D-121): opening and closing times in WIB, announcement and
 * re-registration dates, "test schedule announced later", number 1–9 (the {G} token), quota and quota
 * mode. WaveRules checks number, order and overlap; the status comes from WaveResolver. A wave without
 * registrations can be deleted. React page `Pendaftaran/Pengaturan/Gelombang` (?tahun=<academic_year_id>).
 */
class Gelombang extends BaseController
{
    use SettingsPage;

    private const DATETIMES = ['opens_at', 'closes_at', 'announcement_at', 'reregistration_starts_at', 'reregistration_ends_at'];

    private RegistrationWaveModel $waves;

    public function __construct()
    {
        $this->waves = model(RegistrationWaveModel::class);
    }

    public function index(): ResponseInterface
    {
        $yearsModel = model(AcademicYearModel::class);
        $years      = $yearsModel->newestFirst();
        $current    = $yearsModel->current();
        $byId       = array_column($years, null, 'id');
        $wanted     = (int) $this->request->getGet('tahun');
        $year       = $byId[$wanted] ?? $current ?? ($years[0] ?? null);
        $resolver   = new WaveResolver($this->waves);
        $now        = Time::now();
        $rows       = [];

        foreach ($year === null ? [] : $this->waves->forYear((int) $year['id']) as $wave) {
            $id    = (int) $wave['id'];
            $count = $this->waves->registrationCount($id);
            $row   = [
                'id'                    => $id,
                'number'                => (int) $wave['number'],
                'name'                  => (string) $wave['name'],
                'name_en'               => (string) ($wave['name_en'] ?? ''),
                'name_ar'               => (string) ($wave['name_ar'] ?? ''),
                'description'           => (string) ($wave['description'] ?? ''),
                'description_en'        => (string) ($wave['description_en'] ?? ''),
                'description_ar'        => (string) ($wave['description_ar'] ?? ''),
                'quota'                 => $wave['quota'] === null ? null : (int) $wave['quota'],
                'quota_mode'            => (string) $wave['quota_mode'],
                'online_quota'          => $wave['online_quota'] === null ? null : (int) $wave['online_quota'],
                'test_schedule_pending' => (int) $wave['test_schedule_pending'] === 1,
                'is_active'             => (int) $wave['is_active'] === 1,
                'registrations'         => $count,
                'status'                => $resolver->status($wave, $now),
                'opens_label'           => self::displayDateTime($wave['opens_at']),
                'closes_label'          => self::displayDateTime($wave['closes_at']),
                'deletable'             => $this->usedBy($id) === 0,
                'update_url'            => url_to('gelombang.ubah', $id),
                'delete_url'            => url_to('gelombang.hapus', $id),
            ];

            foreach (self::DATETIMES as $column) {
                $row[$column] = self::toDateTimeLocal($wave[$column] ?? null);
            }

            $rows[] = $row;
        }

        return Inertia::render('Pendaftaran/Pengaturan/Gelombang', [
            'title'       => lang('Pendaftaran.waves.title'),
            'description' => lang('Pendaftaran.waves.intro'),
            'breadcrumbs' => $this->breadcrumbs(lang('Pendaftaran.waves.title')),
            'years'       => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'], 'code' => (string) $row['code'], 'is_current' => (int) $row['is_current'] === 1,
            ], $years),
            'year'        => $year === null ? null : ['id' => (int) $year['id'], 'code' => (string) $year['code']],
            'waves'       => $rows,
            'next_number' => self::nextNumber(array_column($rows, 'number')),
            'quota_modes' => RegistrationWaveModel::QUOTA_MODES,
            'locales'     => $this->translationLocales(),
            'index_url'   => url_to('gelombang'),
            'create_url'  => url_to('gelombang'),
        ], lang: ['Pendaftaran', 'App']);
    }

    public function create(): RedirectResponse
    {
        return $this->save(null);
    }

    public function update(int $id): RedirectResponse
    {
        $wave = $this->waves->find($id);

        return $wave === null ? $this->notFound() : $this->save($wave);
    }

    public function delete(int $id): RedirectResponse
    {
        $wave = $this->waves->find($id);

        if ($wave === null) {
            return $this->notFound();
        }

        $used = $this->usedBy($id);

        if ($used > 0) {
            return $this->toYear((int) $wave['academic_year_id'])->with('error', lang('Pendaftaran.waves.inUse', [$wave['name'], $used]));
        }

        // Purged, so its number is free again (numberTaken counts deleted waves).
        $this->waves->delete($id, true);

        return $this->toYear((int) $wave['academic_year_id'])->with('message', lang('Pendaftaran.waves.deleted', [$wave['name']]));
    }

    /**
     * @param array<string, mixed>|null $wave
     */
    private function save(?array $wave): RedirectResponse
    {
        $count = ['permit_empty', 'is_natural_no_zero', 'less_than[100000]'];
        $rules = [
            'number'       => ['label' => lang('Pendaftaran.waves.number'), 'rules' => 'required|is_natural_no_zero|less_than[10]', 'errors' => ['required' => lang('Pendaftaran.waveRules.number'), 'is_natural_no_zero' => lang('Pendaftaran.waveRules.number'), 'less_than' => lang('Pendaftaran.waveRules.number')]],
            'name'         => ['label' => lang('Pendaftaran.waves.name'), 'rules' => 'permit_empty|max_length[60]'],
            'quota'        => ['label' => lang('Pendaftaran.waves.quota'), 'rules' => $count, 'errors' => ['is_natural_no_zero' => lang('Pendaftaran.waves.quotaNumber'), 'less_than' => lang('Pendaftaran.waves.quotaNumber')]],
            'online_quota' => ['label' => lang('Pendaftaran.waves.onlineQuota'), 'rules' => $count, 'errors' => ['is_natural_no_zero' => lang('Pendaftaran.waves.quotaNumber'), 'less_than' => lang('Pendaftaran.waves.quotaNumber')]],
            'description'  => ['label' => lang('Pendaftaran.waves.description'), 'rules' => 'permit_empty|max_length[1000]'],
        ];

        [$translations, $translationRules] = TranslationInput::read($this->request, [
            'name'        => ['max' => 60],
            'description' => ['max' => 1000, 'multiline' => true],
        ]);

        if (! $this->validate($rules + $translationRules)) {
            return $this->backWithErrors($this->validator->getErrors());
        }

        $yearId = $wave === null ? (int) $this->request->getPost('academic_year_id') : (int) $wave['academic_year_id'];

        if (model(AcademicYearModel::class)->find($yearId) === null) {
            return $this->backWithErrors(['academic_year_id' => lang('Pendaftaran.waves.yearInvalid')]);
        }

        $number = (int) $this->request->getPost('number');
        $quota  = $this->text('quota');
        $online = $this->text('online_quota');
        $data   = [
            'academic_year_id'      => $yearId,
            'number'                => $number,
            'name'                  => $this->text('name') ?? lang('Pendaftaran.waves.nameDefault', [$number]),
            'quota'                 => $quota === null ? null : (int) $quota,
            'quota_mode'            => (string) $this->request->getPost('quota_mode'),
            'online_quota'          => $online === null ? null : (int) $online,
            'test_schedule_pending' => $this->flag('test_schedule_pending'),
            'description'           => $this->text('description'),
            'is_active'             => $this->flag('is_active'),
        ] + $translations;

        $errors = [];

        foreach (self::DATETIMES as $column) {
            $value = self::fromDateTimeLocal((string) $this->request->getPost($column), in_array($column, ['closes_at', 'reregistration_ends_at'], true));

            if ($value === null) {
                $errors[$column] = lang('Pendaftaran.waveRules.time');
                $value           = '';
            }

            $data[$column] = $value;
        }

        $errors += (new WaveRules($this->waves))->check($data, $wave === null ? null : (int) $wave['id']);

        if ($data['quota_mode'] === 'close' && $data['quota'] === null) {
            $errors['quota'] ??= lang('Pendaftaran.waves.quotaNeeded');
        }

        if ($data['quota_mode'] === 'online_limit' && $data['online_quota'] === null) {
            $errors['online_quota'] ??= lang('Pendaftaran.waves.onlineQuotaNeeded');
        }

        if ($errors !== []) {
            return $this->backWithErrors($errors);
        }

        if ($data['quota_mode'] !== 'online_limit') {
            $data['online_quota'] = null;
        }

        foreach (['announcement_at', 'reregistration_starts_at', 'reregistration_ends_at'] as $column) {
            $data[$column] = $data[$column] === '' ? null : $data[$column];
        }

        if ($wave === null) {
            $this->waves->insert($data);
        } else {
            $this->waves->update((int) $wave['id'], $data);
        }

        return $this->toYear($yearId)->with('message', lang('Pendaftaran.waves.saved', [$data['name']]));
    }

    /**
     * Registrations of the wave, deleted and cancelled ones included (they keep the wave).
     */
    private function usedBy(int $waveId): int
    {
        return db_connect()->table('registrations')->where('wave_id', $waveId)->countAllResults();
    }

    private function toYear(int $yearId): RedirectResponse
    {
        return redirect()->to(url_to('gelombang') . '?tahun=' . $yearId);
    }

    private function notFound(): RedirectResponse
    {
        return redirect()->route('gelombang')->with('error', lang('Pendaftaran.notFound'));
    }

    /**
     * @param list<int> $taken
     */
    private static function nextNumber(array $taken): ?int
    {
        foreach (range(1, 9) as $number) {
            if (! in_array($number, $taken, true)) {
                return $number;
            }
        }

        return null;
    }
}
