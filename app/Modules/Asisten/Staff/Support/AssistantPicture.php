<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Staff\Support;

use App\Http\Frontend\SchoolBranding;
use App\Modules\Pengaturan\Http\Support\BrandImages;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * The picture of the assistant (setting `asisten.picture`), kept with the school's other images as
 * `branding/asisten-<random>.<ext>` and served by `/aset/merek/<file>` (D-224).
 */
final readonly class AssistantPicture
{
    private const string KEY = 'asisten.picture';

    public function __construct(private SchoolSettings $settings) {}

    public function url(): ?string
    {
        $value = $this->settings->get(self::KEY);

        return is_string($value) && $value !== '' ? SchoolBranding::assetUrl($value) : null;
    }

    public function store(UploadedFile $file): void
    {
        $extension = $file->extension() === 'jpeg' ? 'jpg' : $file->extension();
        $name = 'asisten-'.Str::lower(Str::random(16)).'.'.$extension;
        $path = BrandImages::FOLDER.'/'.$name;
        $old = $this->settings->get(self::KEY);

        $this->disk()->putFileAs(BrandImages::FOLDER, $file, $name);

        try {
            $this->settings->set(self::KEY, $path);
        } catch (Throwable $exception) {
            $this->disk()->delete($path);

            throw $exception;
        }

        $this->delete($old);
    }

    public function remove(): void
    {
        $old = $this->settings->get(self::KEY);
        $this->settings->forget(self::KEY);
        $this->delete($old);
    }

    /** Only files of this page: a link, a preset asset or another image of the school stays. */
    private function delete(mixed $path): void
    {
        if (is_string($path) && SchoolBranding::isBrandingPath($path) && str_starts_with($path, BrandImages::FOLDER.'/asisten-')) {
            $this->disk()->delete($path);
        }
    }

    private function disk(): Filesystem
    {
        return Storage::disk('school');
    }
}
