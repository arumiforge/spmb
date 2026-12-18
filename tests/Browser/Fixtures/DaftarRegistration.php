<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Console\Commands\Testing\BrowserFixture;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationDraft;

/**
 * TESTING ONLY: reads back a registration of the school (`--school`) by its number, for the registration specs'
 * assertions. Data: `number` (required). Never returns NIK, NISN or the family card number. `found` is false (and the
 * rest empty) when no registration has that number. `drafts` counts the school's drafts left (a sent draft is gone).
 */
final class DaftarRegistration implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $number = is_string($data['number'] ?? null) ? trim($data['number']) : '';
        $registration = Registration::query()->with(['student', 'classType', 'wave'])->where('registration_number', $number)->first();

        if (! $registration instanceof Registration) {
            return ['found' => false, 'number' => $number, 'drafts' => RegistrationDraft::query()->count()];
        }

        $documents = StudentDocument::query()->where('registration_id', $registration->id);

        return [
            'found' => true,
            'number' => $registration->registration_number,
            'fullName' => $registration->student->full_name,
            'classCode' => $registration->classType->code,
            'initialClassCode' => $registration->initial_class_code,
            'waveNumber' => $registration->initial_wave_number,
            'method' => $registration->method->value,
            'channel' => $registration->channel->value,
            'status' => $registration->status->value,
            'possibleDuplicate' => $registration->possible_duplicate,
            'hasAccessToken' => $registration->access_token_hash !== null,
            'documents' => (clone $documents)->count(),
            'uploadedDocuments' => (clone $documents)->whereNotNull('current_version_id')->count(),
            'consents' => $registration->consents()->count(),
            'drafts' => RegistrationDraft::query()->count(),
        ];
    }
}
