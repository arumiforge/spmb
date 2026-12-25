<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Actions;

use App\Modules\Pengaturan\Actions\Concerns\ValidatesInput;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Modules\Situs\Staff\Support\FooterRows;
use App\Modules\Situs\Staff\Support\Texts;
use App\Modules\Situs\Support\Chrome\FooterLinks;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\SettingsCatalogue;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Saves the menu, the links and the closing text of the public website (D-105, D-264) through the settings store,
 * so every changed setting is audited.
 */
final readonly class SaveFooter
{
    use ValidatesInput;

    /** Form field => catalogue key. */
    public const array FIELDS = [
        'menu' => 'site.menu',
        'links' => 'site.footer_links',
        'text' => 'site.footer_text',
    ];

    public const int LABEL_MAX = 80;

    public const int TEXT_MAX = 300;

    public function __construct(private SettingsForm $form, private SchoolSettings $settings) {}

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
     * @param  array<string, mixed>  $input  the fields of FIELDS
     *
     * @throws ValidationException
     */
    public function handle(array $input): void
    {
        $values = $this->validateInput($input, [
            'menu' => ['present', 'array', 'list'],
            'menu.*' => ['string', Rule::in(SettingsCatalogue::SITE_MENU_PAGES)],
            'links' => ['present', 'array', 'list', 'max:'.FooterLinks::MAX],
            'links.*' => ['array:label,label_en,label_ar,url,active'],
            'links.*.label' => ['required', 'string', 'max:'.self::LABEL_MAX],
            'links.*.label_en' => ['nullable', 'string', 'max:'.self::LABEL_MAX],
            'links.*.label_ar' => ['nullable', 'string', 'max:'.self::LABEL_MAX],
            'links.*.url' => ['required', 'string', 'max:2048', 'regex:'.SettingsCatalogue::SITE_LINK_PATTERN],
            'links.*.active' => ['required', 'boolean'],
            ...Texts::rules('text', self::TEXT_MAX),
        ], static function (Validator $validator, array $input): void {
            $seen = [];

            /** @var array<string, mixed> $link */
            foreach (array_values((array) $input['links']) as $index => $link) {
                $url = FooterRows::row($link)['url'];

                // The footer shows an address once, so a second one would silently be missing.
                if (in_array($url, $seen, true)) {
                    $validator->errors()->add("links.{$index}.url", (string) __('SitusTampilan.footer.repeated'));
                }

                $seen[] = $url;
            }
        });

        /** @var list<array{active: mixed}&array<string, mixed>> $links */
        $links = $values['links'];
        // In the order of the menu; every page ticked is the default, so pages added later show by themselves.
        $chosen = (array) $values['menu'];
        $menu = array_values(array_filter(
            SettingsCatalogue::SITE_MENU_PAGES,
            static fn (string $page): bool => in_array($page, $chosen, true),
        ));
        $all = $menu === SettingsCatalogue::SITE_MENU_PAGES;

        DB::connection('tenant')->transaction(function () use ($links, $menu, $all, $values): void {
            $this->form->save(self::FIELDS, [
                'links' => FooterRows::toSetting(array_map(
                    static fn (array $link): array => FooterRows::row([...$link, 'active' => (bool) $link['active']]),
                    $links,
                )),
                'text' => Texts::clean($values['text'] ?? null),
                ...($menu === [] ? [] : ['menu' => $all ? [] : $menu]),
            ]);

            // The settings form reads an empty list as "back to the default", which is every page.
            if ($menu === [] && ! $this->settings->value(self::FIELDS['menu'])->isReadOnly()) {
                $this->settings->set(self::FIELDS['menu'], []);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function ownMessages(): array
    {
        return [
            'links.max' => (string) __('SitusTampilan.footer.tooMany', ['max' => FooterLinks::MAX]),
            'links.*.url.regex' => (string) __('SitusAdmin.linkInvalid'),
            'text.id.required_with' => (string) __('SitusAdmin.popup.indonesianFirst'),
        ];
    }
}
