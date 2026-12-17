<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Shield\Entities\User;
use Modules\Berkas\Services\AdminDocuments;
use Modules\Pendaftaran\Libraries\FormFields;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\ConsentRecordModel;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pendaftaran\Models\RegistrationHistoryModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Models\StudentModel;
use Modules\Pendaftaran\Services\AdminChanges;
use Modules\Pendaftaran\Services\DuplicateChecker;
use Modules\Pendaftaran\Services\RegistrationExport;
use Modules\Pendaftaran\Services\RegistrationService;
use Modules\Pendaftaran\Services\RegistrationStatus;
use Modules\Pendaftaran\Services\WhatsAppLinks;
use Modules\Pesan\Services\RegistrationMessages;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestAssignmentModel;

/**
 * Staff pages for registrations (overhaul stage 8): the list of one academic year with filters and search
 * (React page `Pendaftaran/Admin/Index`), its Excel download, and the detail page with tabs
 * (`Pendaftaran/Admin/Detail`): data, documents, test, history and the areas later stages fill in.
 * Also the possible-duplicate review (D-032) and a new private link (D-034, D-122).
 *
 * Changes to the data (backup form, class/wave/status, delete) live in PendaftarForm.
 */
class Pendaftar extends BaseController
{
    /**
     * Session key holding a private link made a moment ago: ['id' => registration id, 'token' => plain token].
     * Set here and by the backup form after a new registration; read and removed by the detail page.
     */
    public const NEW_LINK_KEY = PendaftarForm::NEW_LINK_KEY;

    /**
     * Status area column → group in app/Language/id/Status.php.
     */
    public const STATUS_GROUPS = [
        'status'                => 'applicant',
        'document_status'       => 'documents',
        'test_status'           => 'test',
        'result_status'         => 'result',
        'reregistration_status' => 'reregistration',
        'payment_status'        => 'payment',
        'equipment_status'      => 'equipment',
        'administration_status' => 'administration',
        'interview_status'      => 'interview',
    ];

    /**
     * Tabs filled by later stages: tab key → status column shown meanwhile.
     */
    private const LATER_TABS = [
        'result'         => 'result_status',
        'reregistration' => 'reregistration_status',
        'payment'        => 'payment_status',
        'equipment'      => 'equipment_status',
    ];

    private RegistrationModel $registrations;

    public function __construct()
    {
        $this->registrations = model(RegistrationModel::class);
    }

