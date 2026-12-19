<?php

declare(strict_types=1);

namespace App\Modules\Panduan\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Turns a guide file (`Guide/<page>.md`, D-263) into safe HTML parts. The Markdown is converted by league/commonmark
 * (through Str::markdown) with raw HTML stripped and unsafe links (javascript:, data:, …) dropped, so nothing in a
 * guide file can run in the browser. Then:
 *
 * - links written as `[text](route:<route name>#anchor)` point to the named route (relative URL); when the route is
 *   not registered the link becomes plain text, so a guide never links to a page that does not exist;
 * - the text is split at its `##` headings into GuidePart's; deeper headings move one level down (the page prints
 *   the section title as h2 and each part title as h3).
 *
 * Placeholders such as `{nama_sekolah}` stay in the HTML; StaffGuides fills them per school. One instance remembers
 * the files it rendered (the result depends on the file only).
 */
final class GuideRenderer
{
    /** @var array<string, list<GuidePart>> */
    private array $rendered = [];

    private readonly string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = rtrim($directory ?? app_path('Modules/Panduan/Guide'), '/');
    }

    /** Absolute path of a guide page (`pengaturan/sekolah` → Guide/pengaturan/sekolah.md). */
    public function path(string $page): string
    {
        return $this->directory.'/'.$page.'.md';
    }

    public function exists(string $page): bool
    {
        return self::validPage($page) && is_file($this->path($page));
    }

    /**
     * The parts of a guide page; anchors are `<prefix>-<heading slug>` (the heading slug alone without a prefix).
     * A missing file gives no parts.
     *
     * @return list<GuidePart>
     */
    public function parts(string $page, string $prefix = ''): array
    {
        if (! $this->exists($page)) {
            return [];
        }

        $key = $prefix.'|'.$page;

        return $this->rendered[$key] ??= $this->split($this->html((string) file_get_contents($this->path($page))), $prefix);
    }

    /** Safe HTML of a piece of guide Markdown, with route links resolved. */
    public function html(string $markdown): string
    {
        $html = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        return (string) preg_replace_callback(
            '#<a href="route:([A-Za-z0-9._-]+)(\#[A-Za-z0-9_-]+)?"([^>]*)>(.*?)</a>#s',
            static function (array $match): string {
                if (! Route::has($match[1])) {
                    return $match[4];
                }

                $url = route($match[1], [], false).$match[2];

                return '<a href="'.e($url).'"'.$match[3].'>'.$match[4].'</a>';
            },
            $html,
        );
    }

    /** Anchor text of a heading: lower case letters and digits joined by hyphens. */
    public static function slug(string $text): string
    {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', Str::lower(Str::ascii($text))), '-');

        return $slug === '' ? 'bagian' : $slug;
    }

    /** Page names are folders and file names in lower case with hyphens: no `..`, no absolute paths. */
    public static function validPage(string $page): bool
    {
        return preg_match('#^[a-z0-9-]+(/[a-z0-9-]+)*$#', $page) === 1;
    }

    /**
     * @return list<GuidePart>
     */
    private function split(string $html, string $prefix): array
    {
        // `#` counts as `##`; deeper headings move one level down, under the part title (h3).
        $html = (string) preg_replace('#<(/?)h1>#', '<$1h2>', $html);
        $html = (string) preg_replace_callback(
            '#<(/?)h([3-5])>#',
            static fn (array $match): string => '<'.$match[1].'h'.((int) $match[2] + 1).'>',
            $html,
        );

        $pieces = preg_split('#<h2>(.*?)</h2>#s', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html];
        $parts = [];
        $intro = trim(array_shift($pieces));

        if ($intro !== '') {
            $parts[] = new GuidePart($prefix === '' ? 'pengantar' : $prefix, null, $intro);
        }

        for ($i = 0; $i + 1 < count($pieces); $i += 2) {
            $title = trim(html_entity_decode(strip_tags($pieces[$i]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $slug = self::slug($title);
            $parts[] = new GuidePart($prefix === '' ? $slug : $prefix.'-'.$slug, $title, trim($pieces[$i + 1]));
        }

        return $parts;
    }
}
