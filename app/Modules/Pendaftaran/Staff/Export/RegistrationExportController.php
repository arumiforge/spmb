<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Export;

use App\Central\Models\School;
use App\Modules\Pendaftaran\Staff\Listing\RegistrationFilters;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads Data Pendaftar (`/admin/pendaftar/ekspor`, permission `pendaftar.export`, D-252): the same filters as the
 * list, XLSX by default or CSV with `format=csv`, only the whitelisted columns (ExportColumns). The export is written
 * to the school's audit log first, with the filters and the number of rows but no search text and no personal data.
 * The file is streamed; the rows are read inside the current school again, because the response body is sent after
 * the request has finished (Octane forgets the school then).
 */
final readonly class RegistrationExportController
{
    /** `auditable_type` of an export row in `audit_logs`. */
    public const string AUDITABLE_TYPE = 'registration_export';

    public function __construct(
        private AuditLogger $audit,
        private SchoolTime $time,
    ) {}

    public function __invoke(Request $request): StreamedResponse
    {
        $filters = RegistrationFilters::fromRequest($request);
        $format = ExportFormat::tryFrom($request->string('format')->toString()) ?? ExportFormat::Xlsx;
        $zone = $this->time->zone();
        $school = School::current();
        abort_unless($school instanceof School, 404);

        $this->audit->school(AuditEvent::Exported, self::AUDITABLE_TYPE, null, null, [
            'format' => $format->value,
            'filter' => $filters->forAudit(),
            'baris' => RegistrationExport::count($filters),
        ]);

        $name = sprintf('data-pendaftar-%s.%s', now($zone)->format('Y-m-d'), $format->value);

        return response()->streamDownload(
            static function () use ($school, $filters, $format, $zone): void {
                $school->execute(static fn (): int => RegistrationExport::write($filters, $format, 'php://output', $zone));
            },
            $name,
            ['Content-Type' => $format->contentType(), 'Cache-Control' => 'no-store, private'],
        );
    }
}
