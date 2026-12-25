<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Nilai;

use App\Modules\Tes\Models\TestComponent;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Placeholder of the R15b wave; the page follows in the same pull request. */
final readonly class KomponenNilaiController
{
    public function index(): Response
    {
        return Inertia::render('Tes/NilaiKomponen');
    }

    public function store(): RedirectResponse
    {
        return back();
    }

    public function reorder(): RedirectResponse
    {
        return back();
    }

    public function update(TestComponent $testComponent): RedirectResponse
    {
        return back();
    }

    public function toggle(TestComponent $testComponent): RedirectResponse
    {
        return back();
    }

    public function destroy(TestComponent $testComponent): RedirectResponse
    {
        return back();
    }
}
