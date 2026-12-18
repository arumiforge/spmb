<?php

declare(strict_types=1);

namespace App\Monitoring;

use Sentry\Breadcrumb;
use Sentry\Event;
use Sentry\ExceptionDataBag;
use Sentry\Frame;
use Sentry\Stacktrace;
use Sentry\UserDataBag;

/**
 * `before_send` and `before_breadcrumb` of config/sentry.php (D-198, D-222): every event, server or browser, leaves
 * the app through here. The request keeps only its method and path, the user only an opaque id; exception values,
 * messages, tags, extra data, contexts and breadcrumbs go through Scrubber; stack frames lose their variables.
 */
final class SentryScrubber
{
    /** Contexts the SDK fills with technical data only (their ids must stay readable). */
    private const array TECHNICAL_CONTEXTS = ['trace', 'os', 'runtime', 'app', 'device', 'culture'];

    /** Tags kept as they are (set by the app or the SDK, no personal data). */
    private const array TECHNICAL_TAGS = ['school', 'host', 'source', 'component', 'release', 'environment', 'route', 'transaction'];

    public static function beforeSend(Event $event): Event
    {
        $request = $event->getRequest();
        $event->setRequest(array_filter([
            'url' => is_string($request['url'] ?? null) ? Scrubber::path($request['url']) : null,
            'method' => is_string($request['method'] ?? null) ? $request['method'] : null,
        ]));

        $id = $event->getUser()?->getId();
        $event->setUser(is_int($id) || is_string($id) ? new UserDataBag($id) : null);

        $message = $event->getMessage();

        if ($message !== null) {
            $formatted = $event->getMessageFormatted();
            $event->setMessage(Scrubber::text($message), [], $formatted === null ? null : Scrubber::text($formatted));
        }

        $transaction = $event->getTransaction();

        if ($transaction !== null) {
            $event->setTransaction(str_contains($transaction, '/') ? Scrubber::path($transaction) : Scrubber::text($transaction));
        }

        $event->setExceptions(array_map(static function (ExceptionDataBag $exception): ExceptionDataBag {
            $exception->setValue(Scrubber::text($exception->getValue()));
            $stacktrace = $exception->getStacktrace();

            if ($stacktrace instanceof Stacktrace) {
                self::dropFrameVariables($stacktrace);
            }

            return $exception;
        }, $event->getExceptions()));

        $stacktrace = $event->getStacktrace();

        if ($stacktrace instanceof Stacktrace) {
            self::dropFrameVariables($stacktrace);
        }

        $tags = [];

        foreach ($event->getTags() as $key => $value) {
            $tags[$key] = in_array($key, self::TECHNICAL_TAGS, true) ? $value : (Scrubber::sensitiveKey($key) ? Scrubber::REDACTED : Scrubber::text($value));
        }

        $event->setTags($tags);
        $event->setExtra(Scrubber::data($event->getExtra()));

        foreach ($event->getContexts() as $name => $context) {
            if (! in_array($name, self::TECHNICAL_CONTEXTS, true)) {
                $event->setContext($name, Scrubber::sensitiveKey($name) ? [] : Scrubber::data($context));
            }
        }

        $event->setBreadcrumb(array_values(array_map(self::beforeBreadcrumb(...), $event->getBreadcrumbs())));

        return $event;
    }

    public static function beforeBreadcrumb(Breadcrumb $breadcrumb): Breadcrumb
    {
        $message = $breadcrumb->getMessage();

        if ($message !== null) {
            $breadcrumb = $breadcrumb->withMessage(Scrubber::text($message));
        }

        foreach ($breadcrumb->getMetadata() as $key => $value) {
            $breadcrumb = match (true) {
                ! is_string($key) => $breadcrumb->withoutMetadata((string) $key),
                Scrubber::sensitiveKey($key) => $breadcrumb->withMetadata($key, Scrubber::REDACTED),
                $key === 'url' && is_string($value) => $breadcrumb->withMetadata($key, Scrubber::path($value)),
                is_string($value) => $breadcrumb->withMetadata($key, Scrubber::text($value)),
                is_array($value) => $breadcrumb->withMetadata($key, Scrubber::data($value)),
                default => $breadcrumb,
            };
        }

        return $breadcrumb;
    }

    private static function dropFrameVariables(Stacktrace $stacktrace): void
    {
        foreach ($stacktrace->getFrames() as $frame) {
            if ($frame instanceof Frame && $frame->getVars() !== []) {
                $frame->setVars([]);
            }
        }
    }
}
