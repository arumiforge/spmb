<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Nilai;

use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSession;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Placeholder of the R15b wave; the page follows in the same pull request. */
final readonly class IsiNilaiSesiController
{
    public function show(TestSession $testSession): Response
    {
        return Inertia::render('Tes/NilaiSesi');
    }

    public function save(TestSession $testSession): RedirectResponse
    {
        return back();
    }

    public function history(TestResult $testResult): RedirectResponse
    {
        return back();
    }
}
