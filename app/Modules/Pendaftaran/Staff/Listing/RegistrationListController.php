<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Listing;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Data Pendaftar (`/admin/pendaftar`, permission `pendaftar.view`, D-250): the registrations of the school with
 * search, filters and sort; on phones each row is a card. The export button shows for `pendaftar.export`.
 */
final readonly class RegistrationListController
{
    public function __construct(private RegistrationTable $table) {}

    public function __invoke(Request $request): Response
    {
        $filters = RegistrationFilters::fromRequest($request);
        $user = $request->user();
        $title = (string) __('PendaftaranStafDaftar.title');

        return Inertia::render('Pendaftaran/Staf/Pendaftar/Index', [
            'registrations' => $this->table->result($request, $filters),
            'options' => $this->table->options($filters),
            'canExport' => $user instanceof User && $user->can('pendaftar.export'),
            'exportUrl' => route('pendaftar.ekspor', absolute: false),
            'title' => $title,
            'description' => (string) __('PendaftaranStafDaftar.description'),
            'breadcrumbs' => [['label' => $title]],
        ]);
    }
}
