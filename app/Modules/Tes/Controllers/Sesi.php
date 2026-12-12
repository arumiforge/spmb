<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Tes\Libraries\SessionGenerator;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestRoomModel;
use Modules\Tes\Models\TestSessionModel;

/**
 * Test sessions (FR-TEST-01, D-059, overhaul stage 9): the React page `Tes/Sesi` (paged list with filters and
 * seat counts; add and edit in a dialog; (de)activate; delete) and `Tes/SesiBuatBanyak` (the generator for many
 * sessions at once). Rules live in TestSessionModel::validateSession(); writes go through the audited model, and
 * the generator logs one `sessions_generated` event (SessionGenerator::create()).
 *
 * Generator flow: POST pratinjau checks the input; with errors it redirects back with field errors, otherwise it
 * keeps the input in a one-time session key and redirects to the generator page, which computes the preview
 * from it (read only) and shows it under the form. "Buat N sesi" posts the previewed input to buat-banyak.
 */
class Sesi extends BaseController
{
    /**
     * One-time session key: the generator input of the last valid preview.
     */
    public const PREVIEW_KEY = 'tes_generator_input';

    /**
     * Sessions of one preview day sent to the page; the day's totals always count all of them.
     */
    public const PREVIEW_DAY_ROWS = 40;

    /**
     * Time filter of the list: without a choice (and without a date) it shows today and later.
     */
    public const TIME_FILTERS = ['akan-datang', 'lewat', 'semua'];

    /**
     * Columns whose change moves every participant (asks for confirmation).
     *
     * @var array<string, string> column => language key of its label
     */
    private const SCHEDULE_FIELDS = [
        'test_date' => 'TesJadwal.sessionDate',
        'starts_at' => 'TesJadwal.sessionStart',
        'ends_at'   => 'TesJadwal.sessionEnd',
        'room_id'   => 'TesJadwal.sessionRoom',
    ];

    private TestSessionModel $sessions;

    public function __construct()
    {
        $this->sessions = model(TestSessionModel::class);
    }

    public function index(): ResponseInterface
    {
        return $this->listPage(null);
    }

    /**
     * GET sesi/tambah[?tanggal=Y-m-d]: the list with the add dialog open.
     */
    public function new(): ResponseInterface
    {
        return $this->listPage('new');
    }

    public function create(): RedirectResponse
    {
        return $this->save(null);
    }

    /**
     * GET sesi/(:num)/ubah: the list with the session's edit dialog open.
     */
    public function edit(int $id): RedirectResponse|ResponseInterface
    {
        $session = $this->sessions->findWithStats($id);

        if ($session === null) {
            return $this->notFound();
        }

        return $this->listPage($this->row($session, $this->waveNames((int) $session['academic_year_id']), date('Y-m-d')));
    }

    public function update(int $id): RedirectResponse
    {
        $session = $this->sessions->find($id);

        return $session === null ? $this->notFound() : $this->save($session);
    }

    public function activate(int $id): RedirectResponse
    {
        return $this->setActive($id, true);
    }

    public function deactivate(int $id): RedirectResponse
    {
        return $this->setActive($id, false);
    }

    public function delete(int $id): RedirectResponse
    {
        $session = $this->sessions->find($id);

        if ($session === null) {
            return $this->notFound();
        }

        $label = $this->label($session);
        $used  = $this->sessions->assignmentCount($id);

        if ($used > 0) {
            return redirect()->back()->with('error', lang('TesJadwal.sessionInUse', [$label, $used]));
        }

        $this->sessions->delete($id);

        return redirect()->back()->with('message', lang('TesJadwal.sessionDeleted', [$label]));
    }

