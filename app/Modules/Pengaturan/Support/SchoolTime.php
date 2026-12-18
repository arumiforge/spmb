<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Support;

use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\SettingsCatalogue;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Times entered and shown in the current school's time zone (setting `school.timezone`, D-169), stored as UTC
 * instants. Staff type school-local times as `Y-m-d H:i` (or `Y-m-d\TH:i` from a datetime input); a Carbon value is
 * an instant and kept as it is.
 */
final readonly class SchoolTime
{
    /** Format of a local time in forms (`<input type="datetime-local">`). */
    public const string INPUT_FORMAT = 'Y-m-d\TH:i';

    /** Format of a local time in presets and `setup.json`. */
    public const string TEXT_FORMAT = 'Y-m-d H:i';

    private const string PATTERN = '/\A(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})\z/';

    public function __construct(private SchoolSettings $settings) {}

    /** The school's time zone, one of SettingsCatalogue::TIMEZONES (Asia/Jakarta when unset). */
    public function zone(): string
    {
        $zone = $this->settings->get('school.timezone');

        return is_string($zone) && in_array($zone, SettingsCatalogue::TIMEZONES, true) ? $zone : 'Asia/Jakarta';
    }

    /** True when the value is a local `Y-m-d H:i` / `Y-m-d\TH:i` time that exists, or a date-time object. */
    public function isValid(mixed $value): bool
    {
        if ($value instanceof DateTimeInterface) {
            return true;
        }

        if (! is_string($value) || preg_match(self::PATTERN, trim($value), $match) !== 1) {
            return false;
        }

        $parsed = CarbonImmutable::createFromFormat('!Y-m-d H:i', $match[1].' '.$match[2], $this->zone());

        return $parsed instanceof CarbonImmutable && $parsed->format(self::TEXT_FORMAT) === $match[1].' '.$match[2];
    }

    /**
     * The UTC instant of a school-local time, or of a date-time object.
     *
     * @throws InvalidArgumentException when the value is not a valid time
     */
    public function toUtc(mixed $value): CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->utc();
        }

        if (! $this->isValid($value)) {
            throw new InvalidArgumentException('Not a school-local time (Y-m-d H:i).');
        }

        /** @var string $value */
        $text = str_replace('T', ' ', trim($value));
        $parsed = CarbonImmutable::createFromFormat('!Y-m-d H:i', $text, $this->zone());

        if (! $parsed instanceof CarbonImmutable) {
            throw new InvalidArgumentException('Not a school-local time (Y-m-d H:i).');
        }

        return $parsed->utc();
    }

    /** Like toUtc(), NULL for an empty value. */
    public function toUtcOrNull(mixed $value): ?CarbonImmutable
    {
        return $value === null || $value === '' ? null : $this->toUtc($value);
    }

    /** An instant in the school's zone, in `$format` (default: for a datetime input); NULL stays NULL. */
    public function local(?CarbonInterface $instant, string $format = self::INPUT_FORMAT): ?string
    {
        return $instant?->toImmutable()->setTimezone($this->zone())->format($format);
    }
}
