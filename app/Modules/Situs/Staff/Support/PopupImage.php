<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Support;

use App\Http\Frontend\SchoolBranding;
use App\Modules\Pengaturan\Http\Support\BrandImages;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * The picture of the popup (`site.popup.image`, D-264), kept like the school's other pictures (BrandImages): a file
 * `branding/popup-<random>.<ext>` on the school disk, served by the public branding route.
 */
final readonly class PopupImage
{
    public const string KEY = 'site.popup.image';

    public const int MAX_KB = BrandImages::PHOTO_MAX_KB;

    public function __construct(private SchoolSettings $settings) {}

    /** Stores the upload and deletes the picture it replaces. */
    public function store(UploadedFile $file): void
    {
        $extension = $file->extension() === 'jpeg' ? 'jpg' : $file->extension();
        $name = 'popup-'.Str::lower(Str::random(16)).'.'.$extension;
        $old = $this->settings->get(self::KEY);

        $this->disk()->putFileAs(BrandImages::FOLDER, $file, $name);

        try {
            $this->settings->set(self::KEY, BrandImages::FOLDER.'/'.$name);
        } catch (Throwable $exception) {
            $this->disk()->delete(BrandImages::FOLDER.'/'.$name);

            throw $exception;
        }

        $this->delete($old);
    }

    public function remove(): void
    {
        $old = $this->settings->get(self::KEY);

        if ($old !== null) {
            $this->settings->forget(self::KEY);
            $this->delete($old);
        }
    }

    public function url(): ?string
    {
        $path = $this->settings->get(self::KEY);

        return is_string($path) ? SchoolBranding::assetUrl($path) : null;
    }

    private function delete(mixed $path): void
    {
        if (is_string($path) && SchoolBranding::isBrandingPath($path)) {
            $this->disk()->delete($path);
        }
    }

    private function disk(): Filesystem
    {
        return Storage::disk('school');
    }
}
