<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Presets\DocumentTypesSection;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * The example file of a document type (`/pengaturan/jenis-dokumen/{id}/contoh`, permission
 * `pengaturan.pendaftaran`, D-224): a blank form or a sample the applicant can look at. Stored on the school disk as
 * `templates/<code>-<random>.<ext>` (the folder presets use); `template_path` and `template_name` on the model change
 * with it, so the model audit records every upload and removal. A replaced file is deleted unless another type still
 * names it (presets may share one file). The file types and the content check are the preset's
 * (DocumentTypesSection::MIME_TYPES): the content must really be that type, and SVG or scripts never pass.
 *
 * Staff download it here. Applicants will need it too (shown when `template_enabled`): the public download belongs
 * to the Pendaftaran stage, which serves it through a route of the current school only — not built yet.
 */
final readonly class ContohDokumenController
{
    /**
     * File types an example file may have.
     *
     * @return list<string>
     */
    public static function extensions(): array
    {
        return array_keys(DocumentTypesSection::MIME_TYPES);
    }

    public function store(Request $request, DocumentType $documentType): RedirectResponse
    {
        $maxKb = JenisDokumenController::TEMPLATE_MAX_KB;
        $request->validate([
            'file' => ['required', 'file', 'max:'.$maxKb],
        ], [
            'file.required' => Copy::get('PengaturanNomorDokumen.template.required'),
            'file.file' => Copy::get('PengaturanNomorDokumen.template.required'),
            'file.uploaded' => Copy::get('PengaturanNomorDokumen.template.size', ['size' => $maxKb / 1024]),
            'file.max' => Copy::get('PengaturanNomorDokumen.template.size', ['size' => $maxKb / 1024]),
        ]);

        $file = $request->file('file');
        assert($file instanceof UploadedFile);
        $extension = $this->checkedExtension($file);

        $path = DocumentTypesSection::DIRECTORY.'/'.$documentType->code.'-'.Str::lower(Str::random(16)).'.'.$extension;
        $this->disk()->putFileAs(DocumentTypesSection::DIRECTORY, $file, basename($path));
        $old = $documentType->template_path;

        try {
            DB::connection('tenant')->transaction(static function () use ($documentType, $path, $file, $old): void {
                // The first example file is shown to applicants at once; staff can hide it in the edit dialog.
                $documentType->template_enabled = $old === null ? true : $documentType->template_enabled;
                $documentType->template_path = $path;
                $documentType->template_name = self::displayName($file->getClientOriginalName(), basename($path));
                $documentType->save();
            });
        } catch (Throwable $exception) {
            $this->disk()->delete($path);

            throw $exception;
        }

        $this->deleteUnused($old, $documentType);

        Inertia::flash('success', Copy::get('PengaturanNomorDokumen.template.saved', ['name' => $documentType->name]));

        return to_route('pengaturan.jenis-dokumen');
    }

    public function destroy(DocumentType $documentType): RedirectResponse
    {
        $old = $documentType->template_path;
        abort_if($old === null, 404);

        $documentType->template_path = null;
        $documentType->template_name = null;
        $documentType->template_enabled = false;
        $documentType->save();

        $this->deleteUnused($old, $documentType);

        Inertia::flash('success', Copy::get('PengaturanNomorDokumen.template.removed', ['name' => $documentType->name]));

        return to_route('pengaturan.jenis-dokumen');
    }

    public function download(DocumentType $documentType): StreamedResponse
    {
        $path = $documentType->template_path;
        abort_unless(is_string($path) && $this->isTemplatePath($path) && $this->disk()->exists($path), 404);

        return $this->disk()->download($path, $documentType->template_name ?? basename($path));
    }

    /**
     * The upload's extension when its name and content agree with an allowed type; refuses it otherwise.
     *
     * @throws ValidationException under `file`
     */
    private function checkedExtension(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $allowed = DocumentTypesSection::MIME_TYPES[$extension] ?? null;
        $content = $file->getMimeType();

        if ($allowed === null || $content === null || ! in_array($content, $allowed, true)) {
            throw ValidationException::withMessages([
                'file' => Copy::get('PengaturanNomorDokumen.template.type', ['types' => self::typeList()]),
            ]);
        }

        return $extension === 'jpeg' ? 'jpg' : $extension;
    }

    /** "PDF, DOC, …" for messages. */
    public static function typeList(): string
    {
        return implode(', ', array_map(strtoupper(...), array_values(array_diff(self::extensions(), ['jpeg']))));
    }

    /** The original file name for downloads (no folders, at most 255 characters), or the stored name. */
    private static function displayName(string $original, string $fallback): string
    {
        $name = trim(str_replace(['/', '\\', "\0"], '', basename($original)));

        return $name === '' ? $fallback : Str::limit($name, 250, '');
    }

    private function isTemplatePath(string $path): bool
    {
        return preg_match('/\A'.DocumentTypesSection::DIRECTORY.'\/[A-Za-z0-9][A-Za-z0-9._-]*\z/', $path) === 1;
    }

    /** Deletes a replaced file unless another type (deleted ones included) still names it. */
    private function deleteUnused(?string $path, DocumentType $owner): void
    {
        if ($path === null || ! $this->isTemplatePath($path)) {
            return;
        }

        $shared = DocumentType::withTrashed()->where('template_path', $path)->whereKeyNot($owner->id)->exists();

        if (! $shared) {
            $this->disk()->delete($path);
        }
    }

    private function disk(): FilesystemAdapter
    {
        $disk = Storage::disk('school');
        assert($disk instanceof FilesystemAdapter);

        return $disk;
    }
}
