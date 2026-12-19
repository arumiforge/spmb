<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Session;

use App\Central\Models\School;
use App\Modules\Pendaftaran\Models\Registration;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Contracts\Session\Session;

/**
 * The applicant's access to one registration (D-008, D-245): granted by Cek Status (number + date of birth), the
 * private link (`/tautan/{token}`) or a successful submit, kept in the server session only, scoped to one registration
 * of one school, and ended after `registration.applicant_session_minutes` without a request.
 *
 * Shared seam of R12: the Cek Status pages, the status page, corrections, uploads and the card download read the
 * registration through this class, never from the session directly. Resolve it per request (method injection or
 * `resolve()`), never in a constructor: the `school` middleware replaces the session store.
 */
final readonly class ApplicantSession
{
    public const string REGISTRATION_KEY = 'pendaftaran.applicant.registration';

    public const string SCHOOL_KEY = 'pendaftaran.applicant.school';

    public const string SEEN_KEY = 'pendaftaran.applicant.seen_at';

    public function __construct(private Session $session, private SchoolSettings $settings) {}

    /**
     * Give this browser access to `$registration` (replacing any other) under a new session id.
     */
    public function grant(Registration $registration): void
    {
        $this->session->migrate(true);
        $this->session->put([
            self::REGISTRATION_KEY => $this->key($registration->getKey()),
            self::SCHOOL_KEY => $this->schoolKey(),
            self::SEEN_KEY => now()->getTimestamp(),
        ]);
    }

    /**
     * The registration of this session, or null when there is none, it has expired, it belongs to another school or
     * it no longer exists. Does not keep the session alive: call touch() for that.
     */
    public function current(): ?Registration
    {
        $id = $this->registrationId();

        if ($id === null || $this->isExpired() || $this->session->get(self::SCHOOL_KEY) !== $this->schoolKey()) {
            return null;
        }

        return Registration::query()->whereKey($id)->first();
    }

    /**
     * Whether this session held access that has since run out (so the page can say "your time ran out").
     */
    public function expired(): bool
    {
        return $this->registrationId() !== null && ! $this->current() instanceof Registration;
    }

    /**
     * Keep the access alive after a request of the applicant.
     */
    public function touch(): void
    {
        if ($this->registrationId() !== null) {
            $this->session->put(self::SEEN_KEY, now()->getTimestamp());
        }
    }

    /**
     * End the access (sign out) under a new session id.
     */
    public function end(): void
    {
        $this->session->forget([self::REGISTRATION_KEY, self::SCHOOL_KEY, self::SEEN_KEY]);
        $this->session->migrate(true);
    }

    public function minutes(): int
    {
        $minutes = $this->settings->get('registration.applicant_session_minutes', 30);

        return is_int($minutes) ? $minutes : 30;
    }

    private function registrationId(): ?string
    {
        $id = $this->session->get(self::REGISTRATION_KEY);

        return is_string($id) && $id !== '' ? $id : null;
    }

    private function isExpired(): bool
    {
        $seen = $this->session->get(self::SEEN_KEY);

        return ! is_int($seen) || $seen + $this->minutes() * 60 < now()->getTimestamp();
    }

    private function schoolKey(): ?string
    {
        $school = School::current();

        return $school instanceof School ? $this->key($school->getKey()) : null;
    }

    private function key(mixed $key): ?string
    {
        return is_int($key) || is_string($key) ? (string) $key : null;
    }
}
