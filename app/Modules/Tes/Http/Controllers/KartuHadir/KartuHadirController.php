<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\KartuHadir;

use App\Models\User;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Kartu\Models\CardToken;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Seats\SeatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * "Catat Hadir" on a scanned card (`/kartu/{token}`, permission `tes.kehadiran`; D-151, D-268): records the applicant
 * as present in their own session and returns to the card. The rules are in SeatService. A replaced or unknown card is
 * not found. Someone already present or finished stays as they are, so an old page cannot undo "finished".
 */
final readonly class KartuHadirController
{
    public function __construct(private CardTokenService $tokens, private SeatService $seats) {}

    public function __invoke(Request $request, string $token): RedirectResponse
    {
        $card = $this->tokens->resolve($token);
        $user = $request->user('web');
        abort_unless($card instanceof CardToken && $user instanceof User, 404);

        $registration = $card->registration;
        $name = $registration->student->full_name;

        try {
            $earlier = $this->record($registration, $user);
        } catch (ValidationException $exception) {
            $refusal = Arr::first(Arr::wrap($exception->errors()[SeatService::ERROR_KEY] ?? []));

            if (! is_string($refusal)) {
                throw $exception;
            }

            return $this->back($card, 'error', $refusal);
        }

        return $earlier instanceof AssignmentStatus
            ? $this->back($card, 'info', Copy::get('TesKartuHadir.already', ['name' => $name, 'status' => Str::lower($earlier->label())]))
            : $this->back($card, 'success', Copy::get('TesKartuHadir.recorded', ['name' => $name]));
    }

    /**
     * Records the presence; gives the status that was already there when nothing had to change. The registration is
     * locked first, as SeatService does, so the status cannot change between the look and the write.
     *
     * @throws ValidationException
     */
    private function record(Registration $registration, User $user): ?AssignmentStatus
    {
        return DB::connection('tenant')->transaction(function () use ($registration, $user): ?AssignmentStatus {
            Registration::query()->whereKey($registration->id)->lockForUpdate()->first();
            $seat = $this->seats->seatOf($registration);

            if ($seat instanceof TestAssignment && in_array($seat->status, [AssignmentStatus::Present, AssignmentStatus::Finished], true)) {
                return $seat->status;
            }

            $this->seats->record($registration, AssignmentStatus::Present, $user->id);

            return null;
        });
    }

    private function back(CardToken $card, string $kind, string $message): RedirectResponse
    {
        Inertia::flash($kind, $message);

        return redirect(route('kartu.periksa', ['token' => $card->token], absolute: false));
    }
}
