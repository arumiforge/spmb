<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Services;

use CodeIgniter\I18n\Time;
use DateTimeImmutable;
use Modules\Pengumuman\Models\AnnouncementModel;
use Modules\Situs\Libraries\AnswerRenderer;

/**
 * Shared bits of the announcement pages (overhaul stage 13): the state shown to staff (draft, scheduled, live —
 * worked out from status AND publish_at at the time of the request, never from the stored status alone), the
 * publish time label, the safe HTML of a body, a plain-text excerpt and the datetime-local form values.
 */
final class AnnouncementPresenter
{
    public const DRAFT     = 'draft';
    public const SCHEDULED = 'scheduled';
    public const LIVE      = 'live';

    /**
     * Code of the `announcement` group of Status.php (and resources/js/components/spmb/status.ts) per state.
     */
    public const STATUS_CODE = [
        self::DRAFT     => AnnouncementModel::DRAFT,
        self::SCHEDULED => AnnouncementModel::APPROVED,
        self::LIVE      => AnnouncementModel::PUBLISHED,
    ];

    /**
     * Draft, scheduled (approved, publish time still ahead) or live (visible on the website now).
     *
     * @param array<string, mixed> $row
     *
     * @return 'draft'|'live'|'scheduled'
     */
    public static function state(array $row, ?string $now = null): string
    {
        if (($row['status'] ?? null) === AnnouncementModel::DRAFT) {
            return self::DRAFT;
        }

        return AnnouncementModel::isVisible($row, $now) ? self::LIVE : self::SCHEDULED;
    }

    /**
     * "Terjadwal 5 Januari 2027, 08.00 WIB", "Tayang sejak …", "Usulan: …" for a draft with a proposed time, or
     * "Belum diatur".
     *
     * @param array<string, mixed> $row
     */
    public static function publishLabel(array $row, ?string $now = null): string
    {
        $publishAt = (string) ($row['publish_at'] ?? '');

        if ($publishAt === '') {
            return lang('Pengumuman.noPublishTime');
        }

        $when = tanggal_indo($publishAt, true);

        return match (self::state($row, $now)) {
            self::DRAFT     => lang('Pengumuman.proposedAt', [$when]),
            self::SCHEDULED => lang('Pengumuman.scheduledAt', [$when]),
            default         => lang('Pengumuman.liveSince', [$when]),
        };
    }

    /**
     * The body (Markdown) as safe HTML: raw HTML stripped, unsafe links dropped, single line breaks kept.
     */
    public static function html(string $markdown): string
    {
        static $renderer = null;
        $renderer ??= new AnswerRenderer(true);

        return $renderer->render($markdown);
    }

    /**
     * One line of plain text from a Markdown body, at most $length characters.
     */
    public static function excerpt(string $markdown, int $length = 200): string
    {
        // A list reads as one sentence: "Bawa: - KK - Akta" becomes "Bawa: KK, Akta."
        $text = (string) preg_replace_callback(
            '/(?:^[ \t]*[-+*][ \t]+.*(?:\R|$))+/m',
            static fn (array $list): string => implode(', ', array_map(
                static fn (string $item): string => rtrim((string) preg_replace('/^\s*[-+*]\s+/', '', $item), " \t.,;"),
                preg_split('/\R/', trim($list[0])) ?: [],
            )) . ".\n",
            strip_tags($markdown),
        );
        $text = trim((string) preg_replace(['/\[([^\]]*)\]\([^)]*\)/', '/[*_`#>|]+/', '/\s+/u'], ['$1', '', ' '], $text));

        return mb_strlen($text) > $length ? rtrim(mb_substr($text, 0, $length - 1)) . '…' : $text;
    }

    /**
     * A stored datetime as the value of an <input type="datetime-local"> ("2027-01-05T08:00"), '' when empty.
     */
    public static function toInput(?string $datetime): string
    {
        return $datetime === null || $datetime === '' ? '' : str_replace(' ', 'T', substr($datetime, 0, 16));
    }

    /**
     * A posted datetime-local value ("2027-01-05T08:00", seconds optional) as "Y-m-d H:i:s"; null when it is not a
     * real date and time.
     */
    public static function fromInput(string $value): ?string
    {
        $value = str_replace('T', ' ', trim($value));

        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value);

            if ($date !== false && $date->format($format) === $value) {
                return $date->format('Y-m-d H:i:00');
            }
        }

        return null;
    }

    /**
     * Now as "Y-m-d H:i:s" (the app clock, WIB).
     */
    public static function now(): string
    {
        return Time::now()->toDateTimeString();
    }
}
