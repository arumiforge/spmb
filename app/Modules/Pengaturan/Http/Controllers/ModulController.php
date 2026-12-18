<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\Copy;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleRegistry;
use App\Platform\Plans\Exceptions\PlanLimitExceeded;
use App\Platform\Plans\PlanLimits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Fitur" (`/pengaturan/modul`, permission `sistem.modul`, D-224): turns the school's optional modules on or off
 * within its plan. Core modules are always on; a module outside the plan is shown but cannot be turned on.
 * ModuleManager records every switch in the audit log (`school.modules`).
 */
final readonly class ModulController
{
    public function __construct(private ModuleRegistry $registry, private ModuleManager $modules, private PlanLimits $plans) {}

    public function show(): Response
    {
        $title = Copy::get('PengaturanSistem.modules.title');
        $enabled = $this->modules->enabled();

        $modules = array_map(fn (string $key): array => [
            'key' => $key,
            'label' => $this->registry->label($key),
            'core' => $this->registry->isCore($key),
            'allowed' => $this->registry->isCore($key) || $this->plans->allowsModule($key),
            'enabled' => in_array($key, $enabled, true),
            'url' => route('pengaturan.modul.update', ['module' => $key], false),
        ], $this->registry->keys());

        usort($modules, static fn (array $a, array $b): int => [$b['core'], $a['label']] <=> [$a['core'], $b['label']]);

        return Inertia::render('Pengaturan/Modul', [
            'title' => $title,
            'description' => Copy::get('PengaturanSistem.modules.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'modules' => $modules,
        ]);
    }

    public function update(Request $request, string $module): RedirectResponse
    {
        abort_unless(in_array($module, $this->registry->keys(), true), 404);

        $request->validate(['enabled' => ['required', 'boolean']]);
        $label = $this->registry->label($module);

        if ($this->registry->isCore($module)) {
            Inertia::flash('error', Copy::get('PengaturanSistem.modules.core', ['name' => $label]));

            return to_route('pengaturan.modul');
        }

        try {
            if ($request->boolean('enabled')) {
                $this->modules->enable($module);
                Inertia::flash('success', Copy::get('PengaturanSistem.modules.enabled', ['name' => $label]));
            } else {
                $this->modules->disable($module);
                Inertia::flash('success', Copy::get('PengaturanSistem.modules.disabled', ['name' => $label]));
            }
        } catch (PlanLimitExceeded) {
            Inertia::flash('error', Copy::get('PengaturanSistem.modules.notInPlan', ['name' => $label]));
        }

        return to_route('pengaturan.modul');
    }
}
