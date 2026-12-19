<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support\Chrome;

use App\Http\Frontend\SchoolBranding;
use Illuminate\Support\Str;

/**
 * The home page popup (D-104, D-235) from the `site.popup.*` settings: title and text in the page language
 * (Indonesian when not translated), optional image and link. The text is Markdown or plain text, turned into a small
 * safe HTML subset (paragraphs, line breaks, bold, italic, lists, links; raw HTML and script links dropped). The
 * version is a hash of the content in every language, so a changed popup shows again once (frequency `once`).
 */
final readonly class Popup
{
    /** Tags the popup text may keep after Markdown. */
    private const string ALLOWED_TAGS = '<p><br><strong><em><a><ul><ol><li><blockquote>';

    public function __construct(private SettingReader $settings) {}

    /**
     * @return array{title: string, html: string, image: string|null, attachment: null, button: array{label: string, url: string, external: bool}|null, frequency: 'once', version: int, preview: false}|null
     */
    public function data(): ?array
    {
        if (! $this->settings->flag('site.popup.enabled')) {
            return null;
        }

        $title = $this->settings->translated('site.popup.title');
        $html = self::html($this->settings->translated('site.popup.body'));
        $imageValue = $this->settings->text('site.popup.image');
        $image = $imageValue === '' ? null : SchoolBranding::assetUrl($imageValue);
        $link = $this->settings->text('site.popup.link_url');
        $button = Identity::isWebAddress($link) || preg_match('#^/(?!/)\S*$#', $link) === 1
            ? ['label' => $this->text('Situs.popup.open'), 'url' => $link, 'external' => Identity::isWebAddress($link)]
            : null;

        if ($title === '' && $html === '' && $image === null) {
            return null;
        }

        return [
            'title' => $title !== '' ? $title : $this->text('Situs.popup.title'),
            'html' => $html,
            'image' => $image,
            'attachment' => null,
            'button' => $button,
            'frequency' => 'once',
            'version' => $this->version(),
            'preview' => false,
        ];
    }

    /** Safe HTML of a Markdown or plain text: no raw HTML, no unsafe links, only ALLOWED_TAGS. */
    public static function html(string $text): string
    {
        if (trim($text) === '') {
            return '';
        }

        $html = Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false, 'renderer' => ['soft_break' => "<br>\n"]]);

        return trim(strip_tags($html, self::ALLOWED_TAGS));
    }

    /** A positive 31-bit hash of everything the popup shows, in every language. */
    private function version(): int
    {
        $content = json_encode(array_map(
            $this->settings->raw(...),
            ['site.popup.title', 'site.popup.body', 'site.popup.image', 'site.popup.link_url'],
        ));

        return crc32((string) $content) & 0x7FFFFFFF;
    }

    private function text(string $key): string
    {
        $text = __($key);

        return is_string($text) ? $text : '';
    }
}
