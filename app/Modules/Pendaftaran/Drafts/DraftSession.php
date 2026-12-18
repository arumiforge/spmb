<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Drafts;

use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * The applicant's current form draft, found through a random token kept only in the server session (D-241). The
 * draft row stores the token's SHA-256. A draft lives while it is used: every save moves `expires_at` to now plus
 * `registration.applicant_session_minutes`; an expired draft is no longer found and is deleted later by the prune
 * command (after `registration.draft_retention_hours`).
 *
 * Shared seam of R11: the form engine (drafts API), the upload service (draft uploads) and submit all read the
 * draft through this class, never from the session directly.
 */
final readonly class DraftSession
{
    public const string SESSION_KEY = 'pendaftaran.draft_token';

    public const int TOKEN_BYTES = 32;

    public function __construct(private Session $session, private SchoolSettings $settings) {}

    /**
     * The draft of this session, or null when there is none or it has expired.
     */
    public function current(): ?RegistrationDraft
    {
        $token = $this->session->get(self::SESSION_KEY);

        if (! is_string($token) || $token === '') {
            return null;
        }

        return RegistrationDraft::query()
            ->where('token_hash', RegistrationDraft::hashToken($token))
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * Start a new draft for this session (an older one is left to expire).
     *
     * @param  array<string, mixed>  $attributes  academic_year_id and the class choice (wave_id, class_type_id, …)
     */
    public function start(array $attributes): RegistrationDraft
    {
        $token = Str::random(self::TOKEN_BYTES * 2);

        $draft = RegistrationDraft::query()->create([
            ...$attributes,
            'token_hash' => RegistrationDraft::hashToken($token),
            'expires_at' => $this->expiresAt(),
        ]);

        $this->session->put(self::SESSION_KEY, $token);
        $this->session->migrate(true);

        return $draft;
    }

    /**
     * Keep the draft alive after the applicant saved something.
     */
    public function touch(RegistrationDraft $draft): void
    {
        $draft->forceFill(['expires_at' => $this->expiresAt()])->save();
    }

    /**
     * Drop the draft from this session (after submit, or when the applicant starts over).
     */
    public function forget(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    public function minutes(): int
    {
        $minutes = $this->settings->get('registration.applicant_session_minutes', 30);

        return is_int($minutes) ? $minutes : 30;
    }

    private function expiresAt(): Carbon
    {
        return now()->addMinutes($this->minutes());
    }
}
