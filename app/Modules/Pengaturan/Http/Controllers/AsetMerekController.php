<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\BrandImages;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves the current school's uploaded branding images (`GET /aset/merek/{file}`, public, D-224). The route only
 * matches a plain file name with a picture extension; the file is read from this school's own disk, so another
 * school's logo is never reachable. File names carry a random part and change on every upload, so browsers may
 * keep them for a year.
 */
final class AsetMerekController
{
    /** @var array<string, string> */
    private const array CONTENT_TYPES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
    ];

    public function __invoke(string $file): StreamedResponse
    {
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $path = BrandImages::FOLDER.'/'.$file;
        $disk = Storage::disk('school');

        abort_unless(array_key_exists($extension, self::CONTENT_TYPES) && $disk->exists($path), 404);

        return $disk->response($path, $file, [
            'Content-Type' => self::CONTENT_TYPES[$extension],
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }
}
