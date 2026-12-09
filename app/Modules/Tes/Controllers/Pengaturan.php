<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Placement test settings (setting('Tes.*'), app/Config/Tes.php): schedule
 * shown to applicants (D-062), who is scheduled automatically (D-060),
 * applicant instructions and the generator's default session length.
 * Changes are audited as one `settings_updated` event, like other settings pages. React page Tes/Pengaturan;
 * the client rules are in Pages/settings-schema.ts (same limits as below).
 */
class Pengaturan extends BaseController
{
    public const INSTRUCTIONS_MAX = 500;
    public const DURATION_MIN     = 30;
    public const DURATION_MAX     = 480;

    public function index(): ResponseInterface
    {
        $options = [];

        foreach (self::statuses() as $code => $label) {
            $options[] = ['value' => $code, 'label' => $label];
        }

        return Inertia::render('Tes/Pengaturan', [
            'title'       => lang('TesJadwal.settingsTitle'),
            'description' => lang('TesJadwal.settingsIntro'),
            'breadcrumbs' => [['label' => lang('App.dashboard'), 'url' => site_url('admin')], ['label' => 'Pengaturan'], ['label' => 'Tes']],
            'values'      => [
                'scheduleVisible'          => (bool) setting('Tes.scheduleVisible'),
                'instructions'             => (string) setting('Tes.instructions'),
                'eligibleStatuses'         => array_values(array_intersect(array_keys(self::statuses()), (array) setting('Tes.eligibleStatuses'))),
                'requireCompleteDocuments' => (bool) setting('Tes.requireCompleteDocuments'),
                'defaultDurationMinutes'   => (string) setting('Tes.defaultDurationMinutes'),
            ],
            'statuses' => $options,
            'limits'   => ['instructions' => self::INSTRUCTIONS_MAX, 'durationMin' => self::DURATION_MIN, 'durationMax' => self::DURATION_MAX],
            'action'   => url_to('tes.pengaturan'),
        ], lang: ['TesJadwal', 'App']);
    }

    public function update(): RedirectResponse
    {
        $rules = [
            'instructions'           => ['label' => lang('TesJadwal.instructions'), 'rules' => 'permit_empty|max_length[' . self::INSTRUCTIONS_MAX . ']', 'errors' => ['max_length' => lang('TesJadwal.instructionsTooLong', [self::INSTRUCTIONS_MAX])]],
            'defaultDurationMinutes' => ['label' => lang('TesJadwal.defaultDuration'), 'rules' => 'required|is_natural|greater_than_equal_to[' . self::DURATION_MIN . ']|less_than_equal_to[' . self::DURATION_MAX . ']', 'errors' => array_fill_keys(['required', 'is_natural', 'greater_than_equal_to', 'less_than_equal_to'], lang('TesJadwal.defaultDurationError', [self::DURATION_MIN, self::DURATION_MAX]))],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $posted   = array_map('strval', (array) $this->request->getPost('eligibleStatuses'));
        $eligible = array_values(array_intersect(array_keys(self::statuses()), $posted));

        if ($eligible === []) {
            return redirect()->back()->withInput()->with('errors', ['eligibleStatuses' => lang('TesJadwal.eligibleNone')]);
        }

        $values = [
            'scheduleVisible'          => $this->request->getPost('scheduleVisible') === '1',
            'eligibleStatuses'         => $eligible,
            'requireCompleteDocuments' => $this->request->getPost('requireCompleteDocuments') === '1',
            'instructions'             => trim((string) $this->request->getPost('instructions')),
            'defaultDurationMinutes'   => (int) $this->request->getPost('defaultDurationMinutes'),
        ];

        $old = [];
        $new = [];

        foreach ($values as $key => $value) {
            $current = setting('Tes.' . $key);

            if ($current !== $value) {
                $old[$key] = $current;
                $new[$key] = $value;
                setting('Tes.' . $key, $value);
            }
        }

        if ($new !== []) {
            service('audit')->log('settings_updated', 'settings', 'Tes', $old, $new, lang('TesJadwal.settingsAudit'));
        }

        return redirect()->route('tes.pengaturan')->with('message', lang('TesJadwal.settingsSaved'));
    }

    /**
     * Applicant statuses that may be scheduled: every status except cancelled.
     *
     * @return array<string, string> code => label
     */
    private static function statuses(): array
    {
        $statuses = (array) lang('Status.applicant');
        unset($statuses['cancelled']);

        return $statuses;
    }
}
