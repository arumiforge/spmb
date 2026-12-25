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
 * `test_allocated` / `test_assigned` / `test_moved` / `test_removed` record an applicant's test seat (R14, D-059,
 * D-064), with the registration as the audited record: placed by the automatic allocation, placed by staff, moved to
 * another session, taken away. `sessions_generated` records one run of the session generator (R14), logged once per
 * run with the counts instead of once per session. `test_attendance` records one attendance mark or its undo (R15a,
 * D-268), once per applicant. `score_entered` / `score_approved` / `score_reopened` record one save of an applicant's
 * test values, their approval and their reopening with the reason (R15b, D-155, D-272);
 * `score_published` that they may be shown to the applicant (R17, D-273). The Tes events are listed together in TEST_EVENTS.
 * `announcement_approved` / `announcement_returned` / `announcement_published` record the steps of an announcement
 * (R17, D-156). `result_decided` / `result_approved` / `result_reopened` / `result_attached` / `result_published`
 * record the steps of a selection result, once per applicant with the registration as the audited record.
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
    case TestAllocated = 'test_allocated';
    case TestAssigned = 'test_assigned';
    case TestMoved = 'test_moved';
    case TestRemoved = 'test_removed';
    case SessionsGenerated = 'sessions_generated';
    case TestAttendance = 'test_attendance';
    case ScoreEntered = 'score_entered';
    case ScoreApproved = 'score_approved';
    case ScoreReopened = 'score_reopened';
    case ScorePublished = 'score_published';
    case AnnouncementApproved = 'announcement_approved';
    case AnnouncementReturned = 'announcement_returned';
    case AnnouncementPublished = 'announcement_published';
    case ResultDecided = 'result_decided';
    case ResultApproved = 'result_approved';
    case ResultReopened = 'result_reopened';
    case ResultAttached = 'result_attached';
    case ResultPublished = 'result_published';

    /** The Tes module's events (R14, R15), for filters such as the scheduling history. */
    public const array TEST_EVENTS = [
        self::TestAllocated,
        self::TestAssigned,
        self::TestMoved,
        self::TestRemoved,
        self::SessionsGenerated,
        self::TestAttendance,
        self::ScoreEntered,
        self::ScoreApproved,
        self::ScoreReopened,
        self::ScorePublished,
    ];
}
