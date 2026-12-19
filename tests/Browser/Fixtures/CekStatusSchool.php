<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Console\Commands\Testing\BrowserFixture;
use App\Modules\Kartu\Cards\CardAvailability;
use App\Modules\Kartu\Providers\KartuServiceProvider;
use App\Modules\Pendaftaran\Applicant\Access\ApplicantLimits;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * TESTING ONLY: prepares the school (`--school`) for the Cek Status specs: switches the Kartu module on, sets
 * `card.available_when` (data `card`: `immediately`, the default, or `after_check`), turns the status page's
 * corrections on and clears the applicant access limits (ApplicantLimits) of the loopback addresses, so reruns
 * within a minute never start over the limit. Returns whether the card module is on.
 */
final class CekStatusSchool implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $card = is_string($data['card'] ?? null) ? $data['card'] : CardAvailability::IMMEDIATELY;

        if (! in_array($card, [CardAvailability::IMMEDIATELY, CardAvailability::AFTER_CHECK], true)) {
            throw new RuntimeException("Unknown card rule [{$card}].");
        }

        $modules = resolve(ModuleManager::class);

        if (! $modules->isEnabled(KartuServiceProvider::KEY)) {
            $modules->enable(KartuServiceProvider::KEY);
        }

        $settings = resolve(SchoolSettings::class);
        $settings->set('card.available_when', $card);
        $settings->set('status_page.corrections_enabled', true);

        $cache = Cache::store();

        foreach ([ApplicantLimits::SIGN_IN, ApplicantLimits::LINK, ApplicantLimits::NEW_LINK] as $name) {
            foreach (['127.0.0.1', '::1'] as $ip) {
                $key = md5($name.$ip);
                $cache->forget($key);
                $cache->forget($key.':timer');
            }
        }

        return ['kartu' => $modules->isEnabled(KartuServiceProvider::KEY), 'card' => $card];
    }
}
