<?php

declare(strict_types=1);

namespace App\Modules\Pengguna\Http\Controllers;

use App\Auth\Roles\SchoolRole;
use App\Modules\Pengguna\Support\Copy;
use App\Modules\Pengguna\Support\TwoFactorRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Keamanan" (`/pengguna/keamanan`, permission `sistem.keamanan`, D-022, D-207): which roles must use two-step
 * verification. Super Admin always must. Support access (D-167, D-209) has its own page, `dukungan.akses`, which this
 * page links to.
 */
final readonly class SecurityController
{
    public function __construct(private TwoFactorRoles $twoFactorRoles) {}

    public function show(): Response
    {
        $required = $this->twoFactorRoles->required();

        return Inertia::render('Pengguna/Keamanan', [
            'title' => Copy::get('security.title'),
            'description' => Copy::get('security.description'),
            'roles' => array_map(static fn (SchoolRole $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
                'description' => $role->description(),
                'locked' => $role === SchoolRole::SuperAdmin,
            ], SchoolRole::cases()),
            'required' => array_map(static fn (SchoolRole $role): string => $role->value, $required),
            'breadcrumbs' => [['label' => Copy::get('security.title')]],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'required' => ['present', 'array'],
            'required.*' => ['string', Rule::enum(SchoolRole::class)],
        ], attributes: ['required' => Copy::get('security.rolesLabel')]);

        /** @var list<string> $names */
        $names = $validated['required'];
        $this->twoFactorRoles->save(array_values(array_filter(
            SchoolRole::cases(),
            static fn (SchoolRole $role): bool => in_array($role->value, $names, true),
        )));

        Inertia::flash('success', Copy::get('security.saved'));

        return to_route('pengguna.keamanan');
    }
}
