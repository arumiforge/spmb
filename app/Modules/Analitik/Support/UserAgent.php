<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Support;

/**
 * Reads the browser string of a request for visitor counting (D-236): whether it is a bot and which device class it
 * is. The string itself is never stored.
 */
final class UserAgent
{
    /** A part of the browser string that marks bots, crawlers, link previews, monitors and scripts (lower case). */
    public const array BOT_PATTERNS = [
        'bot', 'crawl', 'spider', 'slurp', 'scrap', 'fetch', 'preview', 'facebookexternalhit', 'whatsapp', 'telegram',
        'embedly', 'headless', 'lighthouse', 'pagespeed', 'gtmetrix', 'pingdom', 'uptime', 'monitor', 'statuscake',
        'curl', 'wget', 'python', 'java/', 'go-http', 'okhttp', 'axios', 'node-fetch', 'guzzle', 'httpclient',
        'libwww', 'php/', 'postman', 'insomnia', 'phantomjs', 'selenium', 'puppeteer', 'playwright', 'httrack',
    ];

    public const string MOBILE = 'mobile';

    public const string TABLET = 'tablet';

    public const string DESKTOP = 'desktop';

    /**
     * A bot is any agent on the list, an empty one, or one that does not start like a browser (every browser sends
     * `Mozilla/5.0 …`, old Opera `Opera/…`).
     */
    public static function isBot(?string $agent): bool
    {
        $agent = strtolower(trim((string) $agent));

        if ($agent === '' || (! str_starts_with($agent, 'mozilla/') && ! str_starts_with($agent, 'opera/'))) {
            return true;
        }

        return array_any(self::BOT_PATTERNS, fn (string $pattern): bool => str_contains($agent, $pattern));
    }

    /**
     * `tablet`, `mobile` or `desktop`.
     */
    public static function device(?string $agent): string
    {
        $agent = strtolower((string) $agent);

        if (preg_match('/ipad|tablet|kindle|silk|playbook|sm-t\d|tab\b/', $agent) === 1
            || (str_contains($agent, 'android') && ! str_contains($agent, 'mobile'))) {
            return self::TABLET;
        }

        if (preg_match('/mobi|iphone|ipod|android|phone|opera mini|iemobile|blackberry/', $agent) === 1) {
            return self::MOBILE;
        }

        return self::DESKTOP;
    }
}
