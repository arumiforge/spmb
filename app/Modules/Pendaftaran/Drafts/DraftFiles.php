<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Drafts;

use App\Modules\Pendaftaran\Models\RegistrationDraft;

/**
 * Deletes the files a draft uploaded (D-241) before the draft row goes; the `upload_drafts` rows themselves cascade
 * with the draft. The upload service lives in the Berkas module (built in parallel in R11), so it is called only when
 * it is there.
 *
 * TODO(R11 coordinator): call App\Modules\Berkas\Uploads\UploadService::deleteDraftFiles() directly once both
 * branches are merged.
 */
final class DraftFiles
{
    public const string SERVICE = 'App\\Modules\\Berkas\\Uploads\\UploadService';

    public static function delete(RegistrationDraft $draft): void
    {
        if (! class_exists(self::SERVICE)) {
            return;
        }

        $service = resolve(self::SERVICE);

        if (is_object($service) && method_exists($service, 'deleteDraftFiles')) {
            $service->deleteDraftFiles($draft);
        }
    }
}
