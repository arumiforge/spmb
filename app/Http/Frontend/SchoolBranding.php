<?php

declare(strict_types=1);

namespace App\Http\Frontend;

use App\Central\Models\School;
use App\Http\Data\SchoolData;

/**
 * The one place that turns the current school into the values every page shows: name, short name, tagline,
 * logo and brand colour (white label, D-165). Without a school (central host) the platform name and neutral
 * defaults apply.
 *
 * R2: read short name, tagline, logo and colour from the school settings (rewrite plan §5) once the settings
 * repository exists; until then only the name comes from the school record.
 */
final readonly class SchoolBranding
{
    /** Neutral brand colour when a school has not chosen one. */
    public const string DEFAULT_COLOR = '#2563EB';

    public function __construct(private ?School $school) {}

    public static function current(): self
    {
        return new self(School::current());
    }

    public function name(): string
    {
        if ($this->school instanceof School) {
            return $this->school->name;
        }

        $name = config('app.name');

        return is_string($name) && $name !== '' ? $name : 'SPMB';
    }

    public function shortName(): string
    {
        return $this->name();
    }

    public function tagline(): string
    {
        return '';
    }

    /** Public URL of the school's logo. R2: becomes `?string` once the logo setting exists. */
    public function logo(): null
    {
        return null;
    }

    public function primaryColor(): string
    {
        return self::DEFAULT_COLOR;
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
}
