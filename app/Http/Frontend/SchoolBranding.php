<?php

declare(strict_types=1);

namespace App\Http\Frontend;

use App\Central\Models\School;
use App\Http\Data\SchoolData;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\SettingsCatalogue;
use App\Support\Casts\Translations;

/**
 * The one place that turns the current school into the values every page shows: name, short name, tagline,
 * logo and brand colour (white label, D-165), read from the school settings `school.identity.*` and
 * `school.branding.*` (rewrite plan §5.3). Without a school (central host) the platform name and neutral defaults
 * apply. Built per call from the scoped settings store, so nothing outlives a request (Octane).
 */
final readonly class SchoolBranding
{
    /** Neutral brand colour when a school has not chosen one (the catalogue default). */
    public const string DEFAULT_COLOR = SettingsCatalogue::DEFAULT_BRAND_COLOR;

    public function __construct(private ?School $school, private ?SchoolSettings $settings = null) {}

    public static function current(): self
    {
        $school = School::current();

        return new self($school, $school instanceof School ? resolve(SchoolSettings::class) : null);
    }

    /** `school.identity.name`, else the name of the school record, else the platform name. */
    public function name(): string
    {
        $name = $this->text('school.identity.name');

        if ($name !== null) {
            return $name;
        }

        if ($this->school instanceof School) {
            return $this->school->name;
        }

        $name = config('app.name');

        return is_string($name) && $name !== '' ? $name : 'SPMB';
    }

    public function shortName(): string
    {
        return $this->text('school.identity.short_name') ?? $this->name();
    }

    /** The school's motto (`school.identity.motto`) in the page language, Indonesian when not translated. */
    public function tagline(): string
    {
        $motto = $this->settings?->get('school.identity.motto');

        if (! is_array($motto) || ! is_string($motto['id'] ?? null)) {
            return '';
        }

        /** @var array{id: string, en?: string|null, ar?: string|null} $motto */
        return Translations::in($motto, Locales::current()) ?? '';
    }

    /**
     * URL of the school's square logo (`school.branding.logo_square`), or null when there is none. Only absolute
     * http(s) URLs and root-relative paths are passed on, so a stored value never becomes a script URL.
     */
    public function logo(): ?string
    {
        $logo = $this->text('school.branding.logo_square');

        if ($logo === null) {
            return null;
        }

        return preg_match('#^(?:https?://|/(?!/))#i', $logo) === 1 ? $logo : null;
    }

    public function primaryColor(): string
    {
        return $this->text('school.branding.brand_color') ?? self::DEFAULT_COLOR;
    }

    /** A `#rgb` or `#rrggbb` colour, so it is safe inside the page's style tag. */
    public static function isColor(string $value): bool
    {
        return preg_match('/^#(?:[0-9a-fA-F]{3}){1,2}$/', $value) === 1;
    }

    public function data(): SchoolData
    {
        $color = $this->primaryColor();

        return new SchoolData(
            name: $this->name(),
            shortName: $this->shortName(),
            tagline: $this->tagline(),
            logo: $this->logo(),
            primaryColor: self::isColor($color) ? $color : self::DEFAULT_COLOR,
        );
    }

    /** A non-empty string setting of the school, or null. */
    private function text(string $key): ?string
    {
        $value = $this->settings?->get($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
