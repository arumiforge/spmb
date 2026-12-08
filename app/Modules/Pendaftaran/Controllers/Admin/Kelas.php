<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Libraries\TranslationInput;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Controllers\Admin\Concerns\SettingsPage;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\ClassTypeModel;

/**
 * Classes (D-115) and, on the same page, the final statements (D-116; saved by Pernyataan). A class
 * code is the {K} number token, unique 0–9. A class nobody registered for can be deleted (with its own
 * statements); one in use is switched off instead. At least one active class stays.
 * React page `Pendaftaran/Pengaturan/Kelas`.
 */
class Kelas extends BaseController
{
    use SettingsPage;

    private ClassTypeModel $classes;

    public function __construct()
    {
        $this->classes = model(ClassTypeModel::class);
    }

    public function index(): ResponseInterface
    {
        $db      = db_connect();
        $classes = $this->ordered();
        $names   = array_column($classes, 'name', 'id');
        $rows    = [];

        foreach ($classes as $class) {
            $id     = (int) $class['id'];
            $used   = $this->registrationCount($id);
            $rows[] = [
                'id'             => $id,
                'code'           => (int) $class['code'],
                'name'           => (string) $class['name'],
                'name_en'        => (string) ($class['name_en'] ?? ''),
                'name_ar'        => (string) ($class['name_ar'] ?? ''),
                'description'    => (string) ($class['description'] ?? ''),
                'description_en' => (string) ($class['description_en'] ?? ''),
                'description_ar' => (string) ($class['description_ar'] ?? ''),
                'is_active'      => (int) $class['is_active'] === 1,
                'registrations'  => $used,
                'deletable'      => $used === 0,
                'update_url'     => url_to('kelas.ubah', $id),
                'delete_url'     => url_to('kelas.hapus', $id),
                'move_url'       => url_to('kelas.urutan', $id),
            ];
        }

        $statements = [];

        foreach (Pernyataan::ordered($classes) as $statement) {
            $id           = (int) $statement['id'];
            $answers      = $db->table('consent_records')->where('statement_id', $id)->countAllResults();
            $classId      = $statement['class_type_id'] === null ? null : (int) $statement['class_type_id'];
            $statements[] = [
                'id'            => $id,
                'class_type_id' => $classId,
                'scope'         => $classId === null ? lang('Pendaftaran.statements.allClasses') : (string) ($names[$classId] ?? ''),
                'code'          => (string) $statement['code'],
                'text'          => (string) $statement['text'],
                'text_en'       => (string) ($statement['text_en'] ?? ''),
                'text_ar'       => (string) ($statement['text_ar'] ?? ''),
                'version'       => (int) $statement['version'],
                'is_required'   => (int) $statement['is_required'] === 1,
                'is_active'     => (int) $statement['is_active'] === 1,
                'answers'       => $answers,
                'deletable'     => $answers === 0,
                'update_url'    => url_to('pernyataan.ubah', $id),
                'delete_url'    => url_to('pernyataan.hapus', $id),
                'move_url'      => url_to('pernyataan.urutan', $id),
            ];
        }

        return Inertia::render('Pendaftaran/Pengaturan/Kelas', [
            'title'                => lang('Pendaftaran.classes.title'),
            'description'          => lang('Pendaftaran.classes.intro'),
            'breadcrumbs'          => $this->breadcrumbs(lang('Pendaftaran.classes.title')),
            'classes'              => $rows,
            'statements'           => $statements,
            'locales'              => $this->translationLocales(),
            'create_class_url'     => url_to('kelas'),
            'create_statement_url' => url_to('pernyataan.tambah'),
        ], lang: ['Pendaftaran', 'App']);
    }

    public function create(): RedirectResponse
    {
        return $this->save(null);
    }

    public function update(int $id): RedirectResponse
    {
        $class = $this->classes->find($id);

        return $class === null ? $this->notFound() : $this->save($class);
    }

    public function move(int $id): RedirectResponse
    {
        if ($this->classes->find($id) === null) {
            return $this->notFound();
        }

        $this->moveRow($this->classes, $this->ordered(), $id, (string) $this->request->getPost('direction'));

        return redirect()->route('kelas')->with('message', lang('Pendaftaran.classes.moved'));
    }

