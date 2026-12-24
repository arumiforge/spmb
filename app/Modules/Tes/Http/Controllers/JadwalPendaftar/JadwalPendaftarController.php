<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\JadwalPendaftar;

use App\Models\User;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Seats\SeatService;
use App\Modules\Tes\Seats\StaffSeatChanges;
use App\Modules\Tes\Support\DayLabel;
use App\Modules\Tes\Support\Input;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Jadwal Tes" of one applicant (`/admin/pendaftar/{registration}/tes`, permission `tes.kehadiran`; D-059, D-060,
 * D-061, D-064, D-151): give a first seat, move it to another session or take it away. The rules are in
 * StaffSeatChanges and SeatService. A refusal shows at the session field while that field is still on the page, else
 * as an error toast (the applicant got, lost or used a seat, or was cancelled, in the meantime).
 */
final readonly class JadwalPendaftarController
{
    public const int REASON_MIN = 5;

    public const int REASON_MAX = 255;

    public function __construct(private SeatService $seats, private StaffSeatChanges $changes) {}

    public function show(Request $request, Registration $registration, JadwalPendaftarPresenter $presenter): Response
    {
        return Inertia::render('Tes/JadwalPendaftar', $presenter->props($registration, $this->staff($request)));
    }

    public function assign(Request $request, Registration $registration): RedirectResponse
    {
        return $this->change(
            $registration,
            function () use ($request, $registration): string {
                $input = $this->input($request, withSession: true, reasonRequired: false);
                $seat = $this->changes->assign($registration, $input['session'], $this->staff($request), $input['reason'], $request->boolean('allow_full'));

                return $this->done('assigned', $registration, $seat);
            },
            static fn (?TestAssignment $seat): bool => ! $seat instanceof TestAssignment,
        );
    }

    public function move(Request $request, Registration $registration): RedirectResponse
    {
        return $this->change(
            $registration,
            function () use ($request, $registration): string {
                $input = $this->input($request, withSession: true, reasonRequired: true);
                $seat = $this->changes->move($registration, $input['session'], $this->staff($request), (string) $input['reason'], $request->boolean('allow_full'));

                return $this->done('moved', $registration, $seat);
            },
            static fn (?TestAssignment $seat): bool => $seat?->isMovable() === true,
        );
    }

    public function remove(Request $request, Registration $registration): RedirectResponse
    {
        return $this->change(
            $registration,
            function () use ($request, $registration): string {
                $input = $this->input($request, withSession: false, reasonRequired: true);
                $this->changes->remove($registration, $this->staff($request), (string) $input['reason']);

                return $this->done('removed', $registration);
            },
            static fn (): bool => false,
        );
    }

    /**
     * Runs one change and returns to the page with a toast. `$fieldVisible` says whether the page still shows the
     * session field for the applicant's present seat.
     *
     * @param  Closure(): string  $change  returns the success text
     * @param  Closure(TestAssignment|null): bool  $fieldVisible
     *
     * @throws ValidationException
     */
    private function change(Registration $registration, Closure $change, Closure $fieldVisible): RedirectResponse
    {
        $page = route('tes.jadwal-pendaftar', $registration, absolute: false);

        if ($registration->status === RegistrationStatus::Cancelled) {
            Inertia::flash('error', Copy::get('TesKursi.errors.registrationCancelled'));

            return redirect($page);
        }

        try {
            $success = $change();
        } catch (ValidationException $exception) {
            $refusal = Arr::first(Arr::wrap($exception->errors()[SeatService::ERROR_KEY] ?? []));
            $current = Registration::query()->find($registration->id);
            $visible = $current instanceof Registration
                && $current->status !== RegistrationStatus::Cancelled
                && $fieldVisible($this->seats->seatOf($registration));

            if (is_string($refusal) && ! $visible) {
                Inertia::flash('error', $refusal);

                return redirect($page);
            }

            throw $exception->redirectTo($page);
        }

        Inertia::flash('success', $success);

        return redirect($page);
    }

    /**
     * @return array{session: int, reason: string|null}
     *
     * @throws ValidationException
     */
    private function input(Request $request, bool $withSession, bool $reasonRequired): array
    {
        $reason = $request->input('reason');
        $request->merge(['reason' => is_string($reason) ? trim($reason) : $reason]);

        $data = $request->validate([
            ...($withSession ? [SeatService::ERROR_KEY => ['required', 'integer', 'min:1']] : []),
            'reason' => [$reasonRequired ? 'required' : 'nullable', 'string', 'min:'.self::REASON_MIN, 'max:'.self::REASON_MAX],
        ], [
            'session.*' => Copy::get('TesJadwalPendaftar.errors.sessionRequired'),
            'reason.required' => Copy::get('TesJadwalPendaftar.errors.reasonRequired', ['min' => self::REASON_MIN]),
            'reason.min' => Copy::get('TesJadwalPendaftar.errors.reasonShort', ['min' => self::REASON_MIN]),
            'reason.*' => Copy::get('TesJadwalPendaftar.errors.reasonLong', ['max' => self::REASON_MAX]),
        ]);
        $reason = Input::string($data['reason'] ?? null);

        return ['session' => Input::int($data[SeatService::ERROR_KEY] ?? null), 'reason' => $reason === '' ? null : $reason];
    }

    private function staff(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function done(string $key, Registration $registration, ?TestAssignment $seat = null): string
    {
        $session = $seat?->session;

        return Copy::get('TesJadwalPendaftar.done.'.$key, [
            'name' => $registration->student->full_name,
            'session' => $session instanceof TestSession
                ? DayLabel::of($session->test_date).', '.$session->starts_at.'–'.$session->ends_at
                : '',
        ]);
    }
}
