<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Support;

use App\Http\Frontend\Locales;
use App\Modules\Asisten\Enums\ChoiceKind;
use App\Modules\Asisten\Enums\ChoicePage;
use App\Modules\Situs\Support\Chrome\Identity;
use App\Modules\Situs\Support\Chrome\SettingReader;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * The quick choices of the widget (setting `asisten.quick_choices`, D-110). An empty setting means the built-in list,
 * whose texts follow the page language. Stored rows: `{id, kind, label: {id,en,ar}, page?, answer?: {id,en,ar}}`.
 *
 * @phpstan-type Choice array{id: string, kind: string, label: array<string, string|null>, page: string|null, answer: array<string, string|null>|null}
 */
final readonly class QuickChoices
{
    public const int MAX = 8;

    public function __construct(private SchoolSettings $settings, private SettingReader $reader) {}

    public function isCustom(): bool
    {
        $stored = $this->settings->get('asisten.quick_choices');

        return is_array($stored) && $stored !== [];
    }

    /**
     * @return list<Choice>
     */
    public function all(): array
    {
        $stored = $this->settings->get('asisten.quick_choices');

        if (! is_array($stored) || $stored === []) {
            return self::defaults();
        }

        $choices = [];

        foreach ($stored as $row) {
            $kind = is_array($row) && is_string($row['kind'] ?? null) ? ChoiceKind::tryFrom($row['kind']) : null;

            if (! is_array($row) || ! is_string($row['id'] ?? null) || ! $kind instanceof ChoiceKind || ! is_array($row['label'] ?? null)) {
                continue;
            }

            /** @var Choice $choice */
            $choice = ['id' => $row['id'], 'kind' => $kind->value, 'label' => $row['label'], 'page' => $row['page'] ?? null, 'answer' => $row['answer'] ?? null];
            $choices[] = $choice;
        }

        return $choices;
    }

    /**
     * @return Choice|null
     */
    public function find(string $id): ?array
    {
        return array_find($this->all(), static fn (array $choice): bool => $choice['id'] === $id);
    }

    /**
     * What the widget shows: a page that is off or a missing WhatsApp number leaves its choice out.
     *
     * @return list<array{id: string, kind: string, label: string, url: string|null}>
     */
    public function visible(): array
    {
        $whatsapp = new Identity($this->reader)->contact()['whatsappUrl'];
        $visible = [];

        foreach ($this->all() as $choice) {
            $url = match (ChoiceKind::from($choice['kind'])) {
                ChoiceKind::Page => $choice['page'] === null ? null : ChoicePage::tryFrom($choice['page'])?->url(),
                ChoiceKind::Whatsapp => $whatsapp === '' ? null : $whatsapp,
                ChoiceKind::Answer => null,
            };

            if ($url === null && $choice['kind'] !== ChoiceKind::Answer->value) {
                continue;
            }

            $visible[] = ['id' => $choice['id'], 'kind' => $choice['kind'], 'label' => self::text($choice['label']), 'url' => $url];
        }

        return $visible;
    }

    /**
     * @param  array<string, string|null>|null  $texts
     */
    public static function text(?array $texts): string
    {
        $text = trim((string) ($texts[Locales::current()] ?? ''));

        return $text !== '' ? $text : trim((string) ($texts[Locales::DEFAULT] ?? ''));
    }

    /**
     * @return list<Choice>
     */
    public static function defaults(): array
    {
        $texts = static function (string $key): array {
            $all = [];

            foreach (Locales::ALL as $locale) {
                $text = __('Asisten.choices.'.$key, [], $locale);
                $all[$locale] = is_string($text) ? $text : null;
            }

            return $all;
        };
        $page = static fn (string $key, ChoicePage $page): array => ['id' => 'bawaan-'.$page->value, 'kind' => ChoiceKind::Page->value, 'label' => $texts($key), 'page' => $page->value, 'answer' => null];

        return [
            $page('howTo', ChoicePage::Guide),
            $page('requirements', ChoicePage::Requirements),
            $page('schedule', ChoicePage::Schedule),
            ['id' => 'bawaan-biaya', 'kind' => ChoiceKind::Answer->value, 'label' => $texts('fees'), 'page' => null, 'answer' => $texts('feesAnswer')],
            $page('status', ChoicePage::Status),
            ['id' => 'bawaan-panitia', 'kind' => ChoiceKind::Whatsapp->value, 'label' => $texts('contact'), 'page' => null, 'answer' => null],
        ];
    }
}
