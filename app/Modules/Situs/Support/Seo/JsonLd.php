<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support\Seo;

use App\Http\Frontend\SchoolBranding;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * Structured data (schema.org JSON-LD) of public pages (D-149): the school as a `School` (an EducationalOrganization)
 * and the questions of the "Tanya jawab" page as a `FAQPage`. Encoded here so the page can put the string straight
 * into a script tag: `<`, `>` and `&` are escaped, so text from settings never closes the tag.
 */
final class JsonLd
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function encode(array $data): string
    {
        return json_encode(
            ['@context' => 'https://schema.org', ...$data],
            JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
    }

    /**
     * The current school: name, home URL, logo, share image and, when set, address, phone, email and social pages.
     *
     * @return array<string, mixed>
     */
    public static function school(SeoHost $host, ?string $image): array
    {
        $branding = SchoolBranding::current();
        $settings = resolve(SchoolSettings::class);
        $data = ['@type' => 'School', 'name' => $branding->name(), 'url' => $host->url('/')];

        $logo = $branding->logo();

        if ($logo !== null) {
            $data['logo'] = str_starts_with($logo, '/') ? $host->url($logo) : $logo;
        }

        if ($image !== null) {
            $data['image'] = $image;
        }

        $address = self::text($settings->get('school.identity.address'));

        if ($address !== null) {
            $data['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $address, 'addressCountry' => 'ID'];
        }

        foreach (['telephone' => 'school.identity.phone', 'email' => 'school.identity.email'] as $field => $key) {
            $value = self::text($settings->get($key));

            if ($value !== null) {
                $data[$field] = $value;
            }
        }

        $social = $settings->get('school.identity.social_links');
        $sameAs = is_array($social)
            ? array_values(array_filter($social, static fn (mixed $url): bool => is_string($url) && preg_match('#^https?://#i', $url) === 1))
            : [];

        if ($sameAs !== []) {
            $data['sameAs'] = $sameAs;
        }

        return $data;
    }

    /**
     * A FAQPage from question and answer pairs (plain text).
     *
     * @param  list<array{question: string, answer: string}>  $items
     * @return array<string, mixed>
     */
    public static function faq(array $items): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ], $items),
        ];
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
