<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Forms;

use App\Modules\Pengaturan\Enums\FieldMode;
use App\Modules\Pengaturan\Enums\FieldType;

/**
 * One built-in field of the applicant form (FieldCatalogue, D-228). Labels, help and choice labels are
 * `{id, en, ar}` arrays; `rules` are hints for the form renderer and the server checks of the Pendaftaran stage
 * (`max` length, exact `digits`, `max_digits`, `between` [min, max], `level` of a region, `email`, `past_date`).
 */
final readonly class BuiltInField
{
    /**
     * @param  array{id: string, en: string, ar: string}  $label
     * @param  list<FieldMode>  $modes  modes a school may choose; one mode means the field is fixed
     * @param  array<string, mixed>  $rules
     * @param  array<string, array{id: string, en: string, ar: string}>  $choices  value => label (choice and yes_no)
     * @param  array{id: string, en: string, ar: string}|null  $help
     */
    public function __construct(
        public string $key,
        public FieldType $type,
        public array $label,
        public FieldMode $defaultMode,
        public array $modes,
        public array $rules = [],
        public bool $personal = false,
        public array $choices = [],
        public ?array $help = null,
    ) {}

    /** Always asked and always required (the applicant's name, birth date, main phone number, …). */
    public function isFixed(): bool
    {
        return count($this->modes) === 1;
    }

    public function allows(FieldMode $mode): bool
    {
        return in_array($mode, $this->modes, true);
    }

    /**
     * Plain shape for pages and the renderer.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'type' => $this->type->value,
            'label' => $this->label,
            'default_mode' => $this->defaultMode->value,
            'modes' => array_map(static fn (FieldMode $mode): string => $mode->value, $this->modes),
            'rules' => $this->rules === [] ? (object) [] : $this->rules,
            'personal' => $this->personal,
            'choices' => array_map(
                static fn (string $value, array $label): array => ['value' => $value, 'label' => $label],
                array_keys($this->choices),
                array_values($this->choices),
            ),
            'help' => $this->help,
        ];
    }
}