    public function index(): ResponseInterface
    {
        $years = model(AcademicYearModel::class)->newestFirst();
        $year  = $this->pickYear($years);
        $user  = auth()->user();
        $waves = $year === null ? [] : model(RegistrationWaveModel::class)->forYear((int) $year['id']);
        $table = $this->table($waves)->fromRequest($this->request);
        $tes   = service('modules')->isEnabled('Tes');
        $docs  = service('modules')->isEnabled('Berkas');

        return Inertia::render('Pendaftaran/Admin/Index', [
            'title'       => lang('Pendaftar.listTitle'),
            'description' => $year === null ? lang('Pendaftar.listIntroNoYear') : lang('Pendaftar.listIntro', [$year['code']]),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Pendaftar.listTitle')],
            ],
            'registrations' => function () use ($table, $year): array {
                $builder = $this->registrations->listing()->where('r.academic_year_id', (int) ($year['id'] ?? 0));

                return $table->paginate($builder, self::listRow(...));
            },
            'years' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'], 'code' => (string) $row['code'], 'isCurrent' => (int) $row['is_current'] === 1,
            ], $years),
            'year'    => $year === null ? null : ['id' => (int) $year['id'], 'code' => (string) $year['code']],
            'options' => [
                'classes' => array_map(static fn (array $c): array => ['value' => (string) $c['id'], 'label' => (string) $c['name']], self::classes()),
                'waves'   => array_map(static fn (array $w): array => ['value' => (string) $w['id'], 'label' => (string) $w['name']], $waves),
            ],
            'show'  => ['documents' => $docs, 'test' => $tes],
            'links' => [
                'index'  => url_to('pendaftar'),
                'create' => $user->can('pendaftar.create') ? url_to('pendaftar.tambah') : null,
                'export' => $user->can('pendaftar.export') ? url_to('pendaftar.unduh') : null,
            ],
        ], lang: ['Pendaftar', 'Status', 'App']);
    }

    /**
     * GET admin/pendaftar/unduh: XLSX of every registration matching the list's year, filters, search and sort.
     */
    public function export(): ResponseInterface
    {
        $years = model(AcademicYearModel::class)->newestFirst();
        $year  = $this->pickYear($years);
        $waves = $year === null ? [] : model(RegistrationWaveModel::class)->forYear((int) $year['id']);
        $table = $this->table($waves)->fromRequest($this->request);

        $builder = $this->registrations->listing()->where('r.academic_year_id', (int) ($year['id'] ?? 0));
        $table->applyWhere($builder);
        $table->applySort($builder);

        $export = new RegistrationExport(service('modules')->isEnabled('Berkas'), service('modules')->isEnabled('Tes'));
        $rows   = $export->rows($builder);
        $bytes  = RegistrationExport::xlsx($export->spreadsheet($rows));

        service('audit')->log('registrations_exported', 'registrations', null, null, [
            'filters' => [
                'tahun'  => $year['code'] ?? null,
                'q'      => $table->search(),
                'filter' => $table->filters(),
                'sort'   => $table->sort(),
            ],
            'rows' => count($rows),
        ], lang('Pendaftar.export.audit'));

        $name = lang('Pendaftar.export.file') . '-' . str_replace('/', '-', (string) ($year['code'] ?? '')) . '-' . date('Ymd-Hi') . '.xlsx';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($bytes);
    }

    public function show(int $id): ResponseInterface
    {
        $row  = $this->find($id);
        $user = auth()->user();
        $edit = $user->can('pendaftar.edit');
        $docs = service('modules')->isEnabled('Berkas');
        $tes  = service('modules')->isEnabled('Tes');

        $documents = $docs ? AdminDocuments::forRegistration($row, $user) : [];
        $link      = $this->takeNewLink($id);
        $whatsApp  = new WhatsAppLinks((string) setting('School.name'), url_to('cek-status'));
        $wa        = $whatsApp->forRegistration($row, self::documentsToFix($documents));
        $waNumber  = WhatsAppLinks::normalise((string) $row['contact_phone']);
        $cancelled = $row['status'] === 'cancelled';
        $duplicate = (int) $row['possible_duplicate'] === 1;
        $number    = (string) $row['registration_number'];
        // The Pesan tab (WhatsApp log): null while the module is off or the user lacks pesan.kirim.
        $messages = class_exists(RegistrationMessages::class) ? RegistrationMessages::forRegistration($row) : null;

        $response = Inertia::render('Pendaftaran/Admin/Detail', [
            'title'       => (string) $row['full_name'],
            'description' => lang('Pendaftar.detailIntro', [$number]),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Pendaftar.listTitle'), 'url' => url_to('pendaftar')],
                ['label' => $number],
            ],
            'registration' => [
                'id'                => (int) $row['id'],
                'number'            => $number,
                'name'              => (string) $row['full_name'],
                'className'         => (string) $row['class_name'],
                'waveName'          => (string) $row['wave_name'],
                'academicYear'      => (string) $row['academic_year'],
                'cancelled'         => $cancelled,
                'possibleDuplicate' => $duplicate,
            ],
            'areas'       => self::areas($row, $docs, $tes),
            'sections'    => $this->sections($row, $edit),
            'statements'  => self::statements($id),
            'documents'   => $docs ? $documents : null,
            'test'        => $tes ? self::test($row) : null,
            'history'     => $this->history($id),
            'later'       => self::later($row),
            'changes'     => AdminChanges::props($row, $user),
            'duplicates'  => $duplicate ? self::duplicates($row) : [],
            'privateLink' => $link === null ? null : [
                'url'      => $link,
                'whatsapp' => $waNumber === null ? null : WhatsAppLinks::url($waNumber, $whatsApp->linkMessage($row, $link)),
            ],
            'whatsapp' => $wa,
            'messages' => $messages,
            'links'    => [
                'back'            => url_to('pendaftar'),
                'privateLink'     => $edit ? url_to('pendaftar.tautan', $id) : null,
                'reviewDuplicate' => $edit && $duplicate ? url_to('pendaftar.data-ganda', $id) : null,
                'card'            => service('modules')->isEnabled('Kartu') && $user->can('kartu.cetak') && ! $cancelled ? url_to('kartu.cetak', $id) : null,
            ],
        ], lang: ['Pendaftar', 'PendaftarForm', 'Berkas', 'Status', 'App', ...($messages === null ? [] : ['Pesan'])]);

        // Personal data (and maybe a private link): never cached by the browser or a proxy.
        return $response->setHeader('Cache-Control', 'private, no-store');
    }

    /**
     * POST (:num)/tautan: a new private link; the old one stops working. Shown once on the detail page.
     */
    public function privateLink(int $id): RedirectResponse
    {
        $this->find($id);
        $token = (new RegistrationService())->renewPrivateLink($id);
        session()->set(self::NEW_LINK_KEY, ['id' => $id, 'token' => $token]);

        return redirect()->route('pendaftar.detail', [$id])->with('message', lang('Pendaftar.privateLink.renewed'));
    }

    /**
     * POST (:num)/data-ganda: the committee checked a possible duplicate (D-032); a note is required.
     */
    public function reviewDuplicate(int $id): RedirectResponse
    {
        $row  = $this->find($id);
        $note = trim((string) $this->request->getPost('note'));

        if ((int) $row['possible_duplicate'] !== 1) {
            return redirect()->route('pendaftar.detail', [$id])->with('message', lang('Pendaftar.duplicates.notFlagged'));
        }

        if ($note === '') {
            return redirect()->route('pendaftar.detail', [$id])->with('errors', ['note' => lang('Pendaftar.duplicates.noteRequired')]);
        }

        (new RegistrationService())->reviewDuplicate($id, $note);

        return redirect()->route('pendaftar.detail', [$id])->with('message', lang('Pendaftar.duplicates.reviewed'));
    }

    /**
     * The list's table parameters: sort, search and the whitelisted filters (also used by the export).
     *
     * @param list<array<string, mixed>> $waves waves of the chosen year
     */
    private function table(array $waves): TableParams
    {
        $table = TableParams::make()
            ->sortable([
                'nomor'  => 'r.registration_number',
                'nama'   => 's.full_name',
                'daftar' => 'r.registered_at',
            ], default: '-daftar')
            ->searchable(['r.registration_number', 's.full_name', 's.nik', 's.nisn', 'r.contact_phone', 'r.alt_phone', 's.phone', 'r.origin_school_name'])
            ->filter('kelas', 'r.class_type_id', array_map(static fn (array $c): int => (int) $c['id'], self::classes()))
            ->filter('gelombang', 'r.wave_id', array_map(static fn (array $w): int => (int) $w['id'], $waves))
            ->filter('cara', 'r.method', RegistrationService::METHODS)
            ->filter('status', 'r.status', RegistrationStatus::AREAS['status'])
            ->filter('berkas', 'r.document_status', RegistrationStatus::AREAS['document_status'])
            ->filter('ganda', 'r.possible_duplicate', ['1' => 1])
            ->tiebreaker('r.id');

        if (service('modules')->isEnabled('Tes')) {
            $table->filter('tes', 'r.test_status', RegistrationStatus::AREAS['test_status']);
        }

        return $table;
    }

    /**
     * Every class (inactive ones too: older registrations may use them), in their order.
     *
     * @return list<array<string, mixed>>
     */
    private static function classes(): array
    {
        return model(ClassTypeModel::class, false)->orderBy('sort_order', 'ASC')->orderBy('code', 'ASC')->findAll();
    }

    /**
     * The year of `?tahun=<id>`, else the current one, else the newest.
     *
     * @param list<array<string, mixed>> $years newest first
     *
     * @return array<string, mixed>|null
     */
    private function pickYear(array $years): ?array
    {
        $byId   = array_column($years, null, 'id');
        $wanted = (int) $this->request->getGet('tahun');

        return $byId[$wanted] ?? model(AcademicYearModel::class)->current() ?? ($years[0] ?? null);
    }

    /**
     * One row of the list.
     *
     * @param array<string, mixed> $row listing() row
     *
     * @return array<string, mixed>
     */
    private static function listRow(array $row): array
    {
        $nisn = trim((string) $row['nisn']);

        return [
            'id'         => (int) $row['id'],
            'number'     => (string) $row['registration_number'],
            'name'       => (string) $row['full_name'],
            'secondLine' => $nisn !== ''
                ? lang('Pendaftar.nisnLine', [StudentModel::maskNisn($nisn)])
                : (empty($row['birth_date']) ? '' : lang('Pendaftar.birthLine', [tanggal_indo((string) $row['birth_date'])])),
            'className'         => (string) $row['class_name'],
            'waveName'          => (string) $row['wave_name'],
            'method'            => (string) $row['method'],
            'status'            => (string) $row['status'],
            'documentStatus'    => (string) $row['document_status'],
            'testStatus'        => (string) $row['test_status'],
            'possibleDuplicate' => (int) $row['possible_duplicate'] === 1,
            'registeredAt'      => tanggal_indo((string) $row['registered_at'], true),
            'url'               => url_to('pendaftar.detail', $row['id']),
        ];
    }

    /**
     * A registration that is not deleted, joined with its student, or a 404.
     *
     * @return array<string, mixed>
     */
    private function find(int $id): array
    {
        return $this->registrations->withStudent($id)
            ?? throw PageNotFoundException::forPageNotFound(lang('Pendaftar.notFound'));
    }

    /**
     * The private link made a moment ago for this registration (read once, then removed), or null.
     */
    private function takeNewLink(int $id): ?string
    {
        $stored = session()->get(self::NEW_LINK_KEY);

        if (! is_array($stored) || (int) ($stored['id'] ?? 0) !== $id || ! is_string($stored['token'] ?? null)) {
            return null;
        }

        session()->remove(self::NEW_LINK_KEY);

        return url_to('tautan', $stored['token']);
    }

    /**
     * Header badges: registration, documents (Berkas on) and test (Tes on).
     *
     * @param array<string, mixed> $row
     *
     * @return list<array{key: string, group: string, status: string, label: string}>
     */
    private static function areas(array $row, bool $docs, bool $tes): array
    {
        $areas = ['registration' => 'status'];

        if ($docs) {
            $areas['documents'] = 'document_status';
        }

        if ($tes) {
            $areas['test'] = 'test_status';
        }

        $out = [];

        foreach ($areas as $key => $column) {
            $out[] = [
                'key'    => $key,
                'group'  => self::STATUS_GROUPS[$column],
                'status' => (string) $row[$column],
                'label'  => lang('Pendaftar.areas.' . $key),
            ];
        }

        return $out;
    }

    /**
     * Tabs filled by later stages, with the area status meanwhile.
     *
     * @param array<string, mixed> $row
     *
     * @return list<array{key: string, group: string, status: string, url?: string|null}>
     */
    private static function later(array $row): array
    {
        $out = [];

        // Stage 15 (D-160): the re-registration tab links to the workspace for staff who process it.
        $workspace = service('modules')->isEnabled('DaftarUlang') && auth()->user()?->can('daftar-ulang.proses')
            ? site_url('admin/daftar-ulang/' . (int) $row['id'])
            : null;

        foreach (self::LATER_TABS as $key => $column) {
            $out[] = ['key' => $key, 'group' => self::STATUS_GROUPS[$column], 'status' => (string) $row[$column]]
                + ($key === 'reregistration' ? ['url' => $workspace] : []);
        }

        return $out;
    }

    /**
     * The Data tab: sections of label/value rows, values already formatted. NIK, NISN and KK numbers are
     * shown in full only to users who may change the data.
     *
     * @param array<string, mixed> $row
     *
     * @return list<array{key: string, title: string, rows: list<array{label: string, value: string, mono?: bool}>, note?: string}>
     */
    private function sections(array $row, bool $full): array
    {
        $nik  = static fn (?string $v): string => $full ? (string) $v : StudentModel::maskNik($v);
        $nisn = static fn (?string $v): string => $full ? (string) $v : StudentModel::maskNisn($v);
        $rtRw = trim((string) $row['rt']) === '' && trim((string) $row['rw']) === '' ? '' : trim((string) $row['rt']) . '/' . trim((string) $row['rw']);

        $student = [
            self::field('full_name', $row['full_name']),
            self::field('gender', self::code('Status.gender.', $row['gender'])),
            ['label' => lang('Pendaftar.fields.birth'), 'value' => trim((string) $row['birth_place'] . ', ' . (empty($row['birth_date']) ? '' : tanggal_indo((string) $row['birth_date'])), ', ')],
            self::field('nik', (string) $row['nik'] === '' ? '' : $nik($row['nik']), true),
            self::field('nisn', (string) $row['nisn'] === '' ? '' : $nisn($row['nisn']), true),
            self::field('kk_number', (string) $row['kk_number'] === '' ? '' : $nik($row['kk_number']), true),
            self::field('religion', $row['religion']),
            self::field('child_order', $row['child_order']),
            self::field('siblings_count', $row['siblings_count']),
            self::field('phone', $row['phone'], true),
            self::field('achievements', $row['achievements']),
        ];

        $address = [
            self::field('address', $row['address']),
            ['label' => lang('Pendaftar.fields.rtRw'), 'value' => $rtRw],
            self::field('village', $row['village']),
            self::field('district', $row['district']),
            self::field('regency', $row['regency']),
            self::field('province', $row['province']),
            self::field('postal_code', $row['postal_code']),
        ];

        $guardians = model(GuardianModel::class, false)->forStudent((int) $row['student_id']);
        $kin       = [];

        foreach (GuardianModel::RELATIONS as $relation) {
            $g    = $guardians[$relation] ?? null;
            $rows = $g === null ? [] : array_values(array_filter([
                ['label' => lang('Pendaftaran.fields.' . $relation . '_name'), 'value' => (string) $g['name']],
                $relation === 'guardian' ? ['label' => lang('Pendaftar.fields.relation'), 'value' => (string) $g['guardian_relation']] : null,
                ['label' => lang('Pendaftar.fields.isAlive'), 'value' => $g['is_alive'] === null ? '' : lang('Pendaftar.aliveOptions.' . (int) $g['is_alive'])],
                ['label' => lang('Pendaftar.fields.nik'), 'value' => (string) $g['nik'] === '' ? '' : $nik($g['nik']), 'mono' => true],
                ['label' => lang('Pendaftar.fields.phone'), 'value' => (string) $g['phone'], 'mono' => true],
                ['label' => lang('Pendaftar.fields.email'), 'value' => (string) $g['email']],
                ['label' => lang('Pendaftar.fields.address'), 'value' => (string) $g['address']],
            ]));
            $note = match (true) {
                $relation === 'guardian' && (int) $row['has_guardian'] !== 1 && $g === null => lang('Pendaftar.noGuardian'),
                $g === null                                                                 => lang('Pendaftar.noGuardianData'),
                default                                                                     => null,
            };
            $kin[] = ['key' => $relation, 'title' => lang('Pendaftar.sections.' . $relation), 'rows' => self::filled($rows)] + ($note === null ? [] : ['note' => $note]);
        }

        $contact = [
            self::field('contact_phone', $row['contact_phone'], true),
            self::field('contact_phone_owner', self::code('Pendaftar.owners.', $row['contact_phone_owner'])),
            self::field('alt_phone', $row['alt_phone'], true),
            self::field('contact_email', $row['contact_email']),
        ];

        $school = [
            self::field('origin_school_name', $row['origin_school_name']),
            ['label' => lang('Pendaftar.fields.origin_school_npsn'), 'value' => (string) $row['origin_school_npsn'], 'mono' => true],
            ['label' => lang('Pendaftar.fields.origin_school_type'), 'value' => self::code('Pendaftar.schoolTypes.', $row['origin_school_type'])],
            self::field('graduation_year', $row['graduation_year']),
        ];

        $creator = $row['created_by'] === null ? null : model(UserModel::class, false)->find((int) $row['created_by']);
        $initial = (int) $row['initial_class_code'] === (int) $row['class_code'] ? '' : (string) $row['initial_class_code'];

        $registration = [
            ['label' => lang('Pendaftar.fields.number'), 'value' => (string) $row['registration_number'], 'mono' => true],
            ['label' => lang('Pendaftar.fields.academicYear'), 'value' => (string) $row['academic_year']],
            ['label' => lang('Pendaftar.fields.class'), 'value' => (string) $row['class_name']],
            ['label' => lang('Pendaftar.fields.initialClass'), 'value' => $initial === '' ? '' : self::className($initial)],
            ['label' => lang('Pendaftar.fields.wave'), 'value' => (string) $row['wave_name']],
            ['label' => lang('Pendaftar.fields.method'), 'value' => self::code('Status.method.', $row['method'])],
            ['label' => lang('Pendaftar.fields.channel'), 'value' => self::code('Status.channel.', $row['channel'])],
            ['label' => lang('Pendaftar.fields.createdBy'), 'value' => $creator instanceof User ? (string) ($creator->full_name ?: $creator->username) : ''],
            ['label' => lang('Pendaftar.fields.registeredAt'), 'value' => tanggal_indo((string) $row['registered_at'], true)],
            ['label' => lang('Pendaftar.fields.notes'), 'value' => (string) $row['notes']],
        ];

        return [
            ['key' => 'student', 'title' => lang('Pendaftar.sections.student'), 'rows' => self::filled($student, [FormFields::label('nik'), FormFields::label('nisn')])],
            ['key' => 'address', 'title' => lang('Pendaftar.sections.address'), 'rows' => self::filled($address)],
            ...$kin,
            ['key' => 'contact', 'title' => lang('Pendaftar.sections.contact'), 'rows' => self::filled($contact, [FormFields::label('contact_phone')])],
            ['key' => 'school', 'title' => lang('Pendaftar.sections.school'), 'rows' => self::filled($school)],
            ['key' => 'registration', 'title' => lang('Pendaftar.sections.registration'), 'rows' => self::filled($registration)],
        ];
    }

    /**
     * @return array{label: string, value: string, mono?: bool}
     */
    private static function field(string $field, mixed $value, bool $mono = false): array
    {
        return ['label' => FormFields::label($field), 'value' => trim((string) $value)] + ($mono ? ['mono' => true] : []);
    }

    /**
     * Leaves out empty rows, except the labels in $always (shown as "–" so staff see what is missing).
     *
     * @param list<array{label: string, value: string, mono?: bool}> $rows
     * @param list<string>                                           $always
     *
     * @return list<array{label: string, value: string, mono?: bool}>
     */
    private static function filled(array $rows, array $always = []): array
    {
        return array_values(array_filter($rows, static fn (array $r): bool => trim($r['value']) !== '' || in_array($r['label'], $always, true)));
    }

    private static function code(string $prefix, mixed $code): string
    {
        $code = trim((string) $code);

        if ($code === '') {
            return '';
        }

        $text = lang($prefix . $code);

        return $text === $prefix . $code ? $code : $text;
    }

    private static function className(string $code): string
    {
        $class = model(ClassTypeModel::class, false)->withDeleted()->where('code', (int) $code)->first();

        return $class === null ? $code : (string) $class['name'];
    }

    /**
     * Statements answered at registration, with the text and version as shown then (D-116).
     *
     * @return list<array{id: int, text: string, version: int, agreed: bool, answeredAt: string}>
     */
    private static function statements(int $id): array
    {
        return array_map(static fn (array $c): array => [
            'id'         => (int) $c['id'],
            'text'       => (string) $c['text'],
            'version'    => (int) $c['version'],
            'agreed'     => (int) $c['answer'] === 1,
            'answeredAt' => empty($c['answered_at']) ? '' : tanggal_indo((string) $c['answered_at'], true),
        ], model(ConsentRecordModel::class, false)->forRegistration($id));
    }

    /**
     * Documents the committee rejected or asked to fix, for the WhatsApp message.
     *
     * @param list<array<string, mixed>> $documents AdminDocuments::forRegistration()
     *
     * @return list<array{name: string, note: string|null}>
     */
    private static function documentsToFix(array $documents): array
    {
        $out = [];

        foreach ($documents as $doc) {
            if (in_array($doc['status'] ?? '', ['ditolak', 'perlu_diperbaiki'], true)) {
                $out[] = ['name' => (string) ($doc['type']['name'] ?? ''), 'note' => isset($doc['note']) ? (string) $doc['note'] : null];
            }
        }

        return $out;
    }

    /**
     * The Tes tab: the assigned session (staff see it even while applicants do not), or whether the wave's
     * schedule is announced later, and the link to the applicant's schedule page for staff with tes.kehadiran
     * (not for a cancelled registration).
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function test(array $row): array
    {
        $a      = model(TestAssignmentModel::class, false)->forRegistration((int) $row['id']);
        $wave   = model(RegistrationWaveModel::class, false)->withDeleted()->find((int) $row['wave_id']);
        $manage = $row['status'] !== 'cancelled' && (bool) auth()->user()?->can('tes.kehadiran');

        return [
            'status'   => (string) $row['test_status'],
            'schedule' => $a === null ? null : [
                'day'        => TestSchedule::dayLabel((string) $a['test_date']),
                'time'       => TestSchedule::timeLabel((string) $a['starts_at'], (string) $a['ends_at']),
                'room'       => (string) $a['room_name'],
                'location'   => trim((string) ($a['room_location'] ?? '')) === '' ? null : (string) $a['room_location'],
                'session'    => trim((string) ($a['session_label'] ?? '')) === '' ? null : (string) $a['session_label'],
                'seat'       => $a['seat_number'] === null ? null : (int) $a['seat_number'],
                'attendance' => (string) $a['status'],
                'attendedAt' => empty($a['attended_at']) ? null : tanggal_indo((string) $a['attended_at'], true),
            ],
            'pending'     => $a === null && (int) ($wave['test_schedule_pending'] ?? 0) === 1,
            'manageUrl'   => $manage ? url_to('tes.jadwal-pendaftar', (int) $row['id']) : null,
            'manageLabel' => $manage ? lang($a === null ? 'TesPenjadwalan.giveSeat' : 'TesPenjadwalan.changeSeat') : null,
        ];
    }

    /**
     * The Riwayat tab: area names, from → to with class/wave names and status labels, reason, staff, time.
     *
     * @return list<array<string, mixed>>
     */
    private function history(int $id): array
    {
        $rows = model(RegistrationHistoryModel::class, false)->forRegistration($id);

        if ($rows === []) {
            return [];
        }

        $userIds = array_values(array_unique(array_filter(array_map(static fn (array $r): int => (int) $r['changed_by'], $rows))));
        $names   = [];

        if ($userIds !== []) {
            foreach (model(UserModel::class, false)->withDeleted()->whereIn('id', $userIds)->findAll() as $u) {
                $names[(int) $u->id] = (string) ($u->full_name ?: $u->username);
            }
        }

        $classes = array_column(model(ClassTypeModel::class, false)->withDeleted()->findAll(), 'name', 'id');
        $waves   = array_column(model(RegistrationWaveModel::class, false)->withDeleted()->findAll(), 'name', 'id');

        $value = static function (string $area, ?string $v) use ($classes, $waves): ?string {
            if ($v === null || $v === '') {
                return null;
            }

            return match (true) {
                $area === 'class'                 => (string) ($classes[(int) $v] ?? $v),
                $area === 'wave'                  => (string) ($waves[(int) $v] ?? $v),
                isset(self::STATUS_GROUPS[$area]) => self::code('Status.' . self::STATUS_GROUPS[$area] . '.', $v),
                default                           => $v,
            };
        };

        return array_map(static fn (array $r): array => [
            'id'     => (int) $r['id'],
            'area'   => (string) $r['area'],
            'label'  => self::code('Pendaftar.history.areas.', $r['area']),
            'from'   => $value((string) $r['area'], $r['from_value'] === null ? null : (string) $r['from_value']),
            'to'     => $value((string) $r['area'], $r['to_value'] === null ? null : (string) $r['to_value']),
            'reason' => $r['reason'] === null ? null : (string) $r['reason'],
            'by'     => $r['changed_by'] === null ? null : ($names[(int) $r['changed_by']] ?? null),
            'at'     => tanggal_indo((string) $r['created_at'], true),
        ], $rows);
    }

    /**
     * Possible duplicates in the same academic year (D-032), staff only.
     *
     * @param array<string, mixed> $row
     *
     * @return list<array{id: int, number: string, name: string, reasons: list<string>, url: string}>
     */
    private static function duplicates(array $row): array
    {
        $matches = (new DuplicateChecker())->find($row, (int) $row['academic_year_id'], (int) $row['id']);

        return array_map(static fn (array $m): array => [
            'id'      => (int) $m['id'],
            'number'  => (string) $m['registration_number'],
            'name'    => (string) $m['full_name'],
            'reasons' => array_map(static fn (string $r): string => lang('Pendaftar.duplicates.reasons.' . $r), $m['reasons']),
            'url'     => url_to('pendaftar.detail', $m['id']),
        ], $matches);
    }
}
