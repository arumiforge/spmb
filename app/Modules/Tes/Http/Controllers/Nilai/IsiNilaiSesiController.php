<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Nilai;

use App\Models\User;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Scores\ScoreEntry;
use App\Modules\Tes\Support\Input;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The score sheet of one session (`/admin/tes/nilai/sesi/{testSession}`, permission `nilai.input`; D-123, D-155) and
 * the versions of one value. The rules are in ScoreEntry: a wrong value refuses the whole save and comes back on its
 * box, while the page keeps what staff typed.
 */
final readonly class IsiNilaiSesiController
{
    public function show(TestSession $testSession, IsiNilaiSesiPresenter $presenter): Response
    {
        return Inertia::render('Tes/NilaiSesi', $presenter->props($testSession));
    }

    public function save(Request $request, TestSession $testSession, ScoreEntry $entry): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $rows = $request->input('rows');
        $back = to_route('tes.nilai.sesi', $testSession);

        try {
            $saved = $entry->save($testSession, is_array($rows) ? $rows : [], $user->id);
        } catch (ValidationException $exception) {
            $errors = $exception->validator->errors();
            $sheet = $errors->first('rows');
            Inertia::flash('error', $sheet === '' ? Copy::get('NilaiIsi.saveFailed') : $sheet);

            return $back->withErrors($errors);
        }

        Inertia::flash('success', match (true) {
            $saved->values > 0 => Copy::get('NilaiIsi.savedDrafts', ['n' => $saved->values]),
            $saved->notes > 0 => Copy::get('NilaiIsi.savedNotes'),
            default => Copy::get('NilaiIsi.savedNothing'),
        });

        return $back;
    }

    /** Newest first; never kept by the browser or a proxy. */
    public function history(TestResult $testResult, IsiNilaiSesiPresenter $presenter): JsonResponse
    {
        abort_unless($testResult->registration()->whereNot('status', RegistrationStatus::Cancelled)->exists(), 404);

        return response()->json(
            ['versions' => $presenter->versions($testResult)],
            headers: ['Cache-Control' => 'private, no-store'],
        );
    }
}
