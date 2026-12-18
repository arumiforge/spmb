<?php

declare(strict_types=1);

namespace App\Central\Domains\Checks;

/**
 * Outcome of one checklist item with a short hint for the Platform Admin (what is wrong and what to do).
 */
final readonly class CheckResult
{
    public function __construct(
        public CheckItem $item,
        public CheckState $state,
        public ?string $hint = null,
    ) {}

    public static function ok(CheckItem $item, ?string $hint = null): self
    {
        return new self($item, CheckState::Ok, $hint);
    }

    public static function failed(CheckItem $item, string $hint): self
    {
        return new self($item, CheckState::Failed, $hint);
    }

    public static function skipped(CheckItem $item, string $hint): self
    {
        return new self($item, CheckState::Skipped, $hint);
    }

    /**
     * @return array{key: string, state: string, hint: string|null}
     */
    public function toArray(): array
    {
        return ['key' => $this->item->value, 'state' => $this->state->value, 'hint' => $this->hint];
    }
}
