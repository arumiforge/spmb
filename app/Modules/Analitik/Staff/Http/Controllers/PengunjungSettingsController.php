<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Staff\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\SettingsForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Turns the visitor counter in the public footer on or off (`analytics.footer_counter`) through the audited settings
 * store, like the Pengaturan pages. The route asks for `analitik.view` (the setting's catalogue permission) and
 * `situs.kelola`. AnalitikVisitorCounts reads the setting before its cached numbers, so the change shows at once.
 */
final readonly class PengunjungSettingsController
{
    /** Form field => catalogue key. */
    public const array FIELDS = ['footer_counter' => 'analytics.footer_counter'];

    public function __construct(private SettingsForm $form) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $request->validate(['footer_counter' => ['required', 'boolean']]);
        $this->form->save(self::FIELDS, $request->only(array_keys(self::FIELDS)));

        Inertia::flash('success', (string) __('AnalitikAdmin.settings.saved'));

        // Back to the range the person was looking at.
        return back(fallback: route('pengunjung'));
    }
}
