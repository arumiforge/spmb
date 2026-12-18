<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Uploads;

use App\Modules\Berkas\Models\UploadDraft;
use App\Modules\Pendaftaran\Models\RegistrationDraft;

/**
 * Cleans the current school's `drafts/` folder (D-244, `berkas:prune`): upload rows whose draft is gone (with their
 * files), files no upload row names once they are older than GRACE_MINUTES (an upload still being saved keeps its
 * file), and empty folders of drafts that no longer exist. Drafts themselves expire through
 * `pendaftaran:drafts:prune`, which calls UploadService::deleteDraftFiles().
 */
final readonly class DraftFilePruner
{
    public const int GRACE_MINUTES = 60;

    public function __construct(private UploadService $uploads) {}

    /**
     * @return array{rows: int, files: int}
     */
    public function prune(): array
    {
        $disk = $this->uploads->disk();
        $rows = 0;

        UploadDraft::query()->whereDoesntHave('draft')->orderBy('id')->each(static function (UploadDraft $upload) use ($disk, &$rows): void {
            $upload->delete();
            $disk->delete($upload->file_path);
            $rows++;
        });

        $known = UploadDraft::query()->get(['file_path'])
            ->mapWithKeys(static fn (UploadDraft $upload): array => [$upload->file_path => true])
            ->all();
        $before = now()->subMinutes(self::GRACE_MINUTES)->getTimestamp();
        $files = 0;

        foreach ($disk->allFiles(UploadService::DRAFTS) as $path) {
            if (! isset($known[$path]) && $disk->lastModified($path) < $before) {
                $disk->delete($path);
                $files++;
            }
        }

        foreach ($disk->directories(UploadService::DRAFTS) as $directory) {
            $id = basename($directory);

            if ($disk->allFiles($directory) === [] && (! ctype_digit($id) || ! RegistrationDraft::query()->whereKey((int) $id)->exists())) {
                $disk->deleteDirectory($directory);
            }
        }

        return ['rows' => $rows, 'files' => $files];
    }
}
