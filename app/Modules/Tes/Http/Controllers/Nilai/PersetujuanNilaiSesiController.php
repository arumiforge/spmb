<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Nilai;

use App\Models\User;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Participants\ParticipantFilters;
use App\Modules\Tes\Participants\ParticipantQuery;
use App\Modules\Tes\Scores\ScoreApproval;
use App\Modules\Tes\Support\Input;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Approval of the values of one session (`/admin/tes/nilai/persetujuan/sesi/{testSession}`, permission `nilai.setujui`;
 * D-123, D-155, D-271). The rules are in ScoreApproval; here only values and applicants seated in this session are let
 * through. A refused reason or note shows at its field, everything else as an error toast.
 */
final readonly class PersetujuanNilaiSesiController
{
    private const string RESULTS = 'results';

    public function __construct(private ScoreApproval $approval) {}

    public function show(Request $request, TestSession $testSession, PersetujuanNilaiSesiPresenter $presenter): Response
    {
        return Inertia::render('Tes/NilaiPersetujuanSesi', $presenter->props($testSession, $this->staff($request)));
    }

    public function approve(Request $request, TestSession $testSession): RedirectResponse
    {
        return $this->attempt($testSession, function () use ($request, $testSession): string {
            $count = $this->approval->approve($this->resultIds($request, $testSession), $this->staff($request)->id);

            return Copy::get('NilaiPersetujuan.approved', ['count' => $count]);
        });
    }

    public function publish(Request $request, TestSession $testSession): RedirectResponse
    {
        return $this->attempt($testSession, function () use ($request, $testSession): string {
            $count = $this->approval->publish($this->resultIds($request, $testSession), $this->staff($request)->id);

            return Copy::get('NilaiPersetujuan.published', ['count' => $count]);
        });
    }

    public function reopen(Request $request, TestSession $testSession): RedirectResponse
    {
        return $this->attempt($testSession, function () use ($request, $testSession): string {
            $count = $this->approval->reopen(
                $this->resultIds($request, $testSession),
                Input::string($request->input('reason')),
                $this->staff($request)->id,
            );

            return Copy::get('NilaiPersetujuan.reopened', ['count' => $count]);
        });
    }

    public function recommend(Request $request, TestSession $testSession): RedirectResponse
    {
        return $this->attempt($testSession, function () use ($request, $testSession): string {
            $id = $this->id($request->input('registration'));
            $seat = $id === null ? null : $this->seats($testSession)->firstWhere('registration_id', $id);
            $registration = $seat?->registration;

            if (! $registration instanceof Registration) {
                $this->refuse('notSeated');
            }

            $input = $request->input('recommendation');

            // Only an empty text removes the note, never a missing or unreadable field.
            if (! $request->has('recommendation') || ($input !== null && ! is_string($input))) {
                $this->refuse('noteUnreadable');
            }

            $text = $input ?? '';
            $changed = $this->approval->recommend($registration, $text);
            $key = match (true) {
                ! $changed => 'noteUnchanged',
                trim($text) === '' => 'noteRemoved',
                default => 'noteSaved',
            };

            return Copy::get('NilaiPersetujuan.'.$key, ['name' => $registration->student->full_name]);
        });
    }

    /**
     * Runs one change and returns to the session with a toast, or with the error at the field of the open dialog.
     *
     * @param  Closure(): string  $change  returns the success text
     */
    private function attempt(TestSession $session, Closure $change): RedirectResponse
    {
        $back = redirect(route('tes.nilai.persetujuan.sesi', $session, absolute: false));

        try {
            Inertia::flash('success', $change());
        } catch (ValidationException $exception) {
            if (! $exception->validator->errors()->has(self::RESULTS)) {
                return $back->withErrors($exception->errors());
            }

            Inertia::flash('error', $exception->validator->errors()->first(self::RESULTS));
        }

        return $back;
    }

    /**
     * The chosen result ids, all of applicants seated in this session.
     *
     * @return list<int>
     *
     * @throws ValidationException
     */
    private function resultIds(Request $request, TestSession $session): array
    {
        $input = $request->input('results');
        $chosen = [];

        foreach (is_array($input) ? $input : [] as $value) {
            $id = $this->id($value) ?? $this->refuse('notInSession');
            $chosen[$id] = $id;
        }

        if ($chosen === []) {
            return [];
        }

        $registrations = $this->seats($session)->map(static fn (TestAssignment $seat): int => $seat->registration_id)->all();

        $known = [];

        foreach (TestResult::query()->whereIn('registration_id', $registrations)->get(['id']) as $result) {
            $known[$result->id] = $result->id;
        }

        if (array_diff_key($chosen, $known) !== []) {
            $this->refuse('notInSession');
        }

        return array_values($chosen);
    }

    /**
     * Seats of this session, without cancelled and deleted registrations.
     *
     * @return Collection<int, TestAssignment>
     */
    private function seats(TestSession $session): Collection
    {
        return ParticipantQuery::seated($session->academic_year_id, new ParticipantFilters(sessionId: $session->id))
            ->with('registration.student')
            ->get();
    }

    /** A positive whole number as JSON or a form sends it, else null. */
    private function id(mixed $value): ?int
    {
        $id = is_int($value) || is_string($value) ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

        return $id === false ? null : $id;
    }

    private function staff(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * @throws ValidationException
     */
    private function refuse(string $key): never
    {
        throw ValidationException::withMessages([self::RESULTS => Copy::get('NilaiPersetujuan.errors.'.$key)]);
    }
}
