<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\BrandImages;
use App\Modules\Pengaturan\Http\Support\Copy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;

/**
 * Uploads and removes one branding image (`/pengaturan/tampilan/gambar/{slot}`, permission `pengaturan.sekolah`):
 * logos, icons, the share image, the parent organisation's logo and the cover photos (BrandImages). Answers with a
 * redirect back to the page that sent it, as Inertia expects.
 */
final readonly class BrandImageController
{
    public function __construct(private BrandImages $images) {}

    public function store(Request $request, string $slot): RedirectResponse
    {
        abort_unless(BrandImages::isSlot($slot), 404);

        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:'.implode(',', BrandImages::EXTENSIONS),
                'mimetypes:'.implode(',', BrandImages::MIME_TYPES),
                'max:'.BrandImages::maxKb($slot),
            ],
        ], [
            'file.required' => Copy::get('Pengaturan.image.required'),
            'file.file' => Copy::get('Pengaturan.image.required'),
            'file.mimes' => Copy::get('Pengaturan.image.type'),
            'file.mimetypes' => Copy::get('Pengaturan.image.type'),
            'file.max' => Copy::get('Pengaturan.image.size', ['size' => (int) (BrandImages::maxKb($slot) / 1024)]),
        ]);

        $file = $request->file('file');
        assert($file instanceof UploadedFile);
        $this->images->store($slot, $file);

        Inertia::flash('success', Copy::get('Pengaturan.image.saved'));

        return back();
    }

    public function destroy(string $slot): RedirectResponse
    {
        abort_unless(array_key_exists($slot, BrandImages::SLOTS), 404);

        $this->images->remove($slot);
        Inertia::flash('success', Copy::get('Pengaturan.image.removed'));

        return back();
    }

    public function destroyHero(string $file): RedirectResponse
    {
        abort_unless($this->images->remove(BrandImages::HERO_SLOT, $file), 404);

        Inertia::flash('success', Copy::get('Pengaturan.image.removed'));

        return back();
    }
}
