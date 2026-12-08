<?php

declare(strict_types=1);

namespace Modules\Berkas\Services;

use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\StudentDocumentModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Services\RegistrationStatus;

/**
 * The document area of a registration (registrations.document_status, D-118, D-127). Only required
 * active types count, and only those due for the registration's method (DocumentTypeModel::dueFor):
 *
 * - incomplete: a type due at registration is missing, rejected or needs fixing
 * - pending:    nothing due now is missing, but an upload waits for the committee's check
 * - to_follow:  only types due at re-registration are left
 * - complete:   every counted type was accepted
 *
 * A type the student already handed in and the school accepted in an earlier registration counts as
 * accepted (a paper document is never asked for again).
 */
final class DocumentStatus
{
    public const INCOMPLETE = 'incomplete';
    public const PENDING    = 'pending';
    public const TO_FOLLOW  = 'to_follow';
    public const COMPLETE   = 'complete';

    /**
     * Recomputes and stores the status through RegistrationStatus (history and audit only when it
     * changes). Returns the status, or null for an unknown registration.
     */
    public static function refresh(int $registrationId): ?string
    {
        $registration = model(RegistrationModel::class, false)->withDeleted()->find($registrationId);

        if ($registration === null) {
            return null;
        }

        $documents = model(StudentDocumentModel::class, false);
        $status    = self::compute(
            model(DocumentTypeModel::class, false)->active(),
            $documents->forRegistration($registrationId),
            (string) $registration['method'],
            $documents->acceptedTypesOfStudent((int) $registration['student_id']),
        );

        (new RegistrationStatus())->change($registrationId, 'document_status', $status);

        return $status;
    }

    /**
     * Pure computation, unit-tested.
     *
     * @param list<array<string, mixed>>       $types    active document types
     * @param array<int, array<string, mixed>> $docs     documents of the registration keyed by type id
     * @param list<int>                        $accepted type ids the student handed in earlier (any year)
     */
    public static function compute(array $types, array $docs, string $method, array $accepted = []): string
    {
        $pending  = false;
        $toFollow = false;

        foreach ($types as $type) {
            $typeId = (int) $type['id'];
            $status = $docs[$typeId]['status'] ?? 'belum';

            if ($status === 'diunggah') {
                $pending = true;
            }

            $due = DocumentTypeModel::dueFor($type, $method);

            if (! (bool) $type['is_required'] || $due === 'none' || $status === 'diterima' || in_array($typeId, $accepted, true)) {
                continue;
            }

            if ($status === 'diunggah') {
                continue;
            }

            if ($due === 'reregistration') {
                $toFollow = true;

                continue;
            }

            return self::INCOMPLETE;
        }

        if ($pending) {
            return self::PENDING;
        }

        return $toFollow ? self::TO_FOLLOW : self::COMPLETE;
    }
}
