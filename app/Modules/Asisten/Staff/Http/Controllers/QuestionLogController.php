<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Staff\Http\Controllers;

use App\Models\User;
use App\Modules\Asisten\Staff\Support\QuestionLog;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** What visitors asked Tanya Asisten, and what is still missing in Tanya Jawab (D-110). */
final readonly class QuestionLogController
{
    public function __construct(private SchoolSettings $settings, private ModuleManager $modules) {}

    public function __invoke(Request $request, QuestionLog $log): Response
    {
        $title = Copy::get('AsistenAdmin.log.title');
        $user = $request->user();

        return Inertia::render('Asisten/Pertanyaan', [
            'title' => $title,
            'description' => Copy::get('AsistenAdmin.log.description'),
            'breadcrumbs' => [['label' => Copy::get('AsistenAdmin.title'), 'url' => route('asisten', absolute: false)], ['label' => $title]],
            // Tanya Jawab belongs to Situs, with its own permission.
            'abilities' => ['qna' => $user instanceof User && $user->can('situs.kelola') && $this->modules->isEnabled('situs')],
            'range' => $log->range,
            'ranges' => QuestionLog::RANGES,
            'top' => $log->top,
            'retentionDays' => $this->settings->get('asisten.retention_days'),
            'recorded' => $log->hasRecords(),
            'totals' => $log->totals(),
            'mostAsked' => $log->mostAsked(),
            'questions' => $log->newest(),
        ]);
    }
}
