<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Actions;

use App\Modules\Pengaturan\Actions\Concerns\TranslatedFields;
use App\Modules\Pengaturan\Actions\Concerns\ValidatesInput;
use App\Modules\Situs\Models\SiteNewsItem;
use Closure;
use Illuminate\Validation\ValidationException;

/** Creates or changes a message of the news ticker (D-103, D-264). */
final class SaveNewsItem
{
    use ValidatesInput;

    /** One short sentence (D-103). */
    public const int TEXT_MAX = 160;

    /** A page of this website: starts with one slash. */
    private const string LOCAL_PATH = '#\A/(?![/\\\\])[^\s\\\\]*\z#';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...TranslatedFields::rules('text', required: true, max: self::TEXT_MAX),
            'url' => ['nullable', 'string', 'max:2048', self::link(...)],
            'starts_on' => ['nullable', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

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
     * @param  array<string, mixed>  $data  text(_en/_ar), url, starts_on, ends_on, is_active
     *
     * @throws ValidationException
     */
    public function handle(array $data, ?SiteNewsItem $current = null): SiteNewsItem
    {
        // `after_or_equal` compares with today when the start is empty, so an empty start leaves the rule out.
        $rules = $this->rules();

        if (! is_string($data['starts_on'] ?? null) || $data['starts_on'] === '') {
            $rules['ends_on'] = ['nullable', 'date_format:Y-m-d'];
        }

        $values = $this->validateInput($data, $rules);
        $url = is_string($values['url'] ?? null) ? trim($values['url']) : '';

        $item = $current ?? new SiteNewsItem;
        $item->fill([
            ...TranslatedFields::values($values, 'text'),
            'url' => $url === '' ? null : $url,
            'starts_on' => ($values['starts_on'] ?? null) ?: null,
            'ends_on' => ($values['ends_on'] ?? null) ?: null,
            'is_active' => (bool) ($values['is_active'] ?? $current->is_active ?? true),
        ]);

        if (! $item->exists) {
            $item->sort_order = self::int(SiteNewsItem::query()->max('sort_order')) + 1;
        }

        $item->save();

        return $item;
    }

    /**
     * @return array<string, string>
     */
    protected function ownMessages(): array
    {
        return [
            'starts_on.date_format' => (string) __('SitusAdmin.news.dateInvalid'),
            'ends_on.date_format' => (string) __('SitusAdmin.news.dateInvalid'),
            'ends_on.after_or_equal' => (string) __('SitusAdmin.news.endBeforeStart'),
        ];
    }

    /** An `https://` address or a page of this website (`/jadwal`), the same as the ticker accepts. */
    private static function link(string $attribute, mixed $value, Closure $fail): void
    {
        $address = is_string($value) ? trim($value) : '';
        $isWeb = preg_match('#\Ahttps://#i', $address) === 1 && filter_var($address, FILTER_VALIDATE_URL) !== false;

        if (! $isWeb && preg_match(self::LOCAL_PATH, $address) !== 1) {
            $fail((string) __('SitusAdmin.news.urlInvalid'));
        }
    }
}
