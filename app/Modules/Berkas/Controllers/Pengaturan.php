<?php

declare(strict_types=1);

namespace Modules\Berkas\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Libraries\Locales;
use App\Libraries\TranslationInput;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\StudentDocumentModel;
use Modules\Berkas\Services\DocumentStorage;
use Modules\Berkas\Services\TemplateStorage;
use Modules\Berkas\Services\UploadInput;
use Modules\Berkas\Services\UploadRejected;

/**
 * Document types (D-118: uploaded or handed in on paper, asked inside the form or not, due per registration
 * method), their example files ("Unduh contoh") and the photo settings (FR-DOC-01, FR-DOC-02). React pages
 * Berkas/Pengaturan and Berkas/JenisBerkas. Permission pengaturan.pendaftaran. Changes to a type, its example
 * file included, are audited by the model; page settings as one `settings_updated` event.
 *
 * The client rules live in Pages/document-type-schema.ts; keep both in step.
 */
class Pengaturan extends BaseController
{
    use ServesTemplates;

    /**
     * Upload field of the example file.
     */
    public const TEMPLATE_FIELD = 'template';

    /**
     * Settings editable on this page (setting('Berkas.<key>')).
     *
     * @var list<string>
     */
    public const SETTINGS = ['imageMaxEdge', 'imageQuality', 'deadline'];

    /**
     * File formats an admin can tick; jpg also allows jpeg.
     *
     * @var list<string>
     */
    public const FORMATS = ['jpg', 'png', 'pdf'];

    /**
     * Limits of a type's file size in KB (100 KB … 10 MB).
     */
    public const SIZE_MIN_KB = 100;

    public const SIZE_MAX_KB = 10240;

    /**
     * Size and formats stored for a new paper type (the columns are not null; they matter only if the
     * school later switches the type to uploads).
     */
    private const PAPER_DEFAULTS = ['max_size_kb' => 2048, 'extensions' => 'jpg,jpeg,png,pdf'];

    private DocumentTypeModel $types;

    public function __construct()
    {
        $this->types = model(DocumentTypeModel::class);
    }

    public function index(): ResponseInterface
    {
        $settings = [];

        foreach (self::SETTINGS as $key) {
            $value          = setting('Berkas.' . $key);
            $settings[$key] = $key === 'deadline' ? (string) $value : (int) $value;
        }

        return Inertia::render('Berkas/Pengaturan', [
            'title'       => lang('Berkas.settingsTitle'),
            'description' => lang('Berkas.settingsIntro'),
            'breadcrumbs' => $this->breadcrumbs(),
            'settings'    => $settings,
            'types'       => array_map($this->listItem(...), $this->types->ordered()),
            'links'       => ['settings' => url_to('berkas.pengaturan'), 'add' => url_to('berkas.jenis.tambah')],
        ], lang: ['Berkas', 'App']);
    }

