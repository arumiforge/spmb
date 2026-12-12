<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Modules\Pendaftaran\Exceptions\NumberSequenceFull;
use Modules\Pendaftaran\Exceptions\RegistrationClosed;
use Modules\Pendaftaran\Exceptions\StatementsMissing;
use Modules\Pendaftaran\Libraries\FormFields;
use Modules\Pendaftaran\Libraries\RegistrationForm;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Services\RegistrationService;
use Modules\Pendaftaran\Services\RegistrationStatus;
use Modules\Pendaftaran\Services\WaveResolver;
use Modules\Referensi\Libraries\RegionInput;
use Throwable;

/**
 * Staff changes to one registration (overhaul stage 8): the backup form (D-119) at admin/pendaftar/tambah,
 * corrections at <id>/ubah (React page `Pendaftaran/Admin/Form`, both), and the posts behind the buttons of
 * the detail page (AdminChanges): class and wave moves with a reason (D-115, D-121), the registration status
 * and the delete with a reason. Every write goes through RegistrationService or the audited models; every
 * action redirects back to the detail page (the list after a delete) with a flash message.
 */
class PendaftarForm extends BaseController
{
    /**
     * Session key read once by the detail page: the private link of a registration just made here.
     */
    public const NEW_LINK_KEY = 'pendaftar_tautan_baru';

    public const NOTES_MAX  = 1000;
    public const REASON_MAX = 255;
    private const LANG      = ['PendaftarForm', 'Daftar', 'Status', 'App'];

    private RegistrationModel $registrations;

    public function __construct()
    {
        $this->registrations = model(RegistrationModel::class, false);
    }

    /**
     * GET admin/pendaftar/tambah: the backup form.
     */
    public function new(): RedirectResponse|ResponseInterface
    {
        $year = model(AcademicYearModel::class, false)->current();

        if ($year === null) {
            return redirect()->route('pendaftar')->with('error', lang('PendaftarForm.noYear'));
        }

        [$classes, $statements] = self::classesAndStatements();
        $waves                  = self::waves((int) $year['id']);

        if ($classes === []) {
            return redirect()->route('pendaftar')->with('error', lang('PendaftarForm.noClass'));
        }

        if ($waves === []) {
            return redirect()->route('pendaftar')->with('error', lang('PendaftarForm.noWave'));
        }

        $open   = (new WaveResolver())->resolve((int) $year['id']);
        $values = [
            'class_type_id' => count($classes) === 1 ? (string) $classes[0]['id'] : '',
            'wave_id'       => $open === null ? '' : (string) $open['id'],
            'method'        => 'dibantu',
            'notes'         => '',
        ] + self::emptyValues();

        return $this->render(null, $values, $classes, $statements, $waves, url_to('pendaftar.tambah'));
    }

