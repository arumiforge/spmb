<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Drafts;

use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * Deletes the current school's drafts that expired more than `registration.draft_retention_hours` ago, with their
 * uploaded files (D-241). Run hourly per school by `pendaftaran:drafts:prune`.
 */
final readonly class DraftPruner
{
    public function __construct(private SchoolSettings $settings) {}

    /**
     * @return int the number of drafts deleted
     */
    public function prune(): int
    {
        $hours = $this->settings->get('registration.draft_retention_hours', 24);
        $cutoff = now()->subHours(is_int($hours) ? $hours : 24);
        $deleted = 0;

        RegistrationDraft::query()
            ->where('expires_at', '<', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($drafts) use (&$deleted): void {
                foreach ($drafts as $draft) {
                    DraftFiles::delete($draft);
                    $draft->delete();
                    $deleted++;
                }
            });

        return $deleted;
    }
}
