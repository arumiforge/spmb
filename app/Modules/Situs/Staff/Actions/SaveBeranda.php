<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Actions;

use App\Modules\Pengaturan\Actions\Concerns\ValidatesInput;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Modules\Situs\Data\BerandaSectionData;
use App\Modules\Situs\Staff\Support\HomeSections;
use App\Modules\Situs\Staff\Support\Texts;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Saves the order, visibility and texts of the home page sections and how the home page looks in search results
 * (D-237, D-264) through the settings store, so every changed setting is audited. Only what the public page can read
 * is accepted; the standard layout is stored as "nothing set".
 */
final readonly class SaveBeranda
{
    use ValidatesInput;

    /** Form field => catalogue key. */
    public const array FIELDS = [
        'sections' => 'site.home_sections',
        'search_title' => 'site.seo.title',
        'search_description' => 'site.seo.description',
    ];

    public const int TITLE_MAX = 120;

    public const int BODY_MAX = 3000;

    public const int SEARCH_TITLE_MAX = 100;

    public const int SEARCH_DESCRIPTION_MAX = 300;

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
     * @param  array<string, mixed>  $input  the fields of FIELDS; texts as `{ id, en, ar }`
     *
     * @throws ValidationException
     */
    public function handle(array $input): void
    {
        $values = $this->validateInput($input, [
            'sections' => ['required', 'array', 'list', 'max:'.BerandaSectionData::MAX],
            'sections.*' => ['array:type,enabled,title,body'],
            'sections.*.type' => ['required', 'string', Rule::in(BerandaSectionData::TYPES)],
            'sections.*.enabled' => ['required', 'boolean'],
            ...Texts::rules('sections.*.title', self::TITLE_MAX),
            ...Texts::rules('sections.*.body', self::BODY_MAX, ['required_if:sections.*.type,text']),
            ...Texts::rules('search_title', self::SEARCH_TITLE_MAX),
            ...Texts::rules('search_description', self::SEARCH_DESCRIPTION_MAX),
        ], static function (Validator $validator, array $input): void {
            $seen = [];

            foreach (array_column((array) $input['sections'], 'type') as $type) {
                // The public page shows a section of its own data once; only free texts may repeat.
                if ($type !== 'text' && in_array($type, $seen, true)) {
                    $validator->errors()->add('sections', (string) __('SitusTampilan.beranda.repeated'));

                    return;
                }

                $seen[] = $type;
            }
        });

        /** @var list<array{type: string, enabled: mixed, title?: mixed, body?: mixed}> $sections */
        $sections = $values['sections'];

        $this->form->save(self::FIELDS, [
            'sections' => HomeSections::toSetting(array_map(static fn (array $section): array => [
                'type' => $section['type'],
                'enabled' => (bool) $section['enabled'],
                'title' => Texts::clean($section['title'] ?? null),
                'body' => Texts::clean($section['type'] === 'text' ? ($section['body'] ?? null) : null),
            ], $sections)),
            'search_title' => Texts::clean($values['search_title'] ?? null),
            'search_description' => Texts::clean($values['search_description'] ?? null),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function ownMessages(): array
    {
        $first = (string) __('SitusAdmin.popup.indonesianFirst');

        return [
            'sections.max' => (string) __('SitusTampilan.beranda.tooMany', ['max' => BerandaSectionData::MAX]),
            'sections.*.title.id.required_with' => $first,
            'sections.*.body.id.required_with' => $first,
            'sections.*.body.id.required_if' => (string) __('SitusTampilan.beranda.bodyRequired'),
            'search_title.id.required_with' => $first,
            'search_description.id.required_with' => $first,
        ];
    }
}