    /**
     * POST admin/pendaftar/tambah: checks like the public form (with the staff-only fields), then registers
     * through the admin channel in the chosen wave. No uploads here: staff add them from the detail page.
     */
    public function create(): RedirectResponse
    {
        $year = model(AcademicYearModel::class, false)->current();

        if ($year === null) {
            return redirect()->route('pendaftar')->with('error', lang('PendaftarForm.noYear'));
        }

        $posted          = (array) $this->request->getPost();
        [$data, $errors] = (new RegistrationForm(null, true))->check($posted);

        $waveId = self::text($posted['wave_id'] ?? '');
        $wave   = ctype_digit($waveId) ? model(RegistrationWaveModel::class, false)->find((int) $waveId) : null;

        if ($wave === null || (int) $wave['academic_year_id'] !== (int) $year['id']) {
            $errors['wave_id'] = lang('PendaftarForm.errors.wave');
        }

        $notes = self::text($posted['notes'] ?? '', true);

        if (mb_strlen($notes) > self::NOTES_MAX) {
            $errors['notes'] = lang('PendaftarForm.errors.notesLong');
        }

        if (isset($errors['statements'])) {
            $errors['statements'] = lang('PendaftarForm.errors.statements');
        }

        if ($errors !== []) {
            return $this->backToForm(url_to('pendaftar.tambah'), $errors);
        }

        $data['notes'] = $notes === '' ? null : $notes;

        try {
            $result = (new RegistrationService())->register(RegistrationForm::toRegistration($data), [
                'channel'    => 'admin',
                'staff_id'   => (int) auth()->id(),
                'wave_id'    => (int) $wave['id'],
                'ip'         => (string) $this->request->getIPAddress(),
                'user_agent' => (string) $this->request->getUserAgent(),
            ]);
        } catch (NumberSequenceFull $e) {
            return redirect()->to(url_to('pendaftar.tambah'))->withInput()->with('error', lang('Pendaftaran.numberFull', [$e->max]));
        } catch (StatementsMissing) {
            return $this->backToForm(url_to('pendaftar.tambah'), ['statements' => lang('PendaftarForm.errors.statements')]);
        } catch (RegistrationClosed) {
            return $this->backToForm(url_to('pendaftar.tambah'), ['wave_id' => lang('PendaftarForm.errors.wave')]);
        } catch (InvalidArgumentException) {
            return $this->backToForm(url_to('pendaftar.tambah'), ['class_type_id' => lang('PendaftarForm.errors.class')]);
        } catch (Throwable $e) {
            // Class and message only: no form values (NIK, NISN) in the log.
            log_message('error', 'Backup registration failed: {class}: {message}', ['class' => $e::class, 'message' => $e->getMessage()]);

            return redirect()->to(url_to('pendaftar.tambah'))->withInput()->with('error', lang('PendaftarForm.messages.failed'));
        }

        $row = $result['registration'];
        session()->set(self::NEW_LINK_KEY, ['id' => (int) $row['id'], 'token' => $result['token']]);

        $redirect = redirect()->route('pendaftar.detail', [(int) $row['id']])
            ->with('message', lang('PendaftarForm.messages.created', [(string) $row['full_name'], (string) $row['registration_number']]));

        return $result['duplicates'] === [] ? $redirect : $redirect->with('warning', lang('PendaftarForm.messages.duplicate'));
    }

    /**
     * GET admin/pendaftar/<id>/ubah: the same form, filled in; class and wave are changed elsewhere.
     */
    public function edit(int $id): RedirectResponse|ResponseInterface
    {
        $row = $this->registrations->withStudent($id);

        if ($row === null) {
            return $this->notFound();
        }

        $guardians = model(GuardianModel::class, false)->forStudent((int) $row['student_id']);
        $values    = self::emptyValues();

        foreach (array_keys($values) as $key) {
            $values[$key] = self::stored($key, $row, $guardians);
        }

        $values['method'] = (string) $row['method'];
        $values['notes']  = (string) ($row['notes'] ?? '');

        return $this->render($row, $values, [], [], [], url_to('pendaftar.ubah', $id));
    }

    /**
     * POST admin/pendaftar/<id>/ubah: saves the changed fields (audited by the models); the number stays.
     */
    public function update(int $id): RedirectResponse
    {
        $row = $this->registrations->withStudent($id);

        if ($row === null) {
            return $this->notFound();
        }

        $posted          = (array) $this->request->getPost();
        [$data, $errors] = (new RegistrationForm(null, true))->check($posted, false);
        $notes           = self::text($posted['notes'] ?? '', true);

        if (mb_strlen($notes) > self::NOTES_MAX) {
            $errors['notes'] = lang('PendaftarForm.errors.notesLong');
        }

        if ($errors !== []) {
            return $this->backToForm(url_to('pendaftar.ubah', $id), $errors);
        }

        $changes          = RegistrationForm::toRegistration($data);
        $changes['notes'] = $notes === '' ? null : $notes;
        unset($changes['statements'], $changes['class_type_id']);

        // A parent whose fields were all emptied keeps no old values.
        $existing = model(GuardianModel::class, false)->forStudent((int) $row['student_id']);

        foreach (['father', 'mother'] as $relation) {
            if (isset($existing[$relation]) && ! isset($changes['guardians'][$relation])) {
                foreach (['name', 'nik', 'phone'] as $column) {
                    if (array_key_exists($relation . '_' . $column, $data)) {
                        $changes['guardians'][$relation][$column] = null;
                    }
                }
            }
        }

        try {
            $after = (new RegistrationService())->update($id, $changes);
        } catch (Throwable $e) {
            log_message('error', 'Registration correction failed: {class}: {message}', ['class' => $e::class, 'message' => $e->getMessage()]);

            return redirect()->to(url_to('pendaftar.ubah', $id))->withInput()->with('error', lang('PendaftarForm.messages.failed'));
        }

        $redirect = redirect()->route('pendaftar.detail', [$id])
            ->with('message', lang('PendaftarForm.messages.updated', [(string) $after['full_name']]));

        return (int) $after['possible_duplicate'] === 1 && (int) $row['possible_duplicate'] === 0
            ? $redirect->with('warning', lang('PendaftarForm.messages.nowDouble'))
            : $redirect;
    }

