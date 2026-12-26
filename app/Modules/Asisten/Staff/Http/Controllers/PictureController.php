<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Staff\Http\Controllers;

use App\Modules\Asisten\Staff\Support\AssistantPicture;
use App\Modules\Pengaturan\Http\Support\BrandImages;
use App\Modules\Pengaturan\Http\Support\Copy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;

/** The assistant's picture, with the same upload rules as the school's logos (D-224). */
final readonly class PictureController
{
    public function __construct(private AssistantPicture $picture) {}

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:'.implode(',', BrandImages::EXTENSIONS),
                'mimetypes:'.implode(',', BrandImages::MIME_TYPES),
                'max:'.BrandImages::MAX_KB,
            ],
        ], [
            'file.required' => Copy::get('Pengaturan.image.required'),
            'file.file' => Copy::get('Pengaturan.image.required'),
            'file.mimes' => Copy::get('Pengaturan.image.type'),
            'file.mimetypes' => Copy::get('Pengaturan.image.type'),
            'file.max' => Copy::get('Pengaturan.image.size', ['size' => intdiv(BrandImages::MAX_KB, 1024)]),
        ]);

        $file = $request->file('file');
        assert($file instanceof UploadedFile);
        $this->picture->store($file);

        Inertia::flash('success', Copy::get('Pengaturan.image.saved'));

        return back(fallback: route('asisten'));
    }

    public function destroy(): RedirectResponse
    {
        $this->picture->remove();
        Inertia::flash('success', Copy::get('Pengaturan.image.removed'));

        return back(fallback: route('asisten'));
    }
}
