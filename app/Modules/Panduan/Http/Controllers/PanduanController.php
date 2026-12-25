<?php

declare(strict_types=1);

namespace App\Modules\Panduan\Http\Controllers;

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use App\Modules\Panduan\Support\GuideChapter;
use App\Modules\Panduan\Support\GuidePart;
use App\Modules\Panduan\Support\StaffGuides;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Staff guides in the dashboard (D-097, D-263): `/admin/panduan` lists the reader's own guides with a search over every
 * guide they may read (`?cari=`), `/admin/panduan/<peran>` shows one role's guide. Another role's guide answers 404
 * (Super Admin reads all).
 */
final class PanduanController
{
    public function index(Request $request, StaffGuides $guides): Response
    {
        $user = $this->user($request);
        $query = trim((string) $request->string('cari'));
        $own = $guides->ownRoles($user);
        $others = array_values(array_filter($guides->readableRoles($user), static fn (SchoolRole $role): bool => ! in_array($role, $own, true)));

        return Inertia::render('Panduan/Index', [
            'title' => StaffGuides::copy('title'),
            'description' => StaffGuides::copy('description'),
            'breadcrumbs' => [['label' => StaffGuides::copy('title')]],
            'own' => array_map($this->card(...), $own),
            'others' => array_map($this->card(...), $others),
            'readsEveryRole' => $guides->readsEveryRole($user),
            'query' => $query,
            'results' => $query === '' ? null : $guides->search($user, $query),
        ]);
    }

    public function show(Request $request, string $peran, StaffGuides $guides): Response
    {
        $user = $this->user($request);
        $role = SchoolRole::tryFrom($peran);

        abort_if(! $role instanceof SchoolRole || ! $guides->canRead($user, $role), 404);

        $page = $guides->page($user, $role);
        $title = StaffGuides::copy('roleTitle', ['role' => $role->label()]);

        return Inertia::render('Panduan/Peran', [
            'title' => $title,
            'description' => $role->description(),
            'breadcrumbs' => [
                ['label' => StaffGuides::copy('title'), 'url' => route('panduan', [], false)],
                ['label' => $role->label()],
            ],
            'role' => ['key' => $role->value, 'label' => $role->label()],
            'intro' => array_map(static fn (GuidePart $part): array => $part->toArray(), $page['intro']),
            'sections' => array_map(static fn (GuideChapter $chapter): array => $chapter->toArray(), $page['chapters']),
        ]);
    }

    /**
     * @return array{key: string, label: string, description: string, url: string}
     */
    private function card(SchoolRole $role): array
    {
        return [
            'key' => $role->value,
            'label' => StaffGuides::copy('roleTitle', ['role' => $role->label()]),
            'description' => $role->description(),
            'url' => route('panduan.peran', ['peran' => $role->value], false),
        ];
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 404);

        return $user;
    }
}
