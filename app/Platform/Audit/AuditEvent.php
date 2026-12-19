<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use App\Support\Enums\HasValues;

/**
 * What happened to an audited record (D-184). Stored as `text` + CHECK in `audit_logs` and `central_audit_logs`.
 * `force_deleted` marks a soft-deleted record that was removed for good (purges, D-147), so it is told apart from a
 * deletion that can still be undone. `imported` marks a bulk load from a bundled list (the reference import, D-211),
 * logged once per run instead of once per row. `exported` marks a download of an applicant list (the Data Pendaftar
 * export, D-252), logged once per file with the filters and row count, never personal data.
 * `signed_in` / `signed_out` record a staff member's or Platform Admin's sign-in
 * and sign-out (R5, D-206), with the account as the audited record.
 * `card_issued` / `card_revoked` / `card_printed` record the registration card (R12, D-035, D-247), with the
 * registration as the audited record; the token itself is never logged.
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
    case Imported = 'imported';
    case Exported = 'exported';
    case SignedIn = 'signed_in';
    case SignedOut = 'signed_out';
    case CardIssued = 'card_issued';
    case CardRevoked = 'card_revoked';
    case CardPrinted = 'card_printed';
}
