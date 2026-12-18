<?php

declare(strict_types=1);

namespace App\Central\Settings\Http;

use App\Central\Settings\PlatformSettingsForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Pengaturan platform" (`/pengaturan-platform` on the central hosts, guard `platform`): the `platform.*` settings,
 * one form per group. Secrets are write-only and keys set by the server are read-only (PlatformSettingsForm).
 *
 * The form is injected per action, not in the constructor: Octane keeps controller instances between requests,
 * and the settings store behind the form is scoped to one request.
 */
final readonly class PlatformSettingsController
{
    public const string PATH = '/pengaturan-platform';

    public function index(PlatformSettingsForm $form): Response
    {
        return Inertia::render('Platform/Pengaturan', [
            'title' => __('PlatformPengaturan.title'),
            'description' => __('PlatformPengaturan.description'),
            'groups' => $form->groups(),
        ]);
    }

    public function update(Request $request, PlatformSettingsForm $form, string $group): RedirectResponse
    {
        abort_unless($form->hasGroup($group), 404);

        $values = $request->input('values', []);
        $clear = $request->input('clear', []);

        $changed = $form->save($group, is_array($values) ? $values : [], is_array($clear) ? $clear : []);

        Inertia::flash('success', __($changed > 0 ? 'PlatformPengaturan.flash.saved' : 'PlatformPengaturan.flash.unchanged', [
            'group' => $form->groupTitle($group),
        ]));

        return redirect(self::PATH);
    }
}
