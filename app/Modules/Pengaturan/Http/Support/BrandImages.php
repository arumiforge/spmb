<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Support;

use App\Http\Frontend\SchoolBranding;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\SettingsCatalogue;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The school's branding images (D-224, R8 storage convention): stored on the `school` disk as
 * `branding/<setting suffix>-<random>.<ext>`; the setting keeps that relative path and `/aset/merek/<file>` serves it
 * (SchoolBranding::assetUrl). PNG, JPG and WebP only: SVG is refused because it can carry scripts. Replacing or
 * removing an image deletes the old file. Changes go through the audited settings store.
 */
final readonly class BrandImages
{
    public const string FOLDER = 'branding';

    /** URL slug of a single-image slot => setting key. */
    public const array SLOTS = [
        'logo-persegi' => 'school.branding.logo_square',
        'logo-melebar' => 'school.branding.logo_landscape',
        'logo-gelap' => 'school.branding.logo_dark',
        'ikon-aplikasi' => 'school.branding.app_icon',
        'gambar-bagikan' => 'school.branding.share_image',
        'ikon-tab' => 'school.branding.favicon',
        'logo-lembaga' => 'school.identity.parent_organization_logo',
    ];

    /** The cover photos: a list setting, one file per photo. */
    public const string HERO_SLOT = 'foto-sampul';

    public const string HERO_KEY = 'school.branding.hero_photos';

    /** Upload rule `mimes:` (file content is checked, not only the name). */
    public const array EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    public const array MIME_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    /** Largest logo or icon (KB). */
    public const int MAX_KB = 2048;

    /** Largest cover photo or share image (KB). */
    public const int PHOTO_MAX_KB = 5120;

    public function __construct(private SchoolSettings $settings, private SettingsCatalogue $catalogue) {}

    public static function maxKb(string $slot): int
    {
        return in_array($slot, [self::HERO_SLOT, 'gambar-bagikan'], true) ? self::PHOTO_MAX_KB : self::MAX_KB;
    }

    public static function isSlot(string $slot): bool
    {
        return $slot === self::HERO_SLOT || array_key_exists($slot, self::SLOTS);
    }

    /** Most cover photos, read from the catalogue rule (`max:N`) of the setting. */
    public function heroLimit(): int
    {
        $rules = $this->catalogue->get(self::HERO_KEY)->rules;

        foreach ((array) $rules as $rule) {
            if (is_string($rule) && preg_match('/^max:(\d+)$/', $rule, $match) === 1) {
                return (int) $match[1];
            }
        }

        return PHP_INT_MAX;
    }

    /**
     * Stores the upload for the slot and points the setting at it; the replaced file is deleted.
     *
     * @throws ValidationException under `file`
     */
    public function store(string $slot, UploadedFile $file): void
    {
        $key = $slot === self::HERO_SLOT ? self::HERO_KEY : self::SLOTS[$slot];
        $extension = $file->extension() === 'jpeg' ? 'jpg' : $file->extension();
        $name = Str::afterLast($key, '.').'-'.Str::lower(Str::random(16)).'.'.$extension;
        $path = self::FOLDER.'/'.$name;

        if ($slot === self::HERO_SLOT && count($this->heroPhotos()) >= $this->heroLimit()) {
            throw ValidationException::withMessages(['file' => Copy::get('PengaturanSekolah.images.heroFull', ['max' => $this->heroLimit()])]);
        }

        $this->disk()->putFileAs(self::FOLDER, $file, $name);

        try {
            if ($slot === self::HERO_SLOT) {
                $this->settings->set($key, [...$this->heroPhotos(), $path]);
            } else {
                $old = $this->settings->get($key);
                $this->settings->set($key, $path);
                $this->delete($old);
            }
        } catch (Throwable $exception) {
            $this->disk()->delete($path);

            if ($exception instanceof ValidationException) {
                throw ValidationException::withMessages(['file' => array_merge(...array_values($exception->errors()))]);
            }

            throw $exception;
        }
    }

    /**
     * Clears a single-image slot, or removes one cover photo (`$file` is its file name), and deletes the file.
     * Returns false when there was nothing to remove.
     */
    public function remove(string $slot, ?string $file = null): bool
    {
        if ($slot === self::HERO_SLOT) {
            $path = self::FOLDER.'/'.$file;
            $photos = $this->heroPhotos();

            if ($file === null || ! in_array($path, $photos, true)) {
                return false;
            }

            $rest = array_values(array_filter($photos, static fn (string $photo): bool => $photo !== $path));
            $rest === [] ? $this->settings->forget(self::HERO_KEY) : $this->settings->set(self::HERO_KEY, $rest);
            $this->delete($path);

            return true;
        }

        $key = self::SLOTS[$slot];
        $old = $this->settings->get($key);

        if ($old === null) {
            return false;
        }

        $this->settings->forget($key);
        $this->delete($old);

        return true;
    }

    /**
     * The single-image slots with their label and current URL, for ImageField.
     *
     * @param  list<string>  $slots
     * @return list<array{slot: string, label: string, url: string|null, maxKb: int}>
     */
    public function slots(array $slots): array
    {
        return array_map(fn (string $slot): array => [
            'slot' => $slot,
            'label' => $this->catalogue->get(self::SLOTS[$slot])->label ?? $slot,
            'url' => $this->url($this->settings->get(self::SLOTS[$slot])),
            'maxKb' => self::maxKb($slot),
        ], $slots);
    }

    /**
     * Stored cover photo paths.
     *
     * @return list<string>
     */
    public function heroPhotos(): array
    {
        $photos = $this->settings->get(self::HERO_KEY);

        return is_array($photos) ? array_values(array_filter($photos, is_string(...))) : [];
    }

    public function url(mixed $value): ?string
    {
        return is_string($value) ? SchoolBranding::assetUrl($value) : null;
    }

    /** Deletes a file this module stored (`branding/<file>`); outside links and other paths are left alone. */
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