    /**
     * POST admin/pendaftar/<id>/kelas: class_type_id + reason (D-115).
     */
    public function changeClass(int $id): RedirectResponse
    {
        $row = $this->registrations->withStudent($id);

        if ($row === null) {
            return $this->notFound();
        }

        $classId = self::text($this->request->getPost('class_type_id'));
        $class   = ctype_digit($classId) ? model(ClassTypeModel::class, false)->find((int) $classId) : null;
        $errors  = self::reasonError('reason', $this->request->getPost('reason'));

        if ($class === null || (int) $class['is_active'] !== 1) {
            $errors['class_type_id'] = lang('PendaftarForm.errors.class');
        } elseif ((int) $class['id'] === (int) $row['class_type_id']) {
            $errors['class_type_id'] = lang('PendaftarForm.errors.sameClass');
        }

        if ($errors !== []) {
            return $this->toDetail($id)->with('errors', $errors);
        }

        (new RegistrationService())->changeClass($id, (int) $class['id'], self::text($this->request->getPost('reason')), (int) auth()->id());

        return $this->toDetail($id)->with('message', lang('PendaftarForm.messages.classMoved', [(string) $row['full_name'], (string) $class['name']]));
    }

    /**
     * POST admin/pendaftar/<id>/gelombang: wave_id (any wave of the registration's year) + reason (D-121).
     */
    public function changeWave(int $id): RedirectResponse
    {
        $row = $this->registrations->withStudent($id);

        if ($row === null) {
            return $this->notFound();
        }

        $waveId = self::text($this->request->getPost('wave_id'));
        $wave   = ctype_digit($waveId) ? model(RegistrationWaveModel::class, false)->find((int) $waveId) : null;
        $errors = self::reasonError('reason', $this->request->getPost('reason'));

        if ($wave === null || (int) $wave['academic_year_id'] !== (int) $row['academic_year_id']) {
            $errors['wave_id'] = lang('PendaftarForm.errors.wave');
        } elseif ((int) $wave['id'] === (int) $row['wave_id']) {
            $errors['wave_id'] = lang('PendaftarForm.errors.sameWave');
        }

        if ($errors !== []) {
            return $this->toDetail($id)->with('errors', $errors);
        }

        (new RegistrationService())->changeWave($id, (int) $wave['id'], self::text($this->request->getPost('reason')), (int) auth()->id());

        return $this->toDetail($id)->with('message', lang('PendaftarForm.messages.waveMoved', [(string) $row['full_name'], (string) $wave['name']]));
    }

    /**
     * POST admin/pendaftar/<id>/status: status (registered, verified, cancelled) + note (required to cancel).
     */
    public function changeStatus(int $id): RedirectResponse
    {
        $row = $this->registrations->withStudent($id);

        if ($row === null) {
            return $this->notFound();
        }

        $status = self::text($this->request->getPost('status'));
        $note   = self::text($this->request->getPost('note'));
        $errors = [];

        if (! RegistrationStatus::isValid('status', $status)) {
            $errors['status'] = lang('PendaftarForm.errors.status');
        }

        if ($status === 'cancelled' && $note === '') {
            $errors['note'] = lang('PendaftarForm.errors.cancelNote');
        } elseif (mb_strlen($note) > self::REASON_MAX) {
            $errors['note'] = lang('PendaftarForm.errors.reasonLong');
        }

        if ($errors !== []) {
            return $this->toDetail($id)->with('errors', $errors);
        }

        $changed = (new RegistrationService())->changeStatus($id, $status, $note === '' ? null : $note, (int) auth()->id());

        return $this->toDetail($id)->with('message', $changed
            ? lang('PendaftarForm.messages.status', [(string) $row['full_name'], lang('Status.applicant.' . $status)])
            : lang('PendaftarForm.messages.unchanged'));
    }

