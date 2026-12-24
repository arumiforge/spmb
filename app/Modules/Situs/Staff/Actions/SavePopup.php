<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Actions;

use App\Modules\Pengaturan\Actions\Concerns\ValidatesInput;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\SettingsCatalogue;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Saves the popup of the public home page (D-072, D-264) through the settings store, so every changed setting is
 * audited. The form sends times on the school's clock; they are stored in UTC. The picture has its own upload
 * (PopupImage).
 */
final readonly class SavePopup
{
    use ValidatesInput;

    /** Form field => catalogue key. */
    public const array FIELDS = [
        'enabled' => 'site.popup.enabled',
        'title' => 'site.popup.title',
        'body' => 'site.popup.body',
        'link_url' => 'site.popup.link_url',
        'button_label' => 'site.popup.button_label',
        'frequency' => 'site.popup.frequency',
        'starts_at' => 'site.popup.starts_at',
        'ends_at' => 'site.popup.ends_at',
    ];

    public const int TITLE_MAX = 120;

    public const int BODY_MAX = 2000;

    public const int BUTTON_MAX = 40;

    public function __construct(
        private SettingsForm $form,
        private SchoolSettings $settings,
        private SchoolTime $time,
    ) {}

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        /** @var array<string, string> $fields */
        $fields = (array) __('SitusAdmin.field');

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $input  the fields of FIELDS; texts as `{ id, en, ar }`
     *
     * @throws ValidationException
     */
    public function handle(array $input): void
    {
        $moment = function (string $attribute, mixed $value, Closure $fail): void {
            if (! $this->time->isValid($value)) {
                $fail((string) __('SitusAdmin.popup.timeInvalid'));
            }
        };

        $values = $this->validateInput($input, [
            'enabled' => ['required', 'boolean'],
            ...$this->text('title', self::TITLE_MAX),
            ...$this->text('body', self::BODY_MAX),
            'link_url' => ['nullable', 'string', 'max:2048', 'regex:'.SettingsCatalogue::SITE_LINK_PATTERN],
            ...$this->text('button_label', self::BUTTON_MAX),
            'frequency' => ['required', 'string'],
            'starts_at' => ['nullable', 'string', $moment],
            'ends_at' => ['nullable', 'string', $moment],
        ], function (Validator $validator, array $input): void {
            $starts = $this->time->toUtcOrNull($input['starts_at'] ?? null);
            $ends = $this->time->toUtcOrNull($input['ends_at'] ?? null);

            if ($starts instanceof CarbonImmutable && $ends instanceof CarbonImmutable && $ends->lessThanOrEqualTo($starts)) {
                $validator->errors()->add('ends_at', (string) __('SitusAdmin.popup.endBeforeStart'));
            }

            if ((bool) ($input['enabled'] ?? false) && $this->blank($input, 'title') && $this->blank($input, 'body') && $this->settings->get('site.popup.image') === null) {
                $validator->errors()->add('title.id', (string) __('SitusAdmin.popup.empty'));
            }

            if (! $this->blank($input, 'button_label') && blank($input['link_url'] ?? null)) {
                $validator->errors()->add('link_url', (string) __('SitusAdmin.popup.linkMissing'));
            }
        });

        foreach (['starts_at', 'ends_at'] as $name) {
            $values[$name] = $this->time->toUtcOrNull($values[$name] ?? null)?->toIso8601ZuluString();
        }

        $this->form->save(self::FIELDS, $values);
    }

    /**
     * @return array<string, string>
     */
    protected function ownMessages(): array
    {
        return [
            'link_url.regex' => (string) __('SitusAdmin.linkInvalid'),
            'title.id.required_with' => (string) __('SitusAdmin.popup.indonesianFirst'),
            'body.id.required_with' => (string) __('SitusAdmin.popup.indonesianFirst'),
            'button_label.id.required_with' => (string) __('SitusAdmin.popup.indonesianFirst'),
        ];
    }

    /**
     * Rules of a translated setting; the Indonesian text is needed when a translation is filled in.
     *
     * @return array<string, list<string>>
     */
    private function text(string $name, int $max): array
    {
        return [
            $name => ['nullable', 'array'],
            $name.'.id' => ['nullable', 'required_with:'.$name.'.en,'.$name.'.ar', 'string', 'max:'.$max],
            $name.'.en' => ['nullable', 'string', 'max:'.$max],
            $name.'.ar' => ['nullable', 'string', 'max:'.$max],
        ];
    }

    /** @param  array<string, mixed>  $input */
    private function blank(array $input, string $name): bool
    {
        return blank(data_get($input, $name.'.id'));
    }
}
