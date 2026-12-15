<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Pengaturan → Hasil Seleksi (overhaul stage 13, D-156), permission pengumuman.setujui, React page
 * `Pengumuman/PengaturanHasil`: the outcome list (code + label, add, rename; a code used by any admission
 * result, of any year, cannot be removed and shows how many use it), which outcomes need a class, and the note
 * under every result on the status page. Saved through the settings service (setting('Pengumuman.outcomes'),
 * 'Pengumuman.placedOutcomes', 'Pengumuman.resultNote') with one `settings_updated` audit event.
 *
 * Input: `outcomes[<n>][code]`, `outcomes[<n>][label]`, `outcomes[<n>][placed]` (1 when a class is needed) in
 * display order, and `resultNote`. Field errors come back as `errors` (`outcomes`, `outcomes.<n>.code`,
 * `outcomes.<n>.label`, `resultNote`).
 */
class PengaturanHasil extends BaseController
{
    public const CODE_MAX  = 20;
    public const LABEL_MAX = 40;
    public const NOTE_MAX  = 300;
    public const MAX_ROWS  = 12;

    public function index(): ResponseInterface
    {
        $used     = self::usage();
        $placed   = array_map('strval', (array) setting('Pengumuman.placedOutcomes'));
        $outcomes = [];

        foreach ((array) setting('Pengumuman.outcomes') as $code => $label) {
            $outcomes[] = [
                'code'   => (string) $code,
                'label'  => (string) $label,
                'placed' => in_array((string) $code, $placed, true),
                'used'   => $used[(string) $code] ?? 0,
            ];
        }

        return Inertia::render('Pengumuman/PengaturanHasil', [
            'title'       => lang('HasilSeleksi.settings.title'),
            'description' => lang('HasilSeleksi.settings.intro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => 'Pengaturan'],
                ['label' => lang('HasilSeleksi.settings.title')],
            ],
            'outcomes'   => $outcomes,
            'resultNote' => (string) setting('Pengumuman.resultNote'),
            'limits'     => ['code' => self::CODE_MAX, 'label' => self::LABEL_MAX, 'note' => self::NOTE_MAX, 'rows' => self::MAX_ROWS],
            'links'      => ['action' => url_to('hasil-seleksi.pengaturan'), 'results' => url_to('hasil-seleksi')],
        ], lang: ['HasilSeleksi', 'App']);
    }

    public function update(): RedirectResponse
    {
        $rows   = $this->request->getPost('outcomes');
        $rows   = is_array($rows) ? array_values($rows) : [];
        $note   = trim(self::text($this->request->getPost('resultNote')));
        $used   = self::usage();
        $errors = [];

        $outcomes = [];
        $placed   = [];

        if ($rows === []) {
            $errors['outcomes'] = lang('HasilSeleksi.settings.needOne');
        } elseif (count($rows) > self::MAX_ROWS) {
            $errors['outcomes'] = lang('HasilSeleksi.settings.tooMany', [self::MAX_ROWS]);
        }

        foreach ($rows as $n => $row) {
            $row   = is_array($row) ? $row : [];
            $code  = strtolower(trim(self::text($row['code'] ?? '')));
            $label = trim(self::text($row['label'] ?? ''));

            if (preg_match('/\A[a-z][a-z0-9_]{1,' . (self::CODE_MAX - 1) . '}\z/', $code) !== 1) {
                $errors["outcomes.{$n}.code"] = lang('HasilSeleksi.settings.codeInvalid', [self::CODE_MAX]);
            } elseif (isset($outcomes[$code])) {
                $errors["outcomes.{$n}.code"] = lang('HasilSeleksi.settings.codeTaken');
            }

            if ($label === '') {
                $errors["outcomes.{$n}.label"] = lang('HasilSeleksi.settings.labelRequired');
            } elseif (mb_strlen($label) > self::LABEL_MAX) {
                $errors["outcomes.{$n}.label"] = lang('HasilSeleksi.settings.labelTooLong', [self::LABEL_MAX]);
            }

            $outcomes[$code] = $label;

            if (in_array((string) ($row['placed'] ?? ''), ['1', 'true', 'on'], true)) {
                $placed[] = $code;
            }
        }

        foreach ($used as $code => $count) {
            if ($count > 0 && ! array_key_exists($code, $outcomes)) {
                $label              = (string) (((array) setting('Pengumuman.outcomes'))[$code] ?? $code);
                $errors['outcomes'] = lang('HasilSeleksi.settings.inUse', [$label, $count]);
            }
        }

        if (mb_strlen($note) > self::NOTE_MAX) {
            $errors['resultNote'] = lang('HasilSeleksi.settings.noteTooLong', [self::NOTE_MAX]);
        }

        if ($errors !== []) {
            return redirect()->route('hasil-seleksi.pengaturan')->withInput()->with('errors', $errors);
        }

        $old = [];
        $new = [];

        foreach (['outcomes' => $outcomes, 'placedOutcomes' => array_values(array_unique($placed)), 'resultNote' => $note] as $key => $value) {
            $current = setting('Pengumuman.' . $key);

            if ($current !== $value) {
                $old[$key] = $current;
                $new[$key] = $value;
                setting('Pengumuman.' . $key, $value);
            }
        }

        if ($new !== []) {
            service('audit')->log('settings_updated', 'settings', 'Pengumuman', $old, $new, lang('HasilSeleksi.settings.audit'));
        }

        return redirect()->route('hasil-seleksi.pengaturan')->with('message', lang($new === [] ? 'HasilSeleksi.settings.unchanged' : 'HasilSeleksi.settings.saved'));
    }

    /**
     * How many admission results (any year) use each outcome code.
     *
     * @return array<string, int>
     */
    public static function usage(): array
    {
        $out = [];

        foreach (db_connect()->table('admission_results')->select('outcome, COUNT(*) AS n')->groupBy('outcome')->get()->getResultArray() as $row) {
            $out[(string) $row['outcome']] = (int) $row['n'];
        }

        return $out;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
