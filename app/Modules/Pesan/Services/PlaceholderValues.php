<?php

declare(strict_types=1);

namespace Modules\Pesan\Services;

use Modules\Pengumuman\Libraries\PublishedResult;
use Modules\Pesan\Libraries\Placeholders;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestAssignmentModel;

/**
 * Values for the placeholders of a WhatsApp template (D-126, D-158), from one registration as
 * RegistrationModel::withStudent() or RecipientQuery returns it. Only the keys of Placeholders::KEYS are ever
 * produced; income, occupation, NIK and other data of the row are never read.
 *
 * jadwal_tes (Tes on) is the child's test day and time when a seat is given; hasil (Pengumuman on) is the outcome
 * label only while the result is visible to the applicant (Libraries\PublishedResult). Both cost a query per
 * child, so they are only looked up when the template uses them.
 */
final class PlaceholderValues
{
    private readonly bool $tes;
    private readonly bool $pengumuman;
    private readonly string $school;
    private ?string $checkUrl = null;

    public function __construct(?bool $tes = null, ?bool $pengumuman = null)
    {
        $this->tes        = $tes ?? service('modules')->isEnabled('Tes');
        $this->pengumuman = $pengumuman ?? service('modules')->isEnabled('Pengumuman');
        $this->school     = trim((string) setting('School.name'));
    }

    /**
     * The values for one registration. With $used (Placeholders::used() of the body), jadwal_tes and hasil are
     * only looked up when listed.
     *
     * @param array<string, mixed> $registration withStudent() row
     * @param list<string>|null    $used
     *
     * @return array<string, string>
     */
    public function for(array $registration, ?array $used = null): array
    {
        $values = [
            'nama'         => (string) ($registration['full_name'] ?? ''),
            'nomor'        => (string) ($registration['registration_number'] ?? ''),
            'sekolah'      => $this->school,
            'kelas'        => (string) ($registration['class_name'] ?? ''),
            'gelombang'    => (string) ($registration['wave_name'] ?? ''),
            'tahun_ajaran' => (string) ($registration['academic_year'] ?? ''),
            // A fixed path, not url_to(): routes are not loaded in CLI runs (pengumuman:terbitkan fires the result hook).
            'tautan_cek' => $this->checkUrl ??= site_url('cek-status'),
        ];

        $id = (int) ($registration['id'] ?? 0);

        if ($id > 0 && ($used === null || in_array('jadwal_tes', $used, true))) {
            $values['jadwal_tes'] = $this->testSchedule($id);
        }

        if ($id > 0 && ($used === null || in_array('hasil', $used, true))) {
            $values['hasil'] = $this->result($registration);
        }

        return Placeholders::filter($values);
    }

    /**
     * "Sabtu, 12 Juni 2027, 07.30–09.30 WIB", or null when the Tes module is off, the school hides schedules from
     * applicants (Tes.scheduleVisible, D-121, D-159) or there is no seat yet.
     */
    private function testSchedule(int $registrationId): ?string
    {
        if (! $this->tes || ! (bool) setting('Tes.scheduleVisible')) {
            return null;
        }

        $row = model(TestAssignmentModel::class, false)->forRegistration($registrationId);

        if ($row === null) {
            return null;
        }

        helper(['ui', 'locale']);

        return TestSchedule::dayLabel((string) $row['test_date']) . ', ' . TestSchedule::timeLabel((string) $row['starts_at'], (string) $row['ends_at']);
    }

    /**
     * The outcome label while the applicant may see the result, else null (never a draft or a hidden result).
     *
     * @param array<string, mixed> $registration
     */
    private function result(array $registration): ?string
    {
        if (! $this->pengumuman) {
            return null;
        }

        $result = PublishedResult::forRegistration($registration);

        return $result === null ? null : $result['outcomeLabel'];
    }
}
