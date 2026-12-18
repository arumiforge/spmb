<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Drafts;

use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Models\RegistrationDraft;

/**
 * Deletes the files a draft uploaded (D-241, D-244) before the draft row goes; the `upload_drafts` rows themselves
 * cascade with the draft.
 */
final class DraftFiles
{
    public static function delete(RegistrationDraft $draft): void
    {
        resolve(UploadService::class)->deleteDraftFiles($draft);
    }
}
