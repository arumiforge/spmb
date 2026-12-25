<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Kehadiran;

use App\Models\User;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Tes\Attendance\AttendeeLookup;
use App\Modules\Tes\Attendance\CardPhoto;
use App\Modules\Tes\Enums\AssignmentStatus;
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
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Attendance at one session (`/admin/tes/kehadiran/sesi/{testSession}`, permission `tes.kehadiran`; D-061, D-151,
 * D-268). A scan or typed number only shows who it is (`?peserta=<registration id>`); each mark is its own request. The
 * rules are in SeatService and StaffSeatChanges; a refusal comes back as an error toast. Card codes are never kept,
 * logged or sent back.
 */
final readonly class KehadiranSesiController
{
    public function __construct(private SeatService $seats, private StaffSeatChanges $changes) {}

    public function show(Request $request, TestSession $testSession, KehadiranSesiPresenter $presenter): Response
    {
        return Inertia::render('Tes/KehadiranSesi', $presenter->props(
            $testSession,
            Input::intOrNull($request->query('peserta')),
            $this->staff($request),
        ));
    }

    public function scan(Request $request, TestSession $testSession, AttendeeLookup $lookup): RedirectResponse
    {
        $found = $lookup->atSession(Input::string($request->input('kode')), $testSession);

        if ($found->refusal !== null) {
            // Without the input: a card code must not stay in the session.
            return $this->back($testSession)->withErrors(['kode' => $found->refusal]);
        }

        if (count($found->matches) === 1) {
            return $this->back($testSession, $found->matches[0]->id);
        }

        Inertia::flash('found', [
            'more' => $found->more,
            'rows' => array_map(static function (Registration $match) use ($testSession): array {
                $seat = AttendeeLookup::seat($match);

                return [
                    'id' => $match->id,
                    'number' => $match->registration_number,
                    'name' => $match->student->full_name,
                    'note' => match (true) {
                        ! $seat instanceof TestAssignment => Copy::get('TesKehadiran.noSeatYet'),
                        $seat->session_id === $testSession->id => Copy::get('TesKehadiran.inThisSession'),
                        default => self::sessionLabel($seat->session),
                    },
                    'url' => route('tes.kehadiran.sesi', ['testSession' => $testSession->id, 'peserta' => $match->id], absolute: false),
                ];
            }, $found->matches),
        ]);

        return $this->back($testSession);
    }

    /** The card photo, for comparing the face at the door; never kept by the browser or a proxy. */
    public function photo(TestSession $testSession, Registration $registration, CardPhoto $photos, UploadService $uploads): StreamedResponse
    {
        abort_if($registration->status === RegistrationStatus::Cancelled, 404);
        abort_unless($registration->academic_year_id === $testSession->academic_year_id, 404);
        $version = $photos->of($registration);
        abort_unless($version instanceof StudentDocumentVersion, 404);
        $disk = $uploads->disk();
        abort_unless($disk->exists($version->file_path), 404);

        return $disk->response($version->file_path, 'foto-'.$registration->id, [
            'Content-Type' => $version->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function record(Request $request, TestSession $testSession): RedirectResponse
    {
        $registration = $this->registration($request);
        $status = AssignmentStatus::tryFrom(Input::string($request->input('status')));

        return $this->attempt($testSession, $request->boolean('panel') ? $registration?->id : null, function () use ($request, $testSession, $registration, $status): string {
            if (! $status instanceof AssignmentStatus || $status === AssignmentStatus::Rescheduled) {
                $this->refuse('TesKehadiran.errors.badStatus');
            }

            $registration ?? $this->refuse('TesKursi.errors.registrationMissing');
            $changed = $this->seats->record($registration, $status, $this->staff($request)->id, $testSession);

            return Copy::get($changed ? 'TesKehadiran.recorded.'.$status->value : 'TesKehadiran.unchanged', ['name' => $registration->student->full_name]);
        });
    }

    public function remaining(Request $request, TestSession $testSession): RedirectResponse
    {
        return $this->attempt($testSession, null, function () use ($request, $testSession): string {
            $count = $this->seats->markRemainingAbsent($testSession, $this->staff($request)->id);

            return $count === 0
                ? Copy::get('TesKehadiran.allAbsentNone')
                : Copy::get('TesKehadiran.allAbsentDone', ['count' => $count]);
        });
    }

    public function move(Request $request, TestSession $testSession): RedirectResponse
    {
        $registration = $this->registration($request);

        return $this->attempt($testSession, $registration?->id, function () use ($request, $testSession, $registration): string {
            $registration ?? $this->refuse('TesKursi.errors.registrationMissing');
            $this->changes->arrive($registration, $testSession->id, $this->staff($request), $request->boolean('allow_full'));

            return Copy::get('TesKehadiran.moveDone', ['name' => $registration->student->full_name]);
        });
    }

    /** `Rabu, 10 Maret 2027, 08:00–10:00 · Ruang 1` */
    public static function sessionLabel(TestSession $session): string
    {
        return DayLabel::of($session->test_date).', '.$session->starts_at.'–'.$session->ends_at.' · '.$session->room->name;
    }

    /**
     * Runs one change and returns to the session with a toast, with the applicant still shown when they were.
     *
     * @param  Closure(): string  $change  returns the success text
     */
    private function attempt(TestSession $session, ?int $shown, Closure $change): RedirectResponse
    {
        try {
            Inertia::flash('success', $change());
        } catch (ValidationException $exception) {
            Inertia::flash('error', Input::string(Arr::first(Arr::flatten($exception->errors()))));
        }

        return $this->back($session, $shown);
    }

    private function back(TestSession $session, ?int $shown = null): RedirectResponse
    {
        return redirect(route('tes.kehadiran.sesi', array_filter(['testSession' => $session->id, 'peserta' => $shown]), absolute: false));
    }

    /** Also a deleted one, so SeatService can say what is wrong. */
    private function registration(Request $request): ?Registration
    {
        return Registration::query()->withTrashed()->find(Input::int($request->input('registration')));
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
        throw ValidationException::withMessages([SeatService::ERROR_KEY => Copy::get($key)]);
    }
}
