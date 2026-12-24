<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Actions;

use App\Modules\Pengaturan\Actions\Concerns\ValidatesInput;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Modules\Situs\Staff\Support\Texts;
use Illuminate\Validation\ValidationException;

/**
 * Saves the opening text of the pages "Persyaratan" and "Jadwal" (D-264) through the settings store. An empty text
 * removes the stored one, so the page shows its standard sentence again.
 */
final readonly class SaveHalaman
{
    use ValidatesInput;

    /** Form field => catalogue key. */
    public const array FIELDS = [
        'requirements_intro' => 'site.requirements.intro',
        'schedule_intro' => 'site.schedule.intro',
    ];

    public const int INTRO_MAX = 1000;

    public function __construct(private SettingsForm $form) {}

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        /** @var array<string, string> $fields */
        $fields = (array) __('SitusTampilan.field');

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $input  the fields of FIELDS as `{ id, en, ar }`
     *
     * @throws ValidationException
     */
    public function handle(array $input): void
    {
        $values = $this->validateInput($input, [
            ...Texts::rules('requirements_intro', self::INTRO_MAX),
            ...Texts::rules('schedule_intro', self::INTRO_MAX),
        ]);

        $this->form->save(self::FIELDS, array_map(Texts::clean(...), $values));
    }

    /**
     * @return array<string, string>
     */
    protected function ownMessages(): array
    {
        $first = (string) __('SitusAdmin.popup.indonesianFirst');

        return ['requirements_intro.id.required_with' => $first, 'schedule_intro.id.required_with' => $first];
    }
}
