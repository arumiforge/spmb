<?php

declare(strict_types=1);

namespace App\Modules\Riwayat\Http\Controllers;

use App\Modules\Riwayat\Support\AuditTable;
use App\Modules\Riwayat\Support\ListRequest;
use App\Modules\Riwayat\Support\Text;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * GET /admin/riwayat (`audit.view`, D-152): every recorded change of the school. `?catatan=<id>` opens one entry in a
 * side sheet, so an entry has its own address without a second page.
 */
final readonly class RiwayatController
{
    public function __construct(private AuditTable $table, private SchoolSettings $settings, private Text $text) {}

    public function __invoke(Request $request): Response
    {
        $title = Text::line('changes.title');
        $list = new ListRequest($request, $this->settings, $this->text->zone());
        $opened = ListRequest::id($request->string('catatan')->toString());
        $seesApplicants = $request->user()?->can('pendaftar.view') === true;

        return Inertia::render('Riwayat/Index', [
            'entries' => fn (): array => $this->table->page($list),
            'options' => fn (): array => $this->table->options(),
            'opened' => fn (): ?array => $opened === null ? null : $this->table->entry($opened, $seesApplicants),
            'title' => $title,
            'description' => Text::line('changes.description'),
            'breadcrumbs' => [['label' => $title]],
        ]);
    }
}
