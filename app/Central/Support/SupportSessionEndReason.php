<?php

declare(strict_types=1);

namespace App\Central\Support;

/**
 * Why a support session ended (D-209).
 */
enum SupportSessionEndReason: string
{
    /** The Platform Admin signed out. */
    case SignedOut = 'signed_out';
    /** The grant was switched off or reached its end time. */
    case GrantEnded = 'grant_ended';
    /** The school ended this session. */
    case EndedBySchool = 'ended_by_school';
    /** A Platform Admin ended it from the platform panel. */
    case EndedByPlatform = 'ended_by_platform';
    /** No request for longer than the session lifetime. */
    case Expired = 'expired';
}
