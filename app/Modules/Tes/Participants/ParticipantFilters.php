<?php

declare(strict_types=1);

namespace App\Modules\Tes\Participants;

use App\Modules\Tes\Enums\AssignmentStatus;
use Illuminate\Http\Request;

/**
 * The filters of "Peserta Tes", read from the query string: `cari` (name or registration number), `sesi`, `tanggal`,
 * `ruang`, `gelombang`, `kelas`, `status` (seat status) and `jadwal=belum` (applicants without a seat instead).
 * Unreadable values are dropped, so a filter never fails. The seat filters (session, date, room, status) mean nothing
 * for applicants without a seat and are dropped there.
 */
final readonly class ParticipantFilters
{
    /** `jadwal` value that lists the applicants still without a seat. */
    public const string WAITING = 'belum';

    private const int SEARCH_MAX = 100;

    public function __construct(
        public string $search = '',
        public bool $waiting = false,
        public ?int $sessionId = null,
        public ?string $date = null,
        public ?int $roomId = null,
        public ?int $waveId = null,
        public ?int $classTypeId = null,
        public ?AssignmentStatus $status = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $waiting = self::text($request, 'jadwal') === self::WAITING;

        return new self(
            search: mb_substr(self::text($request, 'cari'), 0, self::SEARCH_MAX),
            waiting: $waiting,
            sessionId: $waiting ? null : self::id($request, 'sesi'),
            date: $waiting ? null : self::date($request, 'tanggal'),
            roomId: $waiting ? null : self::id($request, 'ruang'),
            waveId: self::id($request, 'gelombang'),
            classTypeId: self::id($request, 'kelas'),
            status: $waiting ? null : AssignmentStatus::tryFrom(self::text($request, 'status')),
        );
    }

    /** Whether the list is narrowed (the choice with or without a seat is not a filter). */
    public function isNarrowed(): bool
    {
        return array_filter($this->toArray(), static fn (string $value): bool => $value !== '') !== [];
    }

    /**
     * The filters as the form shows them; an empty string means "all".
     *
     * @return array{search: string, session: string, date: string, room: string, wave: string, classType: string, status: string}
     */
    public function toArray(): array
    {
        return [
            'search' => $this->search,
            'session' => (string) $this->sessionId,
            'date' => (string) $this->date,
            'room' => (string) $this->roomId,
            'wave' => (string) $this->waveId,
            'classType' => (string) $this->classTypeId,
            'status' => $this->status->value ?? '',
        ];
    }

    private static function text(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }

    private static function id(Request $request, string $key): ?int
    {
        $value = self::text($request, $key);

        return preg_match('/^[1-9]\d{0,9}$/', $value) === 1 ? (int) $value : null;
    }

    private static function date(Request $request, string $key): ?string
    {
        $value = self::text($request, $key);

        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $part) === 1
            && checkdate((int) $part[2], (int) $part[3], (int) $part[1]) ? $value : null;
    }
}
