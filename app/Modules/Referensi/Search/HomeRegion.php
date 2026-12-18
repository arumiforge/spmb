<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Search;

/**
 * The school's own region (setting `school.identity.region_code`, any level), used to rank search results: same
 * regency first, then same province. Empty when the setting is empty or not a region code.
 */
final readonly class HomeRegion
{
    public function __construct(
        public ?string $provinceCode = null,
        public ?string $regencyCode = null,
    ) {}

    public static function fromCode(mixed $code): self
    {
        if (! is_string($code) || preg_match('/^(\d{2})(?:\.(\d{2})(?:\.\d{2}(?:\.\d{4})?)?)?$/', trim($code), $parts) !== 1) {
            return new self;
        }

        return new self($parts[1], isset($parts[2]) ? $parts[1].'.'.$parts[2] : null);
    }

    /**
     * 0 for the school's regency, 1 for its province, 2 for elsewhere (or when the school has no region).
     */
    public function rankOf(?string $provinceCode, ?string $regencyCode): int
    {
        if ($this->regencyCode !== null && $regencyCode === $this->regencyCode) {
            return 0;
        }

        return $this->provinceCode !== null && $provinceCode === $this->provinceCode ? 1 : 2;
    }

    /**
     * rankOf() for a region code of any level.
     */
    public function rankOfCode(string $code): int
    {
        $parts = explode('.', $code);

        return $this->rankOf($parts[0], isset($parts[1]) ? $parts[0].'.'.$parts[1] : null);
    }
}