    public function updateSettings(): RedirectResponse
    {
        $rules = [
            'imageMaxEdge' => ['label' => lang('Berkas.imageMaxEdge'), 'rules' => 'required|is_natural|greater_than_equal_to[600]|less_than_equal_to[4000]', 'errors' => ['required' => lang('Berkas.imageMaxEdgeError'), 'is_natural' => lang('Berkas.imageMaxEdgeError'), 'greater_than_equal_to' => lang('Berkas.imageMaxEdgeError'), 'less_than_equal_to' => lang('Berkas.imageMaxEdgeError')]],
            'imageQuality' => ['label' => lang('Berkas.imageQuality'), 'rules' => 'required|is_natural|greater_than_equal_to[10]|less_than_equal_to[95]', 'errors' => ['required' => lang('Berkas.imageQualityError'), 'is_natural' => lang('Berkas.imageQualityError'), 'greater_than_equal_to' => lang('Berkas.imageQualityError'), 'less_than_equal_to' => lang('Berkas.imageQualityError')]],
            'deadline'     => ['label' => lang('Berkas.deadline'), 'rules' => 'permit_empty|valid_date[Y-m-d]', 'errors' => ['valid_date' => lang('Berkas.deadlineError')]],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $old = [];
        $new = [];

        foreach (self::SETTINGS as $key) {
            $raw     = trim((string) $this->request->getPost($key));
            $value   = $key === 'deadline' ? $raw : (int) $raw;
            $current = setting('Berkas.' . $key);

            if ((string) $value !== (string) $current) {
                $old[$key] = $current;
                $new[$key] = $value;
                setting('Berkas.' . $key, $value);
            }
        }

        if ($new !== []) {
            service('audit')->log('settings_updated', 'settings', 'Berkas', $old, $new, 'Pengaturan berkas diubah');
        }

        return redirect()->route('berkas.pengaturan')->with('message', lang('Berkas.settingsSaved'));
    }

    public function new(): ResponseInterface
    {
        return $this->form(null);
    }

    public function create(): RedirectResponse
    {
        $data = $this->postedType(null);

        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $template = $this->postedTemplate(null, $data);

        if (is_string($template)) {
            return redirect()->back()->withInput()->with('errors', [self::TEMPLATE_FIELD => $template]);
        }

        $data['sort_order'] = $this->types->nextSortOrder();

        if ($this->types->insert($data) === false) {
            (new TemplateStorage())->delete($template['stored']);

            return redirect()->back()->withInput()->with('error', lang('Berkas.typeNotSaved'));
        }

        $this->keepOneCardPhoto((int) $this->types->getInsertID(), $data);

        return redirect()->route('berkas.pengaturan')->with('message', lang('Berkas.typeSaved'));
    }

    public function edit(int $id): ResponseInterface
    {
        $type = $this->types->find($id);

        if ($type === null) {
            return redirect()->route('berkas.pengaturan')->with('error', lang('Berkas.typeNotFound'));
        }

        return $this->form($type);
    }

    public function update(int $id): RedirectResponse
    {
        $current = $this->types->find($id);

        if ($current === null) {
            return redirect()->route('berkas.pengaturan')->with('error', lang('Berkas.typeNotFound'));
        }

        $data = $this->postedType($id, $current);

        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $template = $this->postedTemplate($current, $data);

        if (is_string($template)) {
            return redirect()->back()->withInput()->with('errors', [self::TEMPLATE_FIELD => $template]);
        }

        $storage = new TemplateStorage();

        if ($this->types->update($id, $data) === false) {
            $storage->delete($template['stored']);

            return redirect()->back()->withInput()->with('error', lang('Berkas.typeNotSaved'));
        }

        // The replaced or removed file goes only after the row points elsewhere.
        $storage->delete($template['old']);
        $this->keepOneCardPhoto($id, $data);

        return redirect()->route('berkas.pengaturan')->with('message', lang('Berkas.typeSaved'));
    }

    /**
     * GET /admin/pengaturan/berkas/<id>/contoh — the stored example file, also
     * while it is switched off, so the school can check it.
     */
    public function template(int $id): ResponseInterface
    {
        $type = $this->types->find($id);

        if ($type === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->sendTemplate($type);
    }

    /**
     * Swaps a type with its neighbour (arah = naik | turun) and renumbers the list.
     */
    public function move(int $id): RedirectResponse
    {
        $list  = $this->types->ordered();
        $index = array_search($id, array_map('intval', array_column($list, 'id')), true);

        if ($index === false) {
            return redirect()->route('berkas.pengaturan')->with('error', lang('Berkas.typeNotFound'));
        }

        $target = $this->request->getPost('arah') === 'naik' ? $index - 1 : $index + 1;

        if (isset($list[$target])) {
            [$list[$index], $list[$target]] = [$list[$target], $list[$index]];

            foreach ($list as $position => $type) {
                $order = ($position + 1) * 10;

                if ((int) $type['sort_order'] !== $order) {
                    $this->types->update((int) $type['id'], ['sort_order' => $order]);
                }
            }
        }

        return redirect()->route('berkas.pengaturan');
    }

    /**
     * Soft-deletes a type nobody has handed in yet; otherwise asks to hide it instead (D-043).
     */
    public function delete(int $id): RedirectResponse
    {
        $type = $this->types->find($id);

        if ($type === null) {
            return redirect()->route('berkas.pengaturan')->with('error', lang('Berkas.typeNotFound'));
        }

        $used = model(StudentDocumentModel::class)->where('document_type_id', $id)->countAllResults();

        if ($used > 0) {
            return redirect()->route('berkas.pengaturan')->with('error', lang('Berkas.deleteInUse'));
        }

        $this->types->delete($id);
        (new TemplateStorage())->delete($type['template_path'] ?? null);

        return redirect()->route('berkas.pengaturan')->with('message', lang('Berkas.deleted'));
    }

    /**
     * @return list<array{label: string, url?: string}>
     */
    private function breadcrumbs(?string $current = null): array
    {
        $crumbs = [['label' => lang('App.dashboard'), 'url' => site_url('admin')], ['label' => 'Pengaturan']];

        if ($current === null) {
            $crumbs[] = ['label' => lang('Berkas.settingsTitle')];

            return $crumbs;
        }

        $crumbs[] = ['label' => lang('Berkas.settingsTitle'), 'url' => url_to('berkas.pengaturan')];
        $crumbs[] = ['label' => $current];

        return $crumbs;
    }

    /**
     * One row of the list on the settings page.
     *
     * @param array<string, mixed> $type
     *
     * @return array<string, mixed>
     */
    private function listItem(array $type): array
    {
        $id     = (int) $type['id'];
        $upload = ! DocumentTypeModel::isPaper($type);

        return [
            'id'          => $id,
            'code'        => (string) $type['code'],
            'name'        => (string) $type['name'],
            'description' => (string) ($type['description'] ?? ''),
            'kind'        => $upload ? 'upload' : 'paper',
            'inForm'      => $upload && (bool) $type['in_form'],
            'dueSelf'     => DocumentTypeModel::dueFor($type, 'mandiri'),
            'dueAssisted' => DocumentTypeModel::dueFor($type, 'dibantu'),
            'showOnCard'  => $upload && (bool) $type['show_on_card'],
            'required'    => (bool) $type['is_required'],
            'mayFollow'   => (bool) $type['may_follow'],
            'active'      => (bool) $type['is_active'],
            'rules'       => $upload ? lang('Berkas.rulesLine', [DocumentTypeModel::formatLabel($type), DocumentStorage::sizeLabel((int) $type['max_size_kb'])]) : null,
            'template'    => DocumentTypeModel::hasTemplate($type) ? ['enabled' => (bool) $type['template_enabled']] : null,
            'urls'        => [
                'edit'   => url_to('berkas.jenis.ubah', $id),
                'move'   => url_to('berkas.jenis.pindah', $id),
                'delete' => url_to('berkas.jenis.hapus', $id),
            ],
        ];
    }

    /**
     * The add or edit page of a type.
     *
     * @param array<string, mixed>|null $type
     */
    private function form(?array $type): ResponseInterface
    {
        $isNew = $type === null;
        $type ??= [
            'id'             => null, 'code' => '', 'name' => '', 'description' => '', 'kind' => 'upload', 'in_form' => 0,
            'due_self'       => 'registration', 'due_assisted' => 'registration', 'show_on_card' => 0,
            'is_required'    => 1, 'may_follow' => 0, 'max_size_kb' => 2048, 'extensions' => 'jpg,jpeg,png,pdf',
            'is_active'      => 1, 'template_path' => null, 'template_name' => null, 'template_enabled' => 0,
            'template_label' => null,
        ];

        $kb      = (int) $type['max_size_kb'];
        $inMb    = $kb >= 1024 && $kb % 1024 === 0;
        $formats = array_map(static fn (string $e): string => $e === 'jpeg' ? 'jpg' : $e, DocumentTypeModel::extensionsOf($type));
        $values  = [
            'code'             => (string) $type['code'],
            'name'             => (string) $type['name'],
            'description'      => (string) ($type['description'] ?? ''),
            'kind'             => DocumentTypeModel::isPaper($type) ? 'paper' : 'upload',
            'in_form'          => (bool) $type['in_form'],
            'due_self'         => DocumentTypeModel::dueFor($type, 'mandiri'),
            'due_assisted'     => DocumentTypeModel::dueFor($type, 'dibantu'),
            'show_on_card'     => (bool) $type['show_on_card'],
            'is_required'      => (bool) $type['is_required'],
            'may_follow'       => (bool) $type['may_follow'],
            'is_active'        => (bool) $type['is_active'],
            'max_size'         => (string) ($inMb ? intdiv($kb, 1024) : $kb),
            'size_unit'        => $inMb ? 'MB' : 'KB',
            'formats'          => array_values(array_intersect(self::FORMATS, $formats)),
            'template_enabled' => (bool) $type['template_enabled'],
            'template_label'   => (string) ($type['template_label'] ?? ''),
        ];

        // Translation fields only for the languages the school switched on (TranslationInput reads the same).
        $locales = array_values(array_diff(Locales::enabled(), [Locales::DEFAULT]));

        foreach ($locales as $locale) {
            foreach (['name', 'description', 'template_label'] as $field) {
                $values[$field . '_' . $locale] = (string) ($type[$field . '_' . $locale] ?? '');
            }
        }

        $hasTemplate = ! $isNew && DocumentTypeModel::hasTemplate($type);

        return Inertia::render('Berkas/JenisBerkas', [
            'title'       => $isNew ? lang('Berkas.addTypeTitle') : lang('Berkas.editTypeTitle'),
            'description' => lang('Berkas.typeFormIntro'),
            'breadcrumbs' => $this->breadcrumbs($isNew ? lang('Berkas.addTypeCrumb') : (string) $type['name']),
            'isNew'       => $isNew,
            'values'      => $values,
            'locales'     => $locales,
            'template'    => $hasTemplate ? ['name' => TemplateStorage::downloadName($type), 'url' => url_to('berkas.jenis.contoh', $type['id'])] : null,
            'limits'      => ['sizeMinKb' => self::SIZE_MIN_KB, 'sizeMaxKb' => self::SIZE_MAX_KB, 'templateMaxKb' => TemplateStorage::MAX_KB],
            'links'       => [
                'action' => $isNew ? url_to('berkas.jenis.tambah') : url_to('berkas.jenis.ubah', $type['id']),
                'cancel' => url_to('berkas.pengaturan'),
                'delete' => $isNew ? null : url_to('berkas.jenis.hapus', $type['id']),
            ],
        ], lang: ['Berkas', 'App']);
    }

    /**
     * Validated type data from the form, or null (errors in $this->validator). Paper types keep their
     * stored size and formats; "inside the form" and "on the card" are for uploads only.
     *
     * @param array<string, mixed>|null $current row being edited
     *
     * @return array<string, mixed>|null
     */
    private function postedType(?int $id, ?array $current = null): ?array
    {
        $post         = $this->request->getPost();
        $post['code'] = strtolower(trim((string) ($post['code'] ?? '')));
        $upload       = ($post['kind'] ?? '') === 'upload';
        $formats      = array_values(array_intersect(self::FORMATS, array_map('strval', (array) ($post['formats'] ?? []))));
        $flag         = static fn (string $key): int => (int) (($post[$key] ?? '0') === '1');
        $dueList      = 'in_list[' . implode(',', DocumentTypeModel::DUE) . ']';
        $dueErrors    = ['required' => lang('Berkas.fieldDueError'), 'in_list' => lang('Berkas.fieldDueError')];

        $rules = [
            'name'         => ['label' => lang('Berkas.fieldName'), 'rules' => 'required|max_length[100]'],
            'code'         => ['label' => lang('Berkas.fieldCode'), 'rules' => 'required|max_length[30]|regex_match[/\A[a-z0-9_-]+\z/]|is_unique[document_types.code,id,' . ($id ?? 0) . ']', 'errors' => ['regex_match' => lang('Berkas.fieldCodeError'), 'is_unique' => lang('Berkas.fieldCodeTaken')]],
            'description'  => ['label' => lang('Berkas.fieldDescription'), 'rules' => 'permit_empty|max_length[255]'],
            'kind'         => ['label' => lang('Berkas.fieldKind'), 'rules' => 'required|in_list[' . implode(',', DocumentTypeModel::KINDS) . ']', 'errors' => ['required' => lang('Berkas.fieldKindError'), 'in_list' => lang('Berkas.fieldKindError')]],
            'due_self'     => ['label' => lang('Berkas.fieldDueSelf'), 'rules' => 'required|' . $dueList, 'errors' => $dueErrors],
            'due_assisted' => ['label' => lang('Berkas.fieldDueAssisted'), 'rules' => 'required|' . $dueList, 'errors' => $dueErrors],
            // Mirrors the column size (VARCHAR 60).
            'template_label' => ['label' => lang('Berkas.templateLabelField'), 'rules' => 'permit_empty|max_length[60]'],
        ];

        if ($upload) {
            $post['formats_']   = implode(',', $formats);
            $sizeErrors         = ['required' => lang('Berkas.fieldMaxSizeError'), 'decimal' => lang('Berkas.fieldMaxSizeError'), 'greater_than' => lang('Berkas.fieldMaxSizeError'), 'in_list' => lang('Berkas.fieldMaxSizeError')];
            $rules['formats_']  = ['label' => lang('Berkas.fieldFormats'), 'rules' => 'required', 'errors' => ['required' => lang('Berkas.fieldFormatsError')]];
            $rules['max_size']  = ['label' => lang('Berkas.fieldMaxSize'), 'rules' => 'required|decimal|greater_than[0]', 'errors' => $sizeErrors];
            $rules['size_unit'] = ['label' => lang('Berkas.fieldMaxSize'), 'rules' => 'required|in_list[KB,MB]', 'errors' => $sizeErrors];
        }

        // Optional English/Arabic versions shown on the public pages (D-109).
        [$translations, $translationRules] = TranslationInput::read($this->request, [
            'name'           => ['max' => 100],
            'description'    => ['max' => 255],
            'template_label' => ['max' => 60],
        ]);

        if (! $this->validateData($post + $translations, $rules + $translationRules)) {
            // The form shows these errors on its own fields: formats (checkboxes) and max_size (with its unit).
            $errors = $this->validator->getErrors();

            if (isset($errors['formats_'])) {
                $this->validator->setError('formats', $errors['formats_']);
            }

            if (isset($errors['size_unit']) && ! isset($errors['max_size'])) {
                $this->validator->setError('max_size', $errors['size_unit']);
            }

            return null;
        }

        $sizeKb = null;

        if ($upload) {
            $sizeKb = (int) round((float) $post['max_size'] * ($post['size_unit'] === 'MB' ? 1024 : 1));

            if ($sizeKb < self::SIZE_MIN_KB || $sizeKb > self::SIZE_MAX_KB) {
                $this->validator->setError('max_size', lang('Berkas.fieldMaxSizeError'));

                return null;
            }
        }

        $inForm     = $upload ? $flag('in_form') : 0;
        $showOnCard = $upload ? $flag('show_on_card') : 0;

        if ($showOnCard === 1 && array_diff($formats, ['jpg', 'png']) !== []) {
            $this->validator->setError('show_on_card', lang('Berkas.fieldShowOnCardError'));

            return null;
        }

        $data = [
            'name'        => trim((string) $post['name']),
            'code'        => $post['code'],
            'description' => trim((string) ($post['description'] ?? '')) ?: null,
            'kind'        => $upload ? 'upload' : 'paper',
            'in_form'     => $inForm,
            // Asked inside the form means a self-registered child hands it in while registering.
            'due_self'     => $inForm === 1 ? 'registration' : (string) $post['due_self'],
            'due_assisted' => (string) $post['due_assisted'],
            'show_on_card' => $showOnCard,
            'is_required'  => $flag('is_required'),
            'may_follow'   => $flag('may_follow'),
            'is_active'    => $flag('is_active'),
            // Example file: switch and link text; the file itself comes from postedTemplate().
            'template_enabled' => $flag('template_enabled'),
            'template_label'   => trim((string) ($post['template_label'] ?? '')) ?: null,
        ] + $translations;

        if ($upload) {
            $extensions = [];

            foreach ($formats as $format) {
                array_push($extensions, ...($format === 'jpg' ? ['jpg', 'jpeg'] : [$format]));
            }

            $data['max_size_kb'] = $sizeKb;
            $data['extensions']  = implode(',', $extensions);
        } elseif ($current === null) {
            $data += self::PAPER_DEFAULTS;
        }

        return $data;
    }

    /**
     * Only one type prints its photo on the card (DocumentTypeModel::cardPhoto): switching it on for this
     * type switches it off for the others (each change audited by the model).
     *
     * @param array<string, mixed> $data saved data of type $id
     */
    private function keepOneCardPhoto(int $id, array $data): void
    {
        if ((int) ($data['show_on_card'] ?? 0) !== 1) {
            return;
        }

        foreach ($this->types->where('show_on_card', 1)->where('id !=', $id)->findAll() as $other) {
            $this->types->update((int) $other['id'], ['show_on_card' => 0]);
        }
    }

    /**
     * Example file from the form: a newly chosen file is checked and stored
     * now; "remove" clears it (and switches it off). Adds the template columns
     * to $data. Returns an error message for the file field, or the stored
     * file name (to remove if saving fails) and the old one (to remove after saving).
     *
     * @param array<string, mixed>|null $current document_types row being edited
     * @param array<string, mixed>      $data    validated type data, extended in place
     *
     * @return array{stored: string|null, old: string|null}|string
     */
    private function postedTemplate(?array $current, array &$data): array|string
    {
        $currentPath = $current['template_path'] ?? null;
        $hasFile     = $current !== null && DocumentTypeModel::hasTemplate($current);
        $stored      = null;
        $old         = null;

        if (UploadInput::sent($this->request, self::TEMPLATE_FIELD)) {
            try {
                $input = UploadInput::read($this->request, self::TEMPLATE_FIELD);
                $file  = (new TemplateStorage())->store($input['tmp'], $input['name']);
            } catch (UploadRejected $e) {
                return $e->getMessage();
            }

            $data += $file;
            $stored  = $file['template_path'];
            $old     = $currentPath;
            $hasFile = true;
        } elseif ($this->request->getPost('remove_template') === '1' && $currentPath !== null) {
            $data['template_path']    = null;
            $data['template_name']    = null;
            $data['template_enabled'] = 0;
            $old                      = $currentPath;
            $hasFile                  = false;
        }

        if ($data['template_enabled'] === 1 && ! $hasFile) {
            return lang('Berkas.templateErrNeedFile');
        }

        return ['stored' => $stored, 'old' => $old];
    }
}
