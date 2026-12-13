<?php

declare(strict_types=1);

namespace Modules\Asisten\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use Modules\Asisten\Models\QuestionLogModel;

/**
 * Website → Pertanyaan pengunjung (asisten.atur, D-110; React page `Asisten/Admin/Pertanyaan`): what visitors asked the assistant, how it was
 * answered, the most common questions Tanya Jawab did not answer (each with "Jadikan tanya jawab",
 * which opens the Tanya Jawab form with the question filled in) and the log retention setting.
 */
class Pertanyaan extends BaseController
{
    public const RANGES        = [7, 30, 90];
    public const PER_PAGE      = 25;
    public const RETENTION_MIN = 7;
    public const RETENTION_MAX = 730;

    public function index(): ResponseInterface
    {
        $range = (int) $this->request->getGet('rentang');
        $range = in_array($range, self::RANGES, true) ? $range : 30;
        $since = Time::today()->subDays($range - 1)->toDateTimeString();
        $log   = model(QuestionLogModel::class);
        $user  = auth()->user();
        $canQa = $user !== null && $user->can('situs.kelola') && service('modules')->isEnabled('Situs');
        $table = TableParams::make()
            ->sortable(['waktu' => 'created_at'], default: '-waktu')
            ->searchable(['question'])
            ->filter('jenis', 'answered_by', QuestionLogModel::KINDS)
            ->perPage([self::PER_PAGE, 50, 100], self::PER_PAGE)
            ->tiebreaker('id')
            ->fromRequest($this->request);
        $counts = $log->countsSince($since);

        return Inertia::render('Asisten/Admin/Pertanyaan', [
            'title'       => lang('Asisten.logTitle'),
            'description' => lang('Asisten.logIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => 'Website'],
                ['label' => lang('Asisten.logTitle')],
            ],
            'range'  => $range,
            'ranges' => self::RANGES,
            'total'  => array_sum($counts),
            'tiles'  => [
                ['key' => 'qa', 'label' => lang('Asisten.tileQa'), 'value' => $counts['qa']],
                ['key' => 'chip', 'label' => lang('Asisten.tileChip'), 'value' => $counts['chip']],
                ['key' => 'ai', 'label' => lang('Asisten.tileAi'), 'value' => $counts['ai'] + $counts['ai_unknown']],
                ['key' => 'open', 'label' => lang('Asisten.tileOpen'), 'value' => $counts['ai_unknown'] + $counts['none'] + $counts['limit'] + $counts['error']],
            ],
            'top' => array_map(static fn (array $item): array => [
                'question' => $item['question'],
                'count'    => $item['count'],
                'last'     => tanggal_indo($item['last'], true),
                'kinds'    => $item['kinds'],
                'makeQa'   => $canQa ? site_url('admin/tanya-jawab/tambah') . '?' . http_build_query(['pertanyaan' => mb_substr($item['question'], 0, 200)]) : null,
            ], $log->topUnanswered($since)),
            'rows' => static function () use ($table, $since, $canQa): array {
                $model = model(QuestionLogModel::class)->where('created_at >=', $since);

                return $table->paginate($model, static fn (array $row): array => [
                    'id'       => (int) $row['id'],
                    'question' => (string) $row['question'],
                    'kind'     => (string) $row['answered_by'],
                    'when'     => tanggal_indo((string) $row['created_at'], true),
                    'locale'   => strtoupper((string) $row['locale']),
                    'provider' => $row['provider_name'] === null ? null : $row['provider_name']
                        . ($row['tokens_in'] !== null ? ' (' . number_format((int) $row['tokens_in'] + (int) $row['tokens_out'], 0, ',', '.') . ' token)' : ''),
                    'qaUrl' => $row['site_question_id'] !== null && $canQa ? url_to('situs.tanya-jawab.ubah', (int) $row['site_question_id']) : null,
                ]);
            },
            'kinds'     => array_map(static fn (string $kind): array => ['value' => $kind, 'label' => lang('Asisten.kind.' . $kind)], QuestionLogModel::KINDS),
            'retention' => ['retentionDays' => (string) setting('Asisten.retentionDays')],
            'limits'    => ['retentionMin' => self::RETENTION_MIN, 'retentionMax' => self::RETENTION_MAX],
            'links'     => ['retention' => url_to('asisten.pertanyaan.pengaturan')],
        ], lang: ['Asisten', 'App']);
    }

    public function update(): RedirectResponse
    {
        $rules = [
            'retentionDays' => [
                'label'  => lang('Asisten.fieldRetention'),
                'rules'  => 'required|is_natural|greater_than_equal_to[' . self::RETENTION_MIN . ']|less_than_equal_to[' . self::RETENTION_MAX . ']',
                'errors' => array_fill_keys(['required', 'is_natural', 'greater_than_equal_to', 'less_than_equal_to'], lang('Asisten.retentionInvalid', [self::RETENTION_MIN, self::RETENTION_MAX])),
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $days    = (int) $this->request->getPost('retentionDays');
        $current = (int) setting('Asisten.retentionDays');

        if ($current !== $days) {
            setting('Asisten.retentionDays', $days);
            service('audit')->log('settings_updated', 'settings', 'Asisten', ['retentionDays' => $current], ['retentionDays' => $days], 'Lama simpan pertanyaan Tanya Asisten diubah');
            model(QuestionLogModel::class)->prune($days);
        }

        return redirect()->route('asisten.pertanyaan')->with('message', lang('Asisten.saved'));
    }
}
