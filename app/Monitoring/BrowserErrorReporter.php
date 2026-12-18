<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Central\Models\School;
use Sentry\ClientBuilder;
use Sentry\Event;
use Sentry\Severity;
use Sentry\Transport\TransportInterface;

/**
 * Forwards one browser error (`POST /errors`, D-222) to GlitchTip's project `spmb-browser` as an event of its own
 * client (SENTRY_BROWSER_DSN), never through the server's client. Every text is scrubbed first (Scrubber) and again
 * by the client's `before_send` (SentryScrubber). The school tag comes from the host the report was sent to, never
 * from the report. Nothing is stored.
 */
final readonly class BrowserErrorReporter
{
    public function __construct(private ?TransportInterface $transport = null) {}

    public function enabled(): bool
    {
        $dsn = config('monitoring.browser_dsn');

        return is_string($dsn) && trim($dsn) !== '';
    }

    /**
     * @param  array{message: string, stack?: string|null, url?: string|null, component?: string|null, release?: string|null}  $report
     */
    public function report(array $report): void
    {
        $event = self::event($report);

        if (! $this->enabled()) {
            return;
        }

        $builder = ClientBuilder::create([
            'dsn' => config('monitoring.browser_dsn'),
            'environment' => self::configString('sentry.environment') ?? app()->environment(),
            'send_default_pii' => false,
            'default_integrations' => false,
            'max_request_body_size' => 'never',
            'before_send' => SentryScrubber::beforeSend(...),
        ]);

        if ($this->transport instanceof TransportInterface) {
            $builder->setTransport($this->transport);
        }

        $builder->getClient()->captureEvent($event);
    }

    /**
     * @param  array{message: string, stack?: string|null, url?: string|null, component?: string|null, release?: string|null}  $report
     */
    public static function event(array $report): Event
    {
        $school = School::current();
        $path = Scrubber::path((string) ($report['url'] ?? '/'));
        // A report keeps the path only, also when the browser sent a full URL.
        $path = (string) (parse_url($path, PHP_URL_PATH) ?? '/');
        $component = self::component($report['component'] ?? null);
        $release = $report['release'] ?? null;

        $event = Event::createEvent();
        $event->setLevel(Severity::error());
        $event->setLogger('browser');
        $event->setMessage(Scrubber::text($report['message']));
        $event->setTransaction($path);
        $event->setRequest(['url' => $path, 'method' => 'GET']);
        $event->setRelease(is_string($release) && preg_match('/^[A-Za-z0-9._\-]{1,64}$/', $release) === 1 ? $release : self::configString('sentry.release'));
        $event->setTags(array_filter([
            'source' => 'browser',
            'host' => $school instanceof School ? 'school' : 'central',
            'school' => $school instanceof School ? $school->id : null,
            'component' => $component,
        ], static fn (?string $value): bool => $value !== null));
        $event->setContext('browser', array_filter([
            'stack' => isset($report['stack']) ? Scrubber::text($report['stack']) : null,
            'component' => $component,
        ], static fn (?string $value): bool => $value !== null));

        return $event;
    }

    /** A React component or page name, nothing else (`Platform/KondisiServer`, `ErrorBoundary`). */
    private static function component(?string $component): ?string
    {
        return is_string($component) && preg_match('/^[A-Za-z0-9_\/.\-]{1,100}$/', $component) === 1 ? $component : null;
    }

    private static function configString(string $key): ?string
    {
        $value = config($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