    /**
     * GET sesi/buat-banyak: the generator form, with the preview of the last valid "Lihat pratinjau".
     */
    public function generator(): ResponseInterface
    {
        $input = session(self::PREVIEW_KEY);
        session()->remove(self::PREVIEW_KEY);
        $preview = null;
        $form    = SessionGenerator::defaults();

        if (is_array($input)) {
            $form    = $input;
            $result  = (new SessionGenerator())->preview($input);
            $preview = $result['errors'] === [] ? self::previewProps($result) : null;
        }

        $year = model(AcademicYearModel::class, false)->currentId();

        return Inertia::render('Tes/SesiBuatBanyak', [
            'title'       => lang('TesJadwal.genTitle'),
            'description' => lang('TesJadwal.genIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Tes.breadcrumb')],
                ['label' => lang('TesJadwal.sessionsTitle'), 'url' => url_to('tes.sesi')],
                ['label' => lang('TesJadwal.genTitle')],
            ],
            'values'  => self::formValues($form),
            'preview' => $preview,
            'rooms'   => array_map(static fn (array $room): array => [
                'id' => (int) $room['id'], 'name' => (string) $room['name'], 'capacity' => (int) $room['capacity'],
            ], model(TestRoomModel::class)->active()),
            'waves'  => self::options($this->waveNames($year)),
            'limits' => [
                'maxSlots'    => SessionGenerator::MAX_SLOTS,
                'maxDays'     => SessionGenerator::MAX_DAYS,
                'maxSessions' => SessionGenerator::MAX_SESSIONS,
                'duration'    => SessionGenerator::duration(),
            ],
            'links' => [
                'preview'  => url_to('tes.sesi.pratinjau'),
                'create'   => url_to('tes.sesi.buat-banyak'),
                'sessions' => url_to('tes.sesi'),
                'rooms'    => url_to('tes.ruang'),
                'calendar' => url_to('tes.kalender'),
            ],
        ], lang: ['TesJadwal', 'Tes', 'App']);
    }

    /**
     * POST sesi/buat-banyak/pratinjau: checks the input; see the class comment for the flow.
     */
    public function preview(): RedirectResponse
    {
        $input   = $this->generatorInput($this->request->getPost());
        $preview = (new SessionGenerator())->preview($input);

        if ($preview['errors'] !== []) {
            return redirect()->route('tes.sesi.buat-banyak')->withInput()->with('errors', $preview['errors']);
        }

        session()->set(self::PREVIEW_KEY, $input);

        return redirect()->route('tes.sesi.buat-banyak');
    }

    public function generate(): RedirectResponse
    {
        $input = $this->generatorInput($this->request->getPost());

        try {
            $count = (new SessionGenerator())->create($input, (int) auth()->id());
        } catch (InvalidArgumentException $e) {
            // Show the form again with a fresh preview: someone may have added sessions or holidays meanwhile.
            session()->set(self::PREVIEW_KEY, $input);

            return redirect()->route('tes.sesi.buat-banyak')->with('error', $e->getMessage());
        }

        return redirect()->route('tes.sesi')->with('message', lang('TesJadwal.genDone', [$count]));
    }

    /**
     * @param 'new'|array<string, mixed>|null $editing the add dialog, a session row (edit dialog) or none
     */
    private function listPage(array|string|null $editing): ResponseInterface
    {
        $year      = model(AcademicYearModel::class, false)->currentId();
        $today     = date('Y-m-d');
        $waveNames = $this->waveNames($year);
        $rooms     = model(TestRoomModel::class)->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll();
        $dates     = $this->sessions->datesOfYear($year);

        $table = TableParams::make()
            ->sortable([
                'tanggal' => 's.test_date, s.starts_at, r.sort_order',
                'jam'     => 's.starts_at, s.test_date, r.sort_order',
            ], default: 'tanggal')
            ->searchable(['s.label', 'r.name'])
            ->filter('tanggal', 's.test_date', $dates)
            ->filter('gelombang', 's.wave_id', ['semua' => null] + array_combine(array_map('strval', array_keys($waveNames)), array_keys($waveNames)))
            ->filter('ruang', 's.room_id', array_map('intval', array_column($rooms, 'id')))
            ->filter('status', 's.is_active', ['aktif' => 1, 'nonaktif' => 0])
            ->filter('waktu', static function (BaseBuilder $query, string $value) use ($today): void {
                if ($value === 'akan-datang') {
                    $query->where('s.test_date >=', $today);
                } elseif ($value === 'lewat') {
                    $query->where('s.test_date <', $today);
                }
            }, self::TIME_FILTERS)
            ->tiebreaker('s.id')
            ->fromRequest($this->request);

        $activeRooms = array_values(array_filter($rooms, static fn (array $room): bool => (int) $room['is_active'] === 1));
        $date        = (string) $this->request->getGet('tanggal');
        $start       = '07:30';

        return Inertia::render('Tes/Sesi', [
            'title'       => lang('TesJadwal.sessionsTitle'),
            'description' => lang('TesJadwal.sessionsIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Tes.breadcrumb')],
                ['label' => lang('TesJadwal.sessionsTitle')],
            ],
            'sessions' => function () use ($table, $year, $today, $waveNames): array {
                $builder = $this->sessions->statsBuilder(['academic_year_id' => $year]);

                // Without a time or date filter the list starts today.
                if (! isset($table->filters()['waktu']) && ! isset($table->filters()['tanggal'])) {
                    $builder->where('s.test_date >=', $today);
                }

                return $table->paginate($builder, fn (array $row): array => $this->row(TestSessionModel::statsRow($row), $waveNames, $today));
            },
            'hasAny'  => $dates !== [],
            'options' => [
                'dates' => array_map(static fn (string $d): array => ['value' => $d, 'label' => TestSchedule::dayLabel($d)], $dates),
                'waves' => [['value' => 'semua', 'label' => lang('TesJadwal.filterWaveNone')], ...self::options($waveNames)],
                'rooms' => array_map(static fn (array $room): array => ['value' => (string) $room['id'], 'label' => (string) $room['name']], $rooms),
            ],
            'form' => [
                'rooms' => array_map(static fn (array $room): array => [
                    'id' => (int) $room['id'], 'name' => (string) $room['name'], 'capacity' => (int) $room['capacity'], 'active' => (int) $room['is_active'] === 1,
                ], $rooms),
                'waves'    => self::options($waveNames),
                'defaults' => [
                    'test_date' => TestSessionModel::isDate($date) ? $date : '',
                    'starts_at' => $start,
                    'ends_at'   => SessionGenerator::addMinutes($start, SessionGenerator::duration()),
                    'room_id'   => isset($activeRooms[0]) ? (string) $activeRooms[0]['id'] : '',
                ],
                'duration' => SessionGenerator::duration(),
                'quotaMax' => TestSessionModel::QUOTA_MAX,
            ],
            'editing' => $editing,
            'today'   => $today,
            'links'   => [
                'index'     => url_to('tes.sesi'),
                'create'    => url_to('tes.sesi.tambah'),
                'generator' => url_to('tes.sesi.buat-banyak'),
                'calendar'  => url_to('tes.kalender'),
                'rooms'     => url_to('tes.ruang'),
            ],
        ], lang: ['TesJadwal', 'Tes', 'App']);
    }

    /**
     * One session for the page, from a withStats() row.
     *
     * @param array<string, mixed> $session
     * @param array<int, string>   $waveNames
     *
     * @return array<string, mixed>
     */
    private function row(array $session, array $waveNames, string $today): array
    {
        $id     = (int) $session['id'];
        $waveId = $session['wave_id'] === null ? null : (int) $session['wave_id'];
        $active = (int) $session['is_active'] === 1;

        return [
            'id'       => $id,
            'date'     => (string) $session['test_date'],
            'day'      => TestSchedule::dayLabel((string) $session['test_date']),
            'time'     => TestSchedule::timeLabel((string) $session['starts_at'], (string) $session['ends_at']),
            'startsAt' => substr((string) $session['starts_at'], 0, 5),
            'endsAt'   => substr((string) $session['ends_at'], 0, 5),
            'label'    => (string) ($session['label'] ?? ''),
            'notes'    => (string) ($session['notes'] ?? ''),
            'room'     => ['id' => (int) $session['room_id'], 'name' => (string) $session['room_name']],
            'wave'     => $waveId === null ? null : ['id' => $waveId, 'name' => $waveNames[$waveId] ?? ''],
            'quota'    => (int) $session['quota'],
            'filled'   => (int) $session['filled'],
            'free'     => (int) $session['free'],
            'active'   => $active,
            'past'     => (string) $session['test_date'] < $today,
            'links'    => [
                'update' => url_to('tes.sesi.ubah', $id),
                'toggle' => url_to($active ? 'tes.sesi.nonaktifkan' : 'tes.sesi.aktifkan', $id),
                'delete' => (int) $session['assigned'] === 0 ? url_to('tes.sesi.hapus', $id) : null,
            ],
        ];
    }

    /**
     * The generator's preview for the page: totals, the sessions per day and the skipped ones.
     *
     * @param array<string, mixed> $preview SessionGenerator::preview() without errors
     *
     * @return array<string, mixed>
     */
    private static function previewProps(array $preview): array
    {
        $perDay = [];

        foreach ($preview['sessions'] as $row) {
            $perDay[$row['test_date']][] = [
                'time'  => TestSchedule::timeLabel($row['starts_at'], $row['ends_at']),
                'room'  => $row['room_name'],
                'label' => $row['label'],
                'quota' => $row['quota'],
            ];
        }

        $input = $preview['input'];

        return [
            'count' => $preview['count'],
            'seats' => $preview['seats'],
            'days'  => array_map(static fn (array $day): array => $day + [
                'rows' => array_slice($perDay[$day['date']] ?? [], 0, self::PREVIEW_DAY_ROWS),
            ], $preview['days']),
            'skippedHolidays' => $preview['skippedHolidays'],
            'skippedOverlaps' => $preview['skippedOverlaps'],
            'input'           => [
                'date_from' => $input['date_from'],
                'date_to'   => $input['date_to'],
                'weekdays'  => $input['weekdays'],
                'slots'     => array_map(static fn (array $s): array => ['start' => substr($s['start'], 0, 5), 'end' => substr($s['end'], 0, 5)], $input['slots']),
                'rooms'     => $input['rooms'],
                'wave_id'   => $input['wave_id'],
                'label'     => $input['label'],
            ],
        ];
    }

    /**
     * Generator input (SessionGenerator) → the form's values (strings, times as HH:MM).
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private static function formValues(array $input): array
    {
        $slots = array_map(static fn (array $s): array => [
            'start' => substr((string) ($s['start'] ?? ''), 0, 5),
            'end'   => substr((string) ($s['end'] ?? ''), 0, 5),
        ], array_values((array) ($input['slots'] ?? [])));

        return [
            'date_from' => (string) ($input['date_from'] ?? ''),
            'date_to'   => (string) ($input['date_to'] ?? ''),
            'weekdays'  => array_map('strval', array_values((array) ($input['weekdays'] ?? []))),
            'slots'     => $slots === [] ? [['start' => '', 'end' => '']] : $slots,
            'rooms'     => array_map('strval', array_values((array) ($input['rooms'] ?? []))),
            'wave_id'   => (string) ($input['wave_id'] ?? ''),
            'label'     => (string) ($input['label'] ?? ''),
        ];
    }

    /**
     * Raw POST of the generator form → SessionGenerator input. Slots come as `slots[i][start|end]`.
     *
     * @param array<string, mixed> $post
     *
     * @return array<string, mixed>
     */
    private function generatorInput(array $post): array
    {
        $slots = [];

        foreach (array_values((array) ($post['slots'] ?? [])) as $slot) {
            $slot    = (array) $slot;
            $slots[] = ['start' => trim((string) ($slot['start'] ?? '')), 'end' => trim((string) ($slot['end'] ?? ''))];
        }

        return [
            'date_from' => trim((string) ($post['date_from'] ?? '')),
            'date_to'   => trim((string) ($post['date_to'] ?? '')),
            'weekdays'  => array_map('intval', (array) ($post['weekdays'] ?? [])),
            'slots'     => $slots,
            'rooms'     => array_map('intval', (array) ($post['rooms'] ?? [])),
            'wave_id'   => ($post['wave_id'] ?? '') === '' ? null : (int) $post['wave_id'],
            'label'     => trim((string) ($post['label'] ?? '')),
        ];
    }

    private function setActive(int $id, bool $active): RedirectResponse
    {
        $session = $this->sessions->find($id);

        if ($session === null) {
            return $this->notFound();
        }

        if ((int) $session['is_active'] !== ($active ? 1 : 0)) {
            $this->sessions->update($id, ['is_active' => $active ? 1 : 0]);
        }

        return redirect()->back()->with('message', lang($active ? 'TesJadwal.sessionActivated' : 'TesJadwal.sessionDeactivated', [$this->label($session)]));
    }

    private function notFound(): RedirectResponse
    {
        return redirect()->route('tes.sesi')->with('error', lang('TesJadwal.sessionNotFound'));
    }

    /**
     * "Sesi 1 · Sabtu, 12 Juni 2027 · 07.30–09.30 WIB · Ruang 1".
     *
     * @param array<string, mixed> $session
     */
    private function label(array $session): string
    {
        $room = model(TestRoomModel::class)->withDeleted()->find((int) $session['room_id']);
        $line = TestSchedule::sessionLabel($session + ['room_name' => $room['name'] ?? '']);

        return ($session['label'] ?? '') !== '' ? $session['label'] . ' · ' . $line : $line;
    }

    /**
     * Waves of an academic year: id => name.
     *
     * @return array<int, string>
     */
    private function waveNames(int $year): array
    {
        $names = [];

        foreach (model(RegistrationWaveModel::class, false)->forYear($year) as $wave) {
            $names[(int) $wave['id']] = (string) $wave['name'];
        }

        return $names;
    }

    /**
     * @param array<int, string> $names id => label
     *
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $names): array
    {
        $options = [];

        foreach ($names as $id => $name) {
            $options[] = ['value' => (string) $id, 'label' => $name];
        }

        return $options;
    }

    /**
     * @param array<string, mixed>|null $session
     */
    private function save(?array $session): RedirectResponse
    {
        $post   = $this->request->getPost();
        $roomId = (int) ($post['room_id'] ?? 0);
        $room   = model(TestRoomModel::class)->find($roomId);
        $quota  = trim((string) ($post['quota'] ?? ''));
        $data   = [
            'academic_year_id' => (int) ($session['academic_year_id'] ?? model(AcademicYearModel::class, false)->currentId()),
            'wave_id'          => ($post['wave_id'] ?? '') === '' ? null : (int) $post['wave_id'],
            'test_date'        => trim((string) ($post['test_date'] ?? '')),
            'starts_at'        => trim((string) ($post['starts_at'] ?? '')),
            'ends_at'          => trim((string) ($post['ends_at'] ?? '')),
            'room_id'          => $roomId,
            'quota'            => $quota === '' && $room !== null ? min((int) $room['capacity'], TestSessionModel::QUOTA_MAX) : $quota,
            'label'            => mb_substr(trim((string) ($post['label'] ?? '')), 0, 60) ?: null,
            'is_active'        => ($post['is_active'] ?? '') === '1' ? 1 : 0,
            'notes'            => mb_substr(trim((string) ($post['notes'] ?? '')), 0, 255) ?: null,
        ];

        $errors = $this->sessions->validateSession($data, $session);

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $data['quota']     = (int) $data['quota'];
        $data['starts_at'] = TestSessionModel::time($data['starts_at']);
        $data['ends_at']   = TestSessionModel::time($data['ends_at']);

        if ($session !== null) {
            $changed = [];

            foreach (self::SCHEDULE_FIELDS as $field => $key) {
                if ((string) $session[$field] !== (string) $data[$field]) {
                    $changed[] = mb_strtolower(lang($key));
                }
            }

            $filled = $this->sessions->seatsTaken((int) $session['id']);

            // Moving a session with participants asks first: the dialog shows this and sends confirm=1.
            if ($changed !== [] && $filled > 0 && ($post['confirm'] ?? '') !== '1') {
                return redirect()->back()->withInput()->with('errors', [
                    'confirm' => lang('TesJadwal.sessionConfirmText', [$filled]) . ' ' . lang('TesJadwal.sessionChangeFields', [implode(', ', $changed)]),
                ]);
            }

            $this->sessions->update((int) $session['id'], $data);
        } else {
            $this->sessions->insert($data);
        }

        return redirect()->to(url_to('tes.sesi') . '?' . http_build_query(['filter' => ['tanggal' => $data['test_date']]]))
            ->with('message', lang('TesJadwal.sessionSaved', [$this->label($data)]));
    }
}