    public function delete(int $id): RedirectResponse
    {
        $class = $this->classes->find($id);

        if ($class === null) {
            return $this->notFound();
        }

        if ($this->registrationCount($id, true) > 0 || $this->hasAnswers($id)) {
            return redirect()->route('kelas')->with('error', lang('Pendaftaran.classes.inUse', [$class['name']]));
        }

        if ((int) $class['is_active'] === 1 && $this->activeCount($id) === 0) {
            return redirect()->route('kelas')->with('error', lang('Pendaftaran.classes.lastActive'));
        }

        $db = db_connect();
        $db->transStart();
        $statements = model(ClassStatementModel::class);

        foreach ($statements->withDeleted()->where('class_type_id', $id)->findColumn('id') ?? [] as $statementId) {
            $statements->delete((int) $statementId, true);
        }

        // Purged, so the one-digit code is free again.
        $this->classes->delete($id, true);
        $db->transComplete();

        return redirect()->route('kelas')->with('message', lang('Pendaftaran.classes.deleted', [$class['name']]));
    }

    /**
     * @param array<string, mixed>|null $class
     */
    private function save(?array $class): RedirectResponse
    {
        $rules = [
            'code'        => ['label' => lang('Pendaftaran.classes.code'), 'rules' => 'required|regex_match[/\A[0-9]\z/]', 'errors' => ['required' => lang('Pendaftaran.classes.codeInvalid'), 'regex_match' => lang('Pendaftaran.classes.codeInvalid')]],
            'name'        => ['label' => lang('Pendaftaran.classes.name'), 'rules' => 'required|max_length[60]'],
            'description' => ['label' => lang('Pendaftaran.classes.description'), 'rules' => 'permit_empty|max_length[1000]'],
        ];

        [$translations, $translationRules] = TranslationInput::read($this->request, [
            'name'        => ['max' => 60],
            'description' => ['max' => 1000, 'multiline' => true],
        ]);

        if (! $this->validate($rules + $translationRules)) {
            return $this->backWithErrors($this->validator->getErrors());
        }

        $id   = $class === null ? null : (int) $class['id'];
        $data = [
            'code'        => (int) $this->request->getPost('code'),
            'name'        => (string) $this->text('name'),
            'description' => $this->text('description'),
            'is_active'   => $this->flag('is_active'),
        ] + $translations;

        if ($this->classes->withDeleted()->where('code', $data['code'])->where('id !=', $id ?? 0)->countAllResults() > 0) {
            return $this->backWithErrors(['code' => lang('Pendaftaran.classes.codeTaken', [$data['code']])]);
        }

        if ($data['is_active'] === 0 && $this->activeCount($id) === 0) {
            return $this->backWithErrors(['is_active' => lang('Pendaftaran.classes.lastActive')]);
        }

        if ($id === null) {
            $last               = $this->classes->selectMax('sort_order')->first();
            $data['sort_order'] = (int) ($last['sort_order'] ?? 0) + 1;
            $this->classes->insert($data);
        } else {
            $this->classes->update($id, $data);
        }

        return redirect()->route('kelas')->with('message', lang('Pendaftaran.classes.saved', [$data['name']]));
    }

    /**
     * Classes in display order.
     *
     * @return list<array<string, mixed>>
     */
    private function ordered(): array
    {
        return $this->classes->orderBy('sort_order', 'ASC')->orderBy('code', 'ASC')->findAll();
    }

    /**
     * Active classes other than $exceptId.
     */
    private function activeCount(?int $exceptId): int
    {
        return $this->classes->where('is_active', 1)->where('id !=', $exceptId ?? 0)->countAllResults();
    }

    private function registrationCount(int $classId, bool $withDeleted = false): int
    {
        $builder = db_connect()->table('registrations')->where('class_type_id', $classId);

        if (! $withDeleted) {
            $builder->where('deleted_at', null);
        }

        return $builder->countAllResults();
    }

    /**
     * True when an applicant ticked one of the class's own statements.
     */
    private function hasAnswers(int $classId): bool
    {
        return db_connect()->table('consent_records c')
            ->join('class_statements s', 's.id = c.statement_id')
            ->where('s.class_type_id', $classId)
            ->countAllResults() > 0;
    }

    private function notFound(): RedirectResponse
    {
        return redirect()->route('kelas')->with('error', lang('Pendaftaran.notFound'));
    }
}
