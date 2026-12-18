<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Console\Commands\Testing\BrowserFixture;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationDraft;

/**
 * TESTING ONLY: clears the school's (`--school`) registration form state: every draft with its uploaded files, and
 * with `registrations: true` also every registration (soft deleted, as staff would; history and consent rows are
 * append-only and stay). Not for specs that run in parallel on the same school: it removes their drafts too.
 */
final class DaftarReset implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $uploads = resolve(UploadService::class);
        $drafts = 0;

        RegistrationDraft::query()->orderBy('id')->each(static function (RegistrationDraft $draft) use ($uploads, &$drafts): void {
            $uploads->deleteDraftFiles($draft);
            $draft->delete();
            $drafts++;
        });

        $registrations = 0;

        if (($data['registrations'] ?? false) === true) {
            Registration::query()->orderBy('id')->each(static function (Registration $registration) use (&$registrations): void {
                $registration->delete();
                $registrations++;
            });
        }

        return ['drafts' => $drafts, 'registrations' => $registrations];
    }
}
