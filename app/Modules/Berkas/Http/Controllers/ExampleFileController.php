<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Http\Controllers;

use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Presets\DocumentTypesSection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Public download of a document type's example file (D-224, D-244): only for an active type whose example staff
 * show to applicants (`template_enabled`); 404 otherwise. The file stays on the private school disk under
 * `templates/` and is sent as an attachment named after the document ("Contoh Surat Keterangan.pdf"). The id is
 * looked up here, not by route model binding, which would run before the `school` middleware.
 */
final readonly class ExampleFileController
{
    public const int PER_MINUTE = 30;

    public function __invoke(string $documentType, UploadService $uploads): StreamedResponse
    {
        $type = DocumentType::query()->find((int) $documentType);
        $path = $type?->template_path;
        $disk = $uploads->disk();

        abort_unless(
            $type instanceof DocumentType
                && $type->is_active
                && $type->template_enabled
                && is_string($path)
                && preg_match('/\A'.DocumentTypesSection::DIRECTORY.'\/[A-Za-z0-9][A-Za-z0-9._-]*\z/', $path) === 1
                && $disk->exists($path),
            404,
        );

        return $disk->download($path, $this->fileName($type, $path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function fileName(DocumentType $type, string $path): string
    {
        $label = __('Berkas.exampleFileName', ['name' => $type->translated('name') ?? $type->name]);
        $name = trim((string) preg_replace('/[^\pL\pN ._()-]+/u', ' ', is_string($label) ? $label : $type->name));
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return Str::limit(preg_replace('/\s+/', ' ', $name) ?? 'Contoh', 150, '').($extension === '' ? '' : '.'.$extension);
    }
}
