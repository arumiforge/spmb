<?php

declare(strict_types=1);

namespace App\Central\Support;

use Illuminate\Contracts\Session\Session;

/**
 * Marks a school session as a support session (D-209): the id of the central `support_sessions` row is kept in the
 * school's session under SESSION_KEY. The audit actor of the hidden support user carries it
 * (`AuditActor::platformUser(..., supportSessionId)`), and every request of a support session re-checks it.
 */
final class SupportSessionMarker
{
    public const string SESSION_KEY = 'spmb.support_session_id';

    /**
     * The support session id of the current request, or null outside a request, without a session or when the
     * session is not a support session.
     */
    public static function current(): ?string
    {
        if (! app()->bound('request')) {
            return null;
        }

        $request = request();

        if (! $request->hasSession()) {
            return null;
        }

        $id = $request->session()->get(self::SESSION_KEY);

        return is_string($id) && $id !== '' ? $id : null;
    }

    public static function mark(Session $session, string $supportSessionId): void
    {
        $session->put(self::SESSION_KEY, $supportSessionId);
    }

    public static function forget(Session $session): void
    {
        $session->forget(self::SESSION_KEY);
    }
}
