<?php

declare(strict_types=1);

namespace Modules\Riwayat\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use App\Models\AuditLogModel;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use Modules\Riwayat\Libraries\AuditPresenter;

/**
 * Audit log viewer (audit.view, overhaul stage 10): read-only React pages `Riwayat/Index` and `Riwayat/Detail`.
 *
 * The list is a server-paged table (TableParams): search in the description, filters `filter[pengguna]` (user id
 * or "sistem"), `filter[kegiatan]` (event) and `filter[data]` (subject type), plus `dari` / `sampai`
 * (YYYY-MM-DD) and `id` (one record) as plain query keys, so a filtered view can be shared. Addresses of the
 * PHP page (`?pengguna=…&kegiatan=…&data=…`) are sent on to the new keys. Values are shown through
 * AuditPresenter: readable labels, hidden secrets, never raw JSON.
 */
class Riwayat extends BaseController
{
    /**
     * Query keys of the PHP page that are table filters now.
     */
    private const LEGACY_FILTERS = ['pengguna', 'kegiatan', 'data'];

    /**
     * Badge colour of AuditPresenter → tone of the React StatusBadge.
     */
    private const TONES = ['green' => 'success', 'blue' => 'info', 'red' => 'danger', 'yellow' => 'warning', 'gray' => 'neutral'];

