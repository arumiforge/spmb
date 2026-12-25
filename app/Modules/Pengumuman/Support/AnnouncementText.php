<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Support;

use Illuminate\Support\Str;

/**
 * The body of an announcement for reading: Markdown or plain text as a small safe HTML subset, and as one line of
 * plain text for lists. Raw HTML and script links are dropped. Headings become h2 and h3, below the page title.
 */
final readonly class AnnouncementText
{
    /** Tags a body may keep after Markdown. */
    private const string ALLOWED_TAGS = '<p><br><strong><em><a><ul><ol><li><blockquote><h2><h3>';

    public static function html(string $markdown): string
    {
        if (trim($markdown) === '') {
            return '';
        }

        $html = Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false, 'renderer' => ['soft_break' => "<br>\n"]]);
        $html = (string) preg_replace(['#<(/?)h1>#', '#<(/?)h[4-6]>#'], ['<$1h2>', '<$1h3>'], $html);

        return trim(strip_tags($html, self::ALLOWED_TAGS));
    }

    /** At most $limit characters on one line; a list reads as one sentence ("Bawa: KK, Akta."). */
    public static function excerpt(string $markdown, int $limit = 200): string
    {
        $text = (string) preg_replace(
            ['#[.,;\s]*</li>\s*<li>#u', '#[.,;\s]*</li>\s*</(ul|ol)>#u', '#</(p|h2|h3|blockquote)>|<br>#'],
            [', ', '. ', ' '],
            self::html($markdown),
        );
        $text = Str::squish(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5));

        return mb_strlen($text) > $limit ? rtrim(mb_substr($text, 0, $limit - 1)).'…' : $text;
    }
}
