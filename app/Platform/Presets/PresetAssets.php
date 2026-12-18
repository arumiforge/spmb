<?php

declare(strict_types=1);

namespace App\Platform\Presets;

use App\Platform\Settings\Contracts\SchoolSettings;
use App\Tenancy\Tasks\PrefixStorageTask;
use finfo;
use Illuminate\Support\Facades\Storage;

/**
 * The `assets` section of a preset (D-225): image files of the preset folder that become a school's look. Each entry
 * `"<setting key>": "assets/<file>"` copies `<preset folder>/assets/<file>` to the school disk as `branding/<file>`
 * and stores `branding/<file>` in the setting (through SchoolSettings, so audited). Only image settings may be named,
 * only plain image files directly in the preset's `assets` folder (no sub-folders, no `..`, no symbolic links, no SVG).
 *
 * Settings rule as for `settings`: a stored value is kept unless `$overwrite`; the same file and value again change
 * nothing. Holds no state: safe as a singleton.
 */
final readonly class PresetAssets
{
    /** Folder of the preset that holds asset files. */
    public const string FOLDER = 'assets';

    /** Folder on the school disk that holds branding images (served by `/aset/merek/{file}`). */
    public const string DIRECTORY = 'branding';

    /** `assets/<file>`: one file name of letters, digits, dot, dash and underscore with an image extension. */
    public const string PATH_FORMAT = '/^assets\/[A-Za-z0-9][A-Za-z0-9_.-]*\.(?:png|jpe?g|webp|gif|ico)$/';

    /** Settings whose value is a branding image on the school disk. */
    public const array SETTINGS = [
        'school.branding.logo_square',
        'school.branding.logo_landscape',
        'school.branding.logo_dark',
        'school.branding.app_icon',
        'school.branding.share_image',
        'school.branding.favicon',
        'school.identity.parent_organization_logo',
        'site.popup.image',
        'asisten.picture',
    ];

    /** Image types a file must really have (by its content, not its name). */
    public const array MIME_TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'image/x-icon', 'image/vnd.microsoft.icon'];

    /**
     * What is wrong with one entry, or null when it is fine.
     */
    public function problem(string $key, mixed $path, string $directory): ?string
    {
        if (! in_array($key, self::SETTINGS, true)) {
            return 'not an image setting; allowed: '.implode(', ', self::SETTINGS).'.';
        }

        if (! is_string($path) || preg_match(self::PATH_FORMAT, $path) !== 1) {
            return 'must be "assets/<file>" naming one image file (png, jpg, jpeg, webp, gif or ico) directly in the preset\'s assets folder.';
        }

        return $this->fileProblem($path, $directory, self::MIME_TYPES, 'an image');
    }

    /**
     * What is wrong with a file `assets/<file>` of the preset folder (already checked against its path format), or
     * null when it is fine: it must be a plain file directly in the preset's `assets` folder (no symbolic link, no
     * sub-folder, nothing outside) whose content has one of `$mimeTypes`. Shared by the image assets and the document
     * templates of the `document_types` section.
     *
     * @param  list<string>  $mimeTypes
     * @param  string  $kind  what the file must be, for the message (`an image`, `a document`)
     */
    public function fileProblem(string $path, string $directory, array $mimeTypes, string $kind): ?string
    {
        $folder = realpath($directory.DIRECTORY_SEPARATOR.self::FOLDER);
        $given = $directory.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
        $file = realpath($given);

        if ($folder === false || $file === false || ! is_file($file) || dirname($file) !== $folder) {
            return "file [{$path}] not found in the preset folder.";
        }

        if (is_link($given) || is_link($directory.DIRECTORY_SEPARATOR.self::FOLDER)) {
            return "file [{$path}] is a symbolic link; put the file itself in the preset folder.";
        }

        $type = new finfo(FILEINFO_MIME_TYPE)->file($file);

        if (! in_array($type, $mimeTypes, true)) {
            return "file [{$path}] is not {$kind} (found ".($type === false ? 'unknown' : $type).').';
        }

        return null;
    }

    /**
     * The path on the school disk for an asset entry.
     */
    public static function target(string $path): string
    {
        return self::DIRECTORY.'/'.basename($path);
    }

    /**
     * Copies the preset's assets to the current school (call inside its tenancy) and sets the settings.
     *
     * @return array{added: list<string>, kept: list<string>, overwritten: list<string>, copied: list<string>}
     */
    public function apply(Preset $preset, SchoolSettings $settings, bool $overwrite, bool $dryRun): array
    {
        $disk = Storage::disk(PrefixStorageTask::DISK);
        $added = $kept = $overwritten = $copied = [];

        foreach ($preset->assets as $key => $path) {
            $target = self::target($path);
            $contents = (string) file_get_contents($preset->assetPath($path));
            $sameFile = $disk->exists($target) && $disk->get($target) === $contents;

            if (! $settings->has($key)) {
                $added[] = $key;
            } elseif (! $overwrite || ($settings->get($key) === $target && $sameFile)) {
                $kept[] = $key;

                continue;
            } else {
                $overwritten[] = $key;
            }

            if (! $sameFile && ! in_array($target, $copied, true)) {
                $copied[] = $target;

                if (! $dryRun) {
                    $disk->put($target, $contents);
                }
            }

            if (! $dryRun) {
                $settings->set($key, $target);
            }
        }

        return ['added' => $added, 'kept' => $kept, 'overwritten' => $overwritten, 'copied' => $copied];
    }
}