    /**
     * POST admin/pendaftar/<id>/hapus: soft delete with a reason, audited as registration_deleted.
     */
    public function delete(int $id): RedirectResponse
    {
        $row = $this->registrations->withStudent($id);

        if ($row === null) {
            return $this->notFound();
        }

        $errors = self::reasonError('reason', $this->request->getPost('reason'));

        if ($errors !== []) {
            return $this->toDetail($id)->with('errors', $errors);
        }

        $reason = self::text($this->request->getPost('reason'));
        $this->registrations->delete($id);
        service('audit')->log(
            'registration_deleted',
            'registrations',
            $id,
            ['registration_number' => (string) $row['registration_number'], 'status' => (string) $row['status']],
            ['reason' => $reason],
            mb_substr('Pendaftar ' . $row['registration_number'] . ' dihapus: ' . $reason, 0, 255),
        );

        return redirect()->route('pendaftar')->with('message', lang('PendaftarForm.messages.deleted', [(string) $row['full_name'], (string) $row['registration_number']]));
    }

    /**
     * @param array<string, mixed>|null  $row        the registration (edit) or null (backup form)
     * @param array<string, string>      $values
     * @param list<array<string, mixed>> $classes
     * @param list<array<string, mixed>> $statements
     * @param list<array<string, mixed>> $waves
     */
    private function render(?array $row, array $values, array $classes, array $statements, array $waves, string $save): ResponseInterface
    {
        $crumbs = [
            ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
            ['label' => lang('PendaftarForm.crumbList'), 'url' => url_to('pendaftar')],
        ];

        if ($row === null) {
            $crumbs[]    = ['label' => lang('PendaftarForm.crumbCreate')];
            $title       = lang('PendaftarForm.createTitle');
            $description = lang('PendaftarForm.createIntro');
            $back        = url_to('pendaftar');
        } else {
            $crumbs[]    = ['label' => (string) $row['registration_number'], 'url' => url_to('pendaftar.detail', (int) $row['id'])];
            $crumbs[]    = ['label' => lang('PendaftarForm.crumbEdit')];
            $title       = lang('PendaftarForm.editTitle', [(string) $row['full_name']]);
            $description = lang('PendaftarForm.editIntro', [(string) $row['registration_number']]);
            $back        = url_to('pendaftar.detail', (int) $row['id']);
        }

        $fields = new FormFields();
        $modes  = [];

        foreach ($fields->visible(true) as $field) {
            $modes[$field] = $fields->mode($field);
        }

        return Inertia::render('Pendaftaran/Admin/Form', [
            'title'        => $title,
            'description'  => $description,
            'breadcrumbs'  => $crumbs,
            'mode'         => $row === null ? 'create' : 'edit',
            'registration' => $row === null ? null : [
                'id'        => (int) $row['id'],
                'number'    => (string) $row['registration_number'],
                'name'      => (string) $row['full_name'],
                'className' => (string) $row['class_name'],
                'waveName'  => (string) $row['wave_name'],
            ],
            'fields'     => $modes === [] ? (object) [] : $modes,
            'values'     => $values,
            'classes'    => $classes,
            'statements' => $statements,
            'waves'      => $waves,
            'links'      => [
                'save'           => $save,
                'back'           => $back,
                'publicForm'     => $row === null ? url_to('daftar') : null,
                'schoolSearch'   => url_to('referensi.cari'),
                'regionChildren' => class_exists(RegionInput::class) && RegionInput::available() ? url_to('referensi.wilayah') : null,
            ],
        ], lang: self::LANG);
    }

