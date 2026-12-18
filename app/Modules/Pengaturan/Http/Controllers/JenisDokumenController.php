<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Actions\DeleteListItem;
use App\Modules\Pengaturan\Actions\SaveDocumentType;
use App\Modules\Pengaturan\Actions\SetListItemActive;
use App\Modules\Pengaturan\Data\DocumentTypeData;
use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Models\DocumentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Jenis berkas" (`/pengaturan/jenis-dokumen`, permission `pengaturan.pendaftaran`, D-118, D-224): the documents the
 * school asks for. Adding and changing go through SaveDocumentType, switching on and off through SetListItemActive and
 * deleting through DeleteListItem, so every change is checked and audited the same way as preset imports. The example
 * file of each type is handled by ContohDokumenController.
 *
 * The form sends translated texts as `{id, en, ar}` objects (TranslationFields); they are flattened to the columns
 * (`name`, `name_en`, `name_ar`) here and errors are sent back under the form's names (`name.en`). A new type gets its
 * code from its name, so staff never type one.
 */
final readonly class JenisDokumenController
{
    /** Translated fields of the form: form object => column prefix. */
    private const array TRANSLATED = ['name', 'description', 'template_label'];

    /** Size limit of a type's example file in KB (shown on the page; checked by ContohDokumenController). */
    public const int TEMPLATE_MAX_KB = 10240;

    public function __construct(
        private SaveDocumentType $save,
        private SetListItemActive $active,
        private DeleteListItem $delete,
    ) {}

    public function index(): Response
    {
        $title = Copy::get('PengaturanNomorDokumen.documents.title');

        return Inertia::render('Pengaturan/JenisDokumen', [
            'title' => $title,
            'description' => Copy::get('PengaturanNomorDokumen.documents.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'types' => DocumentType::query()->ordered()->get()->map(static fn (DocumentType $type): array => [
                ...DocumentTypeData::fromModel($type)->toArray(),
                'urls' => [
                    'update' => route('pengaturan.jenis-dokumen.update', $type, false),
                    'active' => route('pengaturan.jenis-dokumen.aktif', $type, false),
                    'destroy' => route('pengaturan.jenis-dokumen.destroy', $type, false),
                    'templateUpload' => route('pengaturan.jenis-dokumen.contoh.store', $type, false),
                    'templateRemove' => route('pengaturan.jenis-dokumen.contoh.destroy', $type, false),
                    'templateDownload' => $type->template_path === null ? null : route('pengaturan.jenis-dokumen.contoh', $type, false),
                ],
            ])->all(),
            'options' => [
                'extensions' => DocumentType::ALLOWED_EXTENSIONS,
                'kinds' => array_map(static fn (DocumentKind $kind): array => ['value' => $kind->value, 'label' => $kind->label()], DocumentKind::cases()),
                'dues' => array_map(static fn (DocumentDue $due): array => ['value' => $due->value, 'label' => $due->label()], DocumentDue::cases()),
                'minSizeKb' => SaveDocumentType::MIN_SIZE_KB,
                'maxSizeKb' => SaveDocumentType::MAX_SIZE_KB,
                'templateMaxKb' => self::TEMPLATE_MAX_KB,
                'templateExtensions' => ContohDokumenController::extensions(),
            ],
            'urls' => [
                'store' => route('pengaturan.jenis-dokumen.store', absolute: false),
                'reorder' => route('pengaturan.jenis-dokumen.urutan', absolute: false),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $input = $this->input($request);
        $input['code'] = $this->newCode(is_string($input['name'] ?? null) ? $input['name'] : '');
        $last = DocumentType::query()->max('sort_order');
        $input['sort_order'] = (is_numeric($last) ? (int) $last : 0) + 1;

        $type = $this->saving(fn (): DocumentType => $this->save->handle($input));

        Inertia::flash('success', Copy::get('PengaturanNomorDokumen.documents.added', ['name' => $type->name]));

        return to_route('pengaturan.jenis-dokumen');
    }

    public function update(Request $request, DocumentType $documentType): RedirectResponse
    {
        $input = $this->input($request);
        $input['code'] = $documentType->code;

        $this->saving(fn (): DocumentType => $this->save->handle($input, $documentType));

        Inertia::flash('success', Copy::get('Pengaturan.saved'));

        return to_route('pengaturan.jenis-dokumen');
    }

    public function active(Request $request, DocumentType $documentType): RedirectResponse
    {
        $request->validate(['active' => ['required', 'boolean']]);
        $this->active->handle($documentType, $request->boolean('active'));

        Inertia::flash('success', Copy::get($documentType->is_active
            ? 'PengaturanNomorDokumen.documents.activated'
            : 'PengaturanNomorDokumen.documents.deactivated', ['name' => $documentType->name]));

        return to_route('pengaturan.jenis-dokumen');
    }

    /**
     * Saves the order of every type in one go: `ids` lists all type ids in the new order (each row audited when its
     * place changes).
     */
    public function reorder(Request $request): RedirectResponse
    {
        $ids = DocumentType::query()->pluck('id')->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)->all();
        $input = $request->input('ids');
        $order = is_array($input) ? array_values(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $input)) : [];
        $given = $order;
        sort($ids);
        sort($given);

        // Every type exactly once: anything else means the page shows an old list.
        if ($order === [] || $given !== $ids) {
            throw ValidationException::withMessages(['ids' => Copy::get('PengaturanNomorDokumen.documents.reorderStale')]);
        }

        DB::connection('tenant')->transaction(static function () use ($order): void {
            $types = DocumentType::query()->whereKey($order)->get()->keyBy('id');

            foreach ($order as $index => $id) {
                $type = $types->get($id);

                if ($type instanceof DocumentType && $type->sort_order !== $index + 1) {
                    $type->sort_order = $index + 1;
                    $type->save();
                }
            }
        });

        Inertia::flash('success', Copy::get('PengaturanNomorDokumen.documents.reordered'));

        return to_route('pengaturan.jenis-dokumen');
    }

    public function destroy(DocumentType $documentType): RedirectResponse
    {
        try {
            $this->delete->handle($documentType);
        } catch (ValidationException $exception) {
            Inertia::flash('error', Arr::first(Arr::flatten($exception->errors())));

            return to_route('pengaturan.jenis-dokumen');
        }

        // The example file stays on the disk: a deleted type is kept (soft delete) and still names it.
        Inertia::flash('success', Copy::get('PengaturanNomorDokumen.documents.deleted', ['name' => $documentType->name]));

        return to_route('pengaturan.jenis-dokumen');
    }

    /**
     * The request as SaveDocumentType's input: translated objects flattened to columns; the code, the order and the
     * example file are never taken from the form.
     *
     * @return array<string, mixed>
     */
    private function input(Request $request): array
    {
        $input = [];

        foreach (Arr::except($request->all(), ['code', 'sort_order', 'template_path', 'template_name', ...self::TRANSLATED]) as $key => $value) {
            $input[(string) $key] = $value;
        }

        foreach (self::TRANSLATED as $field) {
            $value = $request->input($field);

            if (! is_array($value)) {
                $input[$field] = $value;

                continue;
            }

            $input[$field] = $value['id'] ?? null;
            $input[$field.'_en'] = $value['en'] ?? null;
            $input[$field.'_ar'] = $value['ar'] ?? null;
        }

        return $input;
    }

    /**
     * Runs a save and sends its errors back under the form's field names (`name_en` → `name.en`, `extensions.2` →
     * `extensions`).
     *
     * @param  callable(): DocumentType  $save
     *
     * @throws ValidationException
     */
    private function saving(callable $save): DocumentType
    {
        try {
            return $save();
        } catch (ValidationException $exception) {
            $errors = [];

            foreach ($exception->errors() as $key => $messages) {
                foreach (is_array($messages) ? $messages : [$messages] as $message) {
                    if (is_string($message)) {
                        $errors[$this->formKey((string) $key)][] = $message;
                    }
                }
            }

            throw ValidationException::withMessages(array_map(static fn (array $messages): array => array_values(array_unique($messages)), $errors));
        }
    }

    private function formKey(string $key): string
    {
        if (str_starts_with($key, 'extensions.')) {
            return 'extensions';
        }

        foreach (self::TRANSLATED as $field) {
            if ($key === $field) {
                return $field.'.id';
            }

            foreach (['en', 'ar'] as $locale) {
                if ($key === $field.'_'.$locale) {
                    return $field.'.'.$locale;
                }
            }
        }

        // The code is made from the name, so its problems belong to the name.
        return $key === 'code' ? 'name.id' : $key;
    }

    /** A free code made from the name (`akta-kelahiran`, then `akta-kelahiran-2` …), 2–30 characters. */
    private function newCode(string $name): string
    {
        $base = Str::limit(Str::slug($name), 26, '');
        $base = trim($base, '-');
        $base = strlen($base) >= 2 ? $base : 'berkas';
        $taken = DocumentType::withTrashed()->where('code', 'like', $base.'%')->pluck('code')->all();
        $code = $base;

        for ($number = 2; in_array($code, $taken, true); $number++) {
            $code = $base.'-'.$number;
        }

        return $code;
    }
}
