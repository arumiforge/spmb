<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Console\Commands\Testing\BrowserFixture;
use App\Modules\Asisten\Providers\AsistenServiceProvider;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * TESTING ONLY: switches Tanya Asisten on in the school (`--school`): the module and `asisten.widget_enabled`. Only
 * for schools a spec made for itself (`ownTarget`): the button would be in the way of specs on the demo schools. AI
 * answers stay off, so nothing ever calls an AI service. Data (optional): `widget` false switches the button off
 * again. Returns whether the module is on.
 */
final class AsistenSite implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $modules = resolve(ModuleManager::class);

        if (! $modules->isEnabled(AsistenServiceProvider::KEY)) {
            $modules->enable(AsistenServiceProvider::KEY);
        }

        $settings = resolve(SchoolSettings::class);
        $settings->set('asisten.widget_enabled', ($data['widget'] ?? true) === true);
        $settings->set('asisten.ai_enabled', false);

        return ['asisten' => $modules->isEnabled(AsistenServiceProvider::KEY)];
    }
}