    /**
     * Active classes and the active statements shown with them (every class first), in display order.
     *
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
     */
    private static function classesAndStatements(): array
    {
        $classes = array_map(static fn (array $class): array => [
            'id'   => (int) $class['id'],
            'code' => (int) $class['code'],
            'name' => (string) $class['name'],
        ], model(ClassTypeModel::class, false)->active());

        $ids        = array_column($classes, 'id');
        $statements = [];
        $rows       = model(ClassStatementModel::class, false)->where('is_active', 1)
            ->orderBy('class_type_id IS NULL', 'DESC', false)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')
            ->findAll();

        foreach ($rows as $statement) {
            $classId = $statement['class_type_id'] === null ? null : (int) $statement['class_type_id'];

            if ($classId !== null && ! in_array($classId, $ids, true)) {
                continue;
            }

            $statements[] = [
                'id'          => (int) $statement['id'],
                'classTypeId' => $classId,
                'code'        => (string) $statement['code'],
                'text'        => (string) $statement['text'],
                'version'     => (int) $statement['version'],
                'required'    => (int) $statement['is_required'] === 1,
            ];
        }

        return [$classes, $statements];
    }

    /**
     * Every wave of the year with its status (staff may pick a closed or full wave).
     *
     * @return list<array{id: int, label: string, status: string}>
     */
    private static function waves(int $yearId): array
    {
        $resolver = new WaveResolver();

        return array_map(static function (array $wave) use ($resolver): array {
            $status = $resolver->status($wave);

            return [
                'id'     => (int) $wave['id'],
                'label'  => lang('PendaftarForm.waveOption', [(string) $wave['name'], lang('Pendaftaran.waveStatus.' . $status)]),
                'status' => $status,
            ];
        }, model(RegistrationWaveModel::class, false)->forYear($yearId));
    }

    /**
     * Every value the form keeps, empty: the staff-form fields and the extra names of the public form.
     *
     * @return array<string, string>
     */
    private static function emptyValues(): array
    {
        $values = array_fill_keys((new FormFields())->visible(true), '');

        return $values + [
            'has_guardian'     => '0',
            'origin_school_id' => '',
            'province_code'    => '',
            'regency_code'     => '',
            'district_code'    => '',
            'village_code'     => '',
            'method'           => '',
        ];
    }

    /**
     * The stored value of a form key: guardians columns as "<relation>_<column>".
     *
     * @param array<string, mixed>                $row
     * @param array<string, array<string, mixed>> $guardians
     */
    private static function stored(string $key, array $row, array $guardians): string
    {
        foreach (GuardianModel::RELATIONS as $relation) {
            if (str_starts_with($key, $relation . '_')) {
                $column = $key === 'guardian_relation' ? 'guardian_relation' : substr($key, strlen($relation) + 1);

                return (string) ($guardians[$relation][$column] ?? '');
            }
        }

        $value = $row[$key] ?? '';

        return $key === 'has_guardian' ? ((int) $value === 1 ? '1' : '0') : (string) $value;
    }

    /**
     * @return array<string, string>
     */
    private static function reasonError(string $key, mixed $value): array
    {
        $reason = self::text($value);

        if ($reason === '') {
            return [$key => lang('PendaftarForm.errors.reason')];
        }

        return mb_strlen($reason) > self::REASON_MAX ? [$key => lang('PendaftarForm.errors.reasonLong')] : [];
    }

    /**
     * @param array<string, string> $errors
     */
    private function backToForm(string $url, array $errors): RedirectResponse
    {
        return redirect()->to($url)->withInput()->with('errors', $errors);
    }

    private function toDetail(int $id): RedirectResponse
    {
        return redirect()->route('pendaftar.detail', [$id]);
    }

    private function notFound(): RedirectResponse
    {
        return redirect()->route('pendaftar')->with('error', lang('PendaftarForm.messages.notFound'));
    }

    private static function text(mixed $value, bool $multiline = false): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        return trim($multiline ? str_replace("\r\n", "\n", (string) $value) : (string) $value);
    }
}