    public function index(): RedirectResponse|ResponseInterface
    {
        if (($redirect = $this->legacyRedirect()) !== null) {
            return $redirect;
        }

        $presenter             = AuditPresenter::fromConfig();
        [$range, $dateInvalid] = $this->range();
        $subjectId             = mb_substr(trim((string) $this->request->getGet('id')), 0, 64);
        $users                 = $this->userOptions();
        $events                = $this->distinct('event');
        $subjects              = $this->distinct('subject_type');

        $userValues = ['sistem' => 'sistem'];

        foreach (array_keys($users) as $id) {
            $userValues[(string) $id] = (string) $id;
        }

        $table = TableParams::make()
            ->sortable(['waktu' => 'audit_logs.id'], default: '-waktu')
            ->searchable(['audit_logs.description'])
            ->filter('pengguna', static function (BaseBuilder $query, string $value): void {
                $value === 'sistem'
                    ? $query->where('audit_logs.user_id', null)
                    : $query->where('audit_logs.user_id', (int) $value);
            }, $userValues)
            ->filter('kegiatan', 'audit_logs.event', $events)
            ->filter('data', 'audit_logs.subject_type', $subjects)
            ->fromRequest($this->request);

        $entries = function () use ($table, $presenter, $range, $subjectId): array {
            $builder = db_connect()->table('audit_logs')->select('audit_logs.*');

            if ($subjectId !== '') {
                $builder->where('audit_logs.subject_id', $subjectId);
            }

            if ($range['dari'] !== '') {
                $builder->where('audit_logs.created_at >=', $range['dari'] . ' 00:00:00');
            }

            if ($range['sampai'] !== '') {
                $builder->where('audit_logs.created_at <=', $range['sampai'] . ' 23:59:59');
            }

            $result = $table->paginate($builder);
            $rows   = $result['data'];
            $names  = $this->userNames([
                ...array_column($rows, 'user_id'),
                ...array_column(array_filter($rows, static fn (array $r): bool => $r['subject_type'] === 'users'), 'subject_id'),
            ]);

            $result['data'] = array_map(fn (array $row): array => [
                'id'      => (int) $row['id'],
                'time'    => tanggal_indo($row['created_at'], true),
                'who'     => $this->who($row, $names),
                'event'   => $this->event($presenter, (string) $row['event']),
                'subject' => $presenter->subjectName($row['subject_type'], $row['subject_id'], $names),
                'summary' => $presenter->summary($row),
                'url'     => url_to('riwayat.detail', (int) $row['id']),
            ], $rows);

            return $result;
        };

        $subject = null;

        if ($subjectId !== '') {
            $type    = $table->filters()['data'] ?? null;
            $without = array_diff_key((array) $this->request->getGet(), ['id' => true, 'page' => true]);
            $subject = [
                'label'    => $presenter->subjectName($type, $subjectId, $type === 'users' ? $this->userNames([$subjectId]) : []),
                'clearUrl' => url_to('riwayat') . ($without === [] ? '' : '?' . http_build_query($without)),
            ];
        }

        return Inertia::render('Riwayat/Index', [
            'title'       => lang('Riwayat.title'),
            'description' => lang('Riwayat.intro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Riwayat.title')],
            ],
            'entries' => $entries,
            'options' => [
                'users' => [
                    ...array_map(static fn (int $id, string $name): array => ['value' => (string) $id, 'label' => $name], array_keys($users), $users),
                    ['value' => 'sistem', 'label' => lang('Riwayat.system')],
                ],
                'events'   => array_map(static fn (string $event): array => ['value' => $event, 'label' => $presenter->eventLabel($event)], $events),
                'subjects' => array_map(static fn (string $type): array => ['value' => $type, 'label' => $presenter->subjectLabel($type)], $subjects),
            ],
            'range'       => $range,
            'dateInvalid' => $dateInvalid,
            'subject'     => $subject,
            'links'       => ['index' => url_to('riwayat')],
        ], lang: ['Riwayat', 'App']);
    }

    public function show(int $id): ResponseInterface
    {
        $row = model(AuditLogModel::class)->find($id);

        if ($row === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $presenter = AuditPresenter::fromConfig();
        $ids       = [$row['user_id']];

        if ($row['subject_type'] === 'users') {
            $ids[] = $row['subject_id'];
        }

        $names      = $this->userNames($ids);
        $changes    = $presenter->changes($row, $presenter->idNames($row));
        $hasSubject = $row['subject_type'] !== null && $row['subject_id'] !== null;
        $openUrl    = $row['subject_type'] === 'users' && isset($names[(int) $row['subject_id']]) && auth()->user()?->can('pengguna.edit')
            ? url_to('pengguna.ubah', (int) $row['subject_id'])
            : null;

        return Inertia::render('Riwayat/Detail', [
            'title'       => lang('Riwayat.detailTitle'),
            'description' => $presenter->summary($row),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Riwayat.title'), 'url' => url_to('riwayat')],
                ['label' => lang('Riwayat.detailCrumb')],
            ],
            'entry' => [
                'id'      => (int) $row['id'],
                'time'    => tanggal_indo($row['created_at'], true),
                'who'     => $this->who($row, $names),
                'event'   => $this->event($presenter, (string) $row['event']),
                'subject' => $presenter->subjectName($row['subject_type'], $row['subject_id'], $names),
                'ip'      => (string) ($row['ip_address'] ?? ''),
                'device'  => (string) ($row['user_agent'] ?? ''),
                'page'    => empty($row['url']) ? '' : (string) (parse_url((string) $row['url'], PHP_URL_PATH) ?: $row['url']),
            ],
            'changes' => $changes,
            'links'   => [
                'index'          => url_to('riwayat'),
                'subjectHistory' => $hasSubject ? url_to('riwayat') . '?' . http_build_query(['filter' => ['data' => $row['subject_type']], 'id' => $row['subject_id']]) : null,
                'openSubject'    => $openUrl,
            ],
        ], lang: ['Riwayat', 'App']);
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, string>   $names
     */
    private function who(array $row, array $names): string
    {
        return $row['user_id'] === null ? lang('Riwayat.system') : ($names[(int) $row['user_id']] ?? lang('Riwayat.deletedUser', [$row['user_id']]));
    }

    /**
     * @return array{code: string, label: string, tone: string}
     */
    private function event(AuditPresenter $presenter, string $event): array
    {
        return ['code' => $event, 'label' => $presenter->eventLabel($event), 'tone' => self::TONES[$presenter->eventColor($event)] ?? 'neutral'];
    }

    /**
     * The date range from `dari` / `sampai`; a wrong date is left out and reported.
     *
     * @return array{0: array{dari: string, sampai: string}, 1: bool}
     */
    private function range(): array
    {
        $invalid = false;
        $date    = function (string $key) use (&$invalid): string {
            $value = mb_substr(trim((string) $this->request->getGet($key)), 0, 10);

            if ($value === '') {
                return '';
            }

            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

            if ($date === false || $date->format('Y-m-d') !== $value) {
                $invalid = true;

                return '';
            }

            return $value;
        };

        $range = ['dari' => $date('dari'), 'sampai' => $date('sampai')];

        // A reversed range is almost always a slip: swap rather than show nothing.
        if ($range['dari'] !== '' && $range['sampai'] !== '' && $range['dari'] > $range['sampai']) {
            [$range['dari'], $range['sampai']] = [$range['sampai'], $range['dari']];
        }

        return [$range, $invalid];
    }

    /**
     * Addresses of the PHP page (`?pengguna=3&kegiatan=updated`) are sent on to the table's `filter[...]`.
     */
    private function legacyRedirect(): ?RedirectResponse
    {
        $query  = (array) $this->request->getGet();
        $legacy = array_intersect_key($query, array_flip(self::LEGACY_FILTERS));

        if ($legacy === []) {
            return null;
        }

        $query  = array_diff_key($query, $legacy);
        $filter = is_array($query['filter'] ?? null) ? $query['filter'] : [];

        foreach ($legacy as $key => $value) {
            if (is_string($value) && trim($value) !== '' && ! isset($filter[$key])) {
                $filter[$key] = trim($value);
            }
        }

        if ($filter !== []) {
            $query['filter'] = $filter;
        }

        return redirect()->to(url_to('riwayat') . ($query === [] ? '' : '?' . http_build_query($query)));
    }

    /**
     * @param list<mixed> $ids
     *
     * @return array<int, string> user id => display name
     */
    private function userNames(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return [];
        }

        $names = [];

        foreach (db_connect()->table('users')->select('id, username, full_name')->whereIn('id', $ids)->get()->getResultArray() as $user) {
            $names[(int) $user['id']] = (string) ($user['full_name'] ?: $user['username']);
        }

        return $names;
    }

    /**
     * Staff who appear in the log, for the user filter.
     *
     * @return array<int, string>
     */
    private function userOptions(): array
    {
        $rows = db_connect()->table('users')
            ->select('users.id, users.username, users.full_name')
            ->whereIn('users.id', static fn ($sub) => $sub->select('user_id')->distinct()->from('audit_logs')->where('user_id IS NOT NULL'))
            ->orderBy('users.full_name', 'ASC')
            ->get()->getResultArray();

        $options = [];

        foreach ($rows as $user) {
            $options[(int) $user['id']] = (string) ($user['full_name'] ?: $user['username']);
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    private function distinct(string $column): array
    {
        $rows = db_connect()->table('audit_logs')->select($column)->distinct()->where($column . ' IS NOT NULL')->orderBy($column, 'ASC')->get()->getResultArray();

        return array_map('strval', array_column($rows, $column));
    }
}
