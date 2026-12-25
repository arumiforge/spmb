<?php

declare(strict_types=1);

namespace App\Modules\Tes\Attendance;

use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Kartu\Models\CardToken;
use App\Modules\Kartu\Providers\KartuServiceProvider;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Participants\ParticipantFilters;
use App\Modules\Tes\Participants\ParticipantQuery;
use App\Platform\Modules\ModuleManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds the applicant behind a scanned card or a typed registration number, and in the search over all sessions also
 * behind a name (D-061, D-151). Read-only: nothing is recorded. Looks at registration numbers, names and card codes,
 * never at an identity number, and never repeats a card code in a message. Holds no state (Octane).
 */
final readonly class AttendeeLookup
{
    public const int LIMIT = 10;

    private const int MAX_INPUT = 300;

    /** From this many characters on, a number matches anywhere; shorter ones match its last digits. */
    private const int NUMBER_ANYWHERE = 4;

    private const int NAME_MIN = 3;

    public function __construct(private CardTokenService $cards, private ModuleManager $modules, private SchoolTime $time) {}

    /** A scanned card or typed number at one session: matches in that session first, then the rest of its year. */
    public function atSession(string $input, TestSession $session): Lookup
    {
        $input = trim($input);

        if ($input === '') {
            return $this->refused('codeRequired');
        }

        return $this->byCard($input, $session->academic_year_id)
            ?? $this->byNumber($input, $session->academic_year_id, $session->id)
            ?? $this->refused('scanNotFound');
    }

    /** The search above the session list: card, number or part of a name, among applicants with a seat. */
    public function inYear(string $input, int $academicYearId): Lookup
    {
        $input = trim($input);

        if ($input === '') {
            return $this->refused('findRequired');
        }

        $found = $this->byCard($input, $academicYearId) ?? $this->byNumber($input, $academicYearId);

        if (! $found instanceof Lookup) {
            if (mb_strlen($input) < self::NAME_MIN) {
                return $this->refused('findShort');
            }

            $found = $this->byName($input, $academicYearId) ?? $this->refused('findNone');
        }

        if ($found->refusal !== null) {
            return $found;
        }

        $seated = array_values(array_filter($found->matches, static fn (Registration $match): bool => self::seat($match) instanceof TestAssignment));

        if ($seated === []) {
            return count($found->matches) === 1
                ? $this->refused('scanUnscheduled', ['name' => $found->matches[0]->student->full_name])
                : $this->refused('findUnscheduled');
        }

        return new Lookup($seated, more: $found->more);
    }

    /** The seat loaded with a match, or null. */
    public static function seat(Registration $registration): ?TestAssignment
    {
        $seat = $registration->relationLoaded('testSeat') ? $registration->getRelation('testSeat') : null;

        return $seat instanceof TestAssignment ? $seat : null;
    }

    /** Null when the input is not a card, so the caller goes on with the registration number. */
    private function byCard(string $input, int $academicYearId): ?Lookup
    {
        $isUrl = preg_match('#/kartu/([^/?\#\s]+)/?(?:[?\#].*)?$#', $input, $parts) === 1;
        $code = $isUrl ? $parts[1] : $input;

        if (mb_strlen($input) > self::MAX_INPUT || (! $isUrl && preg_match(CardTokenService::PATTERN, $code) !== 1)) {
            return null;
        }

        $card = $this->modules->isEnabled(KartuServiceProvider::KEY) ? $this->cards->resolve($code) : null;

        if (! $card instanceof CardToken) {
            // A long registration number may look like a card code; a card address never is a number.
            return $isUrl || ! $this->numberExists($input) ? $this->refused('scanInvalid') : null;
        }

        return $this->single($card->registration, $academicYearId);
    }

    /** Null when no number matches. */
    private function byNumber(string $input, int $academicYearId, ?int $sessionId = null): ?Lookup
    {
        if (mb_strlen($input) > self::MAX_INPUT) {
            return null;
        }

        $exact = Registration::query()->withTrashed()
            ->whereRaw('lower(registration_number) = ?', [mb_strtolower($input)])
            ->first();

        if ($exact instanceof Registration) {
            return $exact->trashed() ? $this->refused('scanDeleted') : $this->single($exact, $academicYearId);
        }

        $compact = (string) preg_replace('/[\s-]+/', '', mb_strtolower($input));
        $short = mb_strlen($compact) < self::NUMBER_ANYWHERE;

        if ($compact === '' || ($short && ! ctype_digit($compact))) {
            return null;
        }

        $matching = static fn (): Builder => Registration::query()
            ->where('academic_year_id', $academicYearId)
            ->whereNot('status', RegistrationStatus::Cancelled)
            ->whereRaw(
                "regexp_replace(lower(registration_number), '[\\s-]+', '', 'g') like ?",
                ['%'.addcslashes($compact, '%_\\').($short ? '' : '%')],
            )
            ->orderBy('registration_number')
            ->limit(self::LIMIT + 1);

        $here = $sessionId === null ? new Collection : $matching()
            ->whereIn('id', TestAssignment::query()->select('registration_id')->where('session_id', $sessionId))
            ->get();
        $matches = $here->isNotEmpty() ? $here : $matching()->get();

        return $matches->isEmpty() ? null : $this->several($matches);
    }

    /** Seated applicants by name: today's sessions first, then by date and time. */
    private function byName(string $input, int $academicYearId): ?Lookup
    {
        $filters = new ParticipantFilters(search: mb_substr($input, 0, 100));
        $today = now($this->time->zone())->toDateString();
        $ids = ParticipantQuery::seated($academicYearId, $filters)
            ->reorder()
            ->orderByRaw('(test_sessions.test_date = ?) desc', [$today])
            ->oldest('test_sessions.test_date')
            ->oldest('test_sessions.starts_at')
            ->orderBy('students.full_name')
            ->limit(self::LIMIT + 1)
            ->pluck('test_assignments.registration_id');

        if ($ids->isEmpty()) {
            return null;
        }

        $order = $ids->flip();

        return $this->several(Registration::query()->whereKey($ids)->get()
            ->sortBy(static fn (Registration $match): int => (int) $order[$match->id])->values());
    }

    private function single(Registration $registration, int $academicYearId): Lookup
    {
        if ($registration->status === RegistrationStatus::Cancelled) {
            return $this->refused('scanCancelled', ['name' => $registration->student->full_name]);
        }

        if ($registration->academic_year_id !== $academicYearId) {
            return $this->refused('scanOtherYear');
        }

        return $this->several(new Collection([$registration]));
    }

    /**
     * @param  Collection<int, Registration>  $matches
     */
    private function several(Collection $matches): Lookup
    {
        $shown = $matches->take(self::LIMIT)->loadMissing('student');
        $seats = TestAssignment::query()->with('session.room')
            ->whereIn('registration_id', $shown->modelKeys())->get()->keyBy('registration_id');
        $shown->each(static fn (Registration $match) => $match->setRelation('testSeat', $seats->get($match->id)));

        return new Lookup(array_values($shown->all()), more: $matches->count() > self::LIMIT);
    }

    private function numberExists(string $input): bool
    {
        return Registration::query()->withTrashed()
            ->whereRaw('lower(registration_number) = ?', [mb_strtolower($input)])->exists();
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function refused(string $key, array $replace = []): Lookup
    {
        return new Lookup(refusal: Copy::get('TesKehadiran.errors.'.$key, $replace));
    }
}
