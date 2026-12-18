<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use App\Support\Enums\HasValues;

/**
 * What happened to an audited record (D-184). Stored as `text` + CHECK in `audit_logs` and `central_audit_logs`.
 * `force_deleted` marks a soft-deleted record that was removed for good (purges, D-147), so it is told apart from a
 * deletion that can still be undone. `signed_in` / `signed_out` record a staff member's or Platform Admin's sign-in
 * and sign-out (R5, D-206), with the account as the audited record.
 */
enum AuditEvent: string
{
    use HasValues;

    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case Restored = 'restored';
    case ForceDeleted = 'force_deleted';
    case SettingChanged = 'setting_changed';
    case SignedIn = 'signed_in';
    case SignedOut = 'signed_out';
}
