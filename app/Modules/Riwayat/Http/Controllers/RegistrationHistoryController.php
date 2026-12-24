<?php

declare(strict_types=1);

namespace App\Modules\Riwayat\Http\Controllers;

use App\Modules\Riwayat\Support\HistoryTable;
use App\Modules\Riwayat\Support\ListRequest;
use App\Modules\Riwayat\Support\Text;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * GET /admin/riwayat/pendaftaran (`audit.view`, D-152): what happened to all registrations of the school.
 */
final readonly class RegistrationHistoryController
{
    public function __construct(private HistoryTable $table, private SchoolSettings $settings, private Text $text) {}

    public function __invoke(Request $request): Response
    {
        $title = Text::line('history.title');
        $list = new ListRequest($request, $this->settings, $this->text->zone());
        $seesApplicants = $request->user()?->can('pendaftar.view') === true;

        return Inertia::render('Riwayat/Pendaftaran', [
            'entries' => fn (): array => $this->table->page($list, $seesApplicants),
            'options' => fn (): array => $this->table->options(),
            'title' => $title,
            'description' => Text::line('history.description'),
            'breadcrumbs' => [['label' => $title]],
        ]);
    }
}
