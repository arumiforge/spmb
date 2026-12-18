<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Duplicates;

/**
 * Outcome of DuplicateDetector::find() (D-045, D-243). A possible duplicate never blocks: the caller sets
 * `registrations.possible_duplicate` and, on the public form, shows only the neutral hint of message(), which says
 * nothing about the other record. `$registrationIds` and `$matches` are for staff screens and must never reach an
 * applicant.
 */
final readonly class DuplicateResult
{
    public const string MESSAGE_KEY = 'PendaftaranAturan.duplicate.hint';

    /**
     * @param  list<int>  $registrationIds  matching registrations of the academic year, oldest first
     * @param  list<DuplicateMatch>  $matches  the ways at least one of them matched
     */
    public function __construct(
        public array $registrationIds = [],
        public array $matches = [],
    ) {}

    public function isPossibleDuplicate(): bool
    {
        return $this->registrationIds !== [];
    }

    /** Translation key of the neutral hint, or null without a match. */
    public function messageKey(): ?string
    {
        return $this->isPossibleDuplicate() ? self::MESSAGE_KEY : null;
    }

    /** The neutral hint (points to Cek Status) in the current language, or null without a match. */
    public function message(): ?string
    {
        $key = $this->messageKey();

        return $key === null ? null : (string) __($key);
    }
}
