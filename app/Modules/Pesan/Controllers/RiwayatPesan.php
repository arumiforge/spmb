<?php

declare(strict_types=1);

namespace Modules\Pesan\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Models\NotificationBatchModel;
use Modules\Pesan\Models\NotificationModel;

/**
 * Riwayat Pesan (admin/pesan/riwayat, permission pesan.kirim; D-125, D-158): every send-out newest first with its
 * counts per delivery state (React page `Pesan/RiwayatPesan`), one send-out with its messages
 * (`Pesan/RiwayatPesanDetail`), and the actions on them: send a failed message again (one, or every failed one of
 * a send-out) and cancel the messages of a scheduled send-out that are still waiting.
 */
class RiwayatPesan extends BaseController
{
    public const COUNT_COLUMNS = ['queued', 'sending', 'sent', 'delivered', 'read', 'failed'];

    public function index(): ResponseInterface
    {
        $table = TableParams::make()
            ->sortable(['dibuat' => 'b.created_at', 'jadwal' => 'b.scheduled_at'], default: '-dibuat')
            ->searchable(['b.title', 't.name'])
            ->filter('jenis', 'b.kind', [NotificationBatchModel::MANUAL, NotificationBatchModel::EVENT])
            ->tiebreaker('b.id')
            ->fromRequest($this->request);

        $response = Inertia::render('Pesan/RiwayatPesan', [
            'title'       => lang('Pesan.historyTitle'),
            'description' => lang('Pesan.historyIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Pesan.breadcrumb')],
                ['label' => lang('Pesan.historyTitle')],
            ],
            'batches' => fn (): array => $table->paginate($this->batches(), self::batchRow(...)),
            'kinds'   => array_map(static fn (string $kind): array => ['value' => $kind, 'label' => lang('Pesan.kinds.' . $kind)], [NotificationBatchModel::MANUAL, NotificationBatchModel::EVENT]),
            'links'   => ['send' => url_to('kirim-pesan')],
        ], lang: ['Pesan', 'PesanStatus', 'App']);

        return $response->setHeader('Cache-Control', 'private, no-store');
    }

    public function show(int $id): ResponseInterface
    {
        $batch = $this->batches()->where('b.id', $id)->get(1)->getRowArray()
            ?: throw PageNotFoundException::forPageNotFound(lang('Pesan.notFound'));
        $row   = self::batchRow($batch);
        $table = TableParams::make()
            ->sortable(['nama' => 's.full_name', 'nomor' => 'r.registration_number', 'status' => 'n.status'], default: 'nama')
            ->searchable(['s.full_name', 'r.registration_number'])
            ->filter('status', 'n.status', array_keys(NotificationModel::STATUSES))
            ->tiebreaker('n.id')
            ->fromRequest($this->request);

        $failed  = $this->retryable($id);
        $waiting = $this->cancellable($batch);

        $response = Inertia::render('Pesan/RiwayatPesanDetail', [
            'title'       => (string) $batch['title'],
            'description' => lang('Pesan.batchIntro', [(string) ($batch['template_name'] ?? lang('Pesan.templateDeleted')), $row['createdAt']]),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Pesan.historyTitle'), 'url' => url_to('riwayat-pesan')],
                ['label' => (string) $batch['title']],
            ],
            'batch'    => $row + ['failed' => $failed, 'waiting' => $waiting],
            'messages' => static fn (): array => $table->paginate(self::messageQuery()->where('n.batch_id', $id), self::messageRow(...)),
            'statuses' => array_map(static fn (string $s): array => ['value' => $s, 'label' => lang('PesanStatus.status.' . $s)], array_keys(NotificationModel::STATUSES)),
            'provider' => ['connected' => Drivers::connected()],
            'links'    => [
                'back'     => url_to('riwayat-pesan'),
                'retryAll' => $failed > 0 ? url_to('riwayat-pesan.ulang-semua', $id) : null,
                'cancel'   => $waiting > 0 ? url_to('riwayat-pesan.batalkan', $id) : null,
            ],
        ], lang: ['Pesan', 'PesanStatus', 'App']);

        return $response->setHeader('Cache-Control', 'private, no-store');
    }

    /**
     * POST admin/pesan/(:num)/kirim-ulang: a failed message goes back to the queue (attempts from 0). With
     * `dari=pendaftar` the way back is the registration's Pesan tab.
     */
    public function retry(int $id): RedirectResponse
    {
        $message = model(NotificationModel::class, false)->find($id)
            ?? throw PageNotFoundException::forPageNotFound(lang('Pesan.messageNotFound'));
        $back = $this->backFrom($message);

        if (! Drivers::connected()) {
            return $back->with('error', lang('Pesan.noProviderSend'));
        }

        if ($message['status'] !== NotificationModel::FAILED) {
            return $back->with('error', lang('Pesan.retryNotFailed'));
        }

        $this->requeue(db_connect()->table('notifications')->where('id', $id)->where('status', NotificationModel::FAILED));
        service('audit')->log('notification_retried', 'notifications', $id, ['status' => NotificationModel::FAILED, 'error' => $message['error']], ['status' => NotificationModel::QUEUED], lang('Pesan.audit.retried'));

        $name = db_connect()->table('registrations r')->select('s.full_name')->join('students s', 's.id = r.student_id')
            ->where('r.id', (int) $message['registration_id'])->get(1)->getRowArray();

        return $back->with('message', lang('Pesan.retried', [(string) ($name['full_name'] ?? $message['recipient_phone'])]));
    }

    /**
     * POST admin/pesan/riwayat/(:num)/kirim-ulang: every failed message of the send-out (not the cancelled ones).
     */
    public function retryBatch(int $id): RedirectResponse
    {
        $this->findBatch($id);
        $back = redirect()->route('riwayat-pesan.detail', [$id]);

        if (! Drivers::connected()) {
            return $back->with('error', lang('Pesan.noProviderSend'));
        }

        $builder = db_connect()->table('notifications')->where('batch_id', $id)->where('status', NotificationModel::FAILED)
            ->groupStart()->where('error', null)->orWhere('error <>', lang('Pesan.cancelledError'))->groupEnd();
        $count = $this->requeue($builder);

        if ($count === 0) {
            return $back->with('error', lang('Pesan.retryNothing'));
        }

        service('audit')->log('notification_retried', 'notification_batches', $id, null, ['status' => NotificationModel::QUEUED, 'count' => $count], lang('Pesan.audit.retriedAll', [$count]));

        return $back->with('message', lang('Pesan.retriedAll', [$count]));
    }

    /**
     * POST admin/pesan/riwayat/(:num)/batalkan: the waiting messages of a scheduled send-out are marked failed with
     * the error "Dibatalkan" and never sent.
     */
    public function cancel(int $id): RedirectResponse
    {
        $batch = $this->findBatch($id);
        $back  = redirect()->route('riwayat-pesan.detail', [$id]);

        if ($batch['scheduled_at'] === null) {
            return $back->with('error', lang('Pesan.cancelNothing'));
        }

        db_connect()->table('notifications')->where('batch_id', $id)->where('status', NotificationModel::QUEUED)->update([
            'status'          => NotificationModel::FAILED,
            'error'           => lang('Pesan.cancelledError'),
            'next_attempt_at' => null,
            'updated_at'      => Time::now()->toDateTimeString(),
        ]);
        $count = db_connect()->affectedRows();

        if ($count === 0) {
            return $back->with('error', lang('Pesan.cancelNothing'));
        }

        service('audit')->log('notification_cancelled', 'notification_batches', $id, ['status' => NotificationModel::QUEUED], ['status' => NotificationModel::FAILED, 'count' => $count], lang('Pesan.audit.cancelled', [$count]));

        return $back->with('message', lang('Pesan.cancelled', [$count]));
    }

    /**
     * A phone number with every digit but the last four hidden: "•••••••••7001".
     */
    public static function maskPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (strlen($digits) <= 4) {
            return $digits;
        }

        return str_repeat('•', strlen($digits) - 4) . substr($digits, -4);
    }

    /**
     * One message for the log tables (Riwayat Pesan, the Pesan tab).
     *
     * @param array<string, mixed> $m messages() row
     *
     * @return array<string, mixed>
     */
    public static function messageRow(array $m): array
    {
        helper('ui');
        $time  = static fn (mixed $v): ?string => empty($v) ? null : tanggal_indo((string) $v, true);
        $retry = $m['status'] === NotificationModel::FAILED;

        return [
            'id'              => (int) $m['id'],
            'name'            => (string) ($m['full_name'] ?? '–'),
            'number'          => (string) ($m['registration_number'] ?? ''),
            'phone'           => self::maskPhone((string) $m['recipient_phone']),
            'template'        => (string) ($m['template_name'] ?? lang('Pesan.templateDeleted')),
            'status'          => (string) $m['status'],
            'statusLabel'     => lang('PesanStatus.status.' . $m['status']),
            'attempts'        => (int) $m['attempts'],
            'error'           => $m['error'] === null || $m['error'] === '' ? null : (string) $m['error'],
            'createdAt'       => (string) $time($m['created_at']),
            'scheduledAt'     => $time($m['scheduled_at']),
            'nextAttemptAt'   => $m['status'] === NotificationModel::QUEUED ? $time($m['next_attempt_at']) : null,
            'sentAt'          => $time($m['sent_at']),
            'deliveredAt'     => $time($m['delivered_at']),
            'readAt'          => $time($m['read_at']),
            'retryUrl'        => $retry ? url_to('riwayat-pesan.ulang', (int) $m['id']) : null,
            'batchUrl'        => $m['batch_id'] === null ? null : url_to('riwayat-pesan.detail', (int) $m['batch_id']),
            'registrationUrl' => $m['registration_id'] === null ? null : url_to('pendaftar.detail', (int) $m['registration_id']),
        ];
    }

    /**
     * Messages joined with the child's name and number and the template name.
     */
    public static function messageQuery(): BaseBuilder
    {
        return db_connect()->table('notifications n')
            ->select('n.*, s.full_name, r.registration_number, t.name AS template_name')
            ->join('registrations r', 'r.id = n.registration_id', 'left')
            ->join('students s', 's.id = r.student_id', 'left')
            ->join('notification_templates t', 't.id = n.template_id', 'left');
    }

    /**
     * Batches with the template name, the staff member and the counts per state.
     */
    private function batches(): BaseBuilder
    {
        $db     = db_connect();
        $counts = implode(', ', array_map(static fn (string $s): string => "SUM(status = '{$s}') AS c_{$s}", self::COUNT_COLUMNS));
        $table  = $db->prefixTable('notifications');

        return $db->table('notification_batches b')
            ->select('b.*, t.name AS template_name, u.full_name AS user_name, u.username AS user_login')
            ->select(implode(', ', array_map(static fn (string $s): string => "COALESCE(c.c_{$s}, 0) AS c_{$s}", self::COUNT_COLUMNS)) . ', COALESCE(c.messages, 0) AS messages', false)
            ->join('notification_templates t', 't.id = b.template_id', 'left')
            ->join('users u', 'u.id = b.created_by', 'left')
            ->join("(SELECT batch_id, COUNT(*) AS messages, {$counts} FROM {$table} WHERE batch_id IS NOT NULL GROUP BY batch_id) c", 'c.batch_id = b.id', 'left', false);
    }

    /**
     * @param array<string, mixed> $b batches() row
     *
     * @return array<string, mixed>
     */
    private static function batchRow(array $b): array
    {
        helper('ui');
        $counts = [];

        foreach (self::COUNT_COLUMNS as $status) {
            $counts[$status] = (int) $b['c_' . $status];
        }

        $who = trim((string) ($b['user_name'] ?? ''));

        return [
            'id'          => (int) $b['id'],
            'title'       => (string) $b['title'],
            'template'    => (string) ($b['template_name'] ?? lang('Pesan.templateDeleted')),
            'kind'        => (string) $b['kind'],
            'kindLabel'   => lang('Pesan.kinds.' . $b['kind']),
            'by'          => $b['created_by'] === null ? lang('Pesan.bySystem') : ($who !== '' ? $who : (string) $b['user_login']),
            'createdAt'   => tanggal_indo((string) $b['created_at'], true),
            'scheduledAt' => empty($b['scheduled_at']) ? null : tanggal_indo((string) $b['scheduled_at'], true),
            'total'       => (int) $b['total'],
            'skipped'     => (int) $b['skipped'],
            'messages'    => (int) $b['messages'],
            'counts'      => $counts,
            'url'         => url_to('riwayat-pesan.detail', (int) $b['id']),
        ];
    }

    /**
     * Failed messages of the batch that "Kirim ulang semua" would take (cancelled ones stay).
     */
    private function retryable(int $batchId): int
    {
        return db_connect()->table('notifications')->where('batch_id', $batchId)->where('status', NotificationModel::FAILED)
            ->groupStart()->where('error', null)->orWhere('error <>', lang('Pesan.cancelledError'))->groupEnd()
            ->countAllResults();
    }

    /**
     * Waiting messages of a scheduled batch ("Batalkan").
     *
     * @param array<string, mixed> $batch
     */
    private function cancellable(array $batch): int
    {
        if (empty($batch['scheduled_at'])) {
            return 0;
        }

        return db_connect()->table('notifications')->where('batch_id', (int) $batch['id'])->where('status', NotificationModel::QUEUED)->countAllResults();
    }

    /**
     * Back to the queue: status queued, attempts 0, no error, no wait, no schedule. Returns the number of messages.
     */
    private function requeue(BaseBuilder $builder): int
    {
        $builder->update([
            'status'          => NotificationModel::QUEUED,
            'attempts'        => 0,
            'error'           => null,
            'next_attempt_at' => null,
            'scheduled_at'    => null,
            'locked_at'       => null,
            'updated_at'      => Time::now()->toDateTimeString(),
        ]);

        return db_connect()->affectedRows();
    }

    /**
     * @return array<string, mixed>
     */
    private function findBatch(int $id): array
    {
        return model(NotificationBatchModel::class, false)->find($id)
            ?? throw PageNotFoundException::forPageNotFound(lang('Pesan.notFound'));
    }

    /**
     * @param array<string, mixed> $message
     */
    private function backFrom(array $message): RedirectResponse
    {
        if ($this->request->getPost('dari') === 'pendaftar' && $message['registration_id'] !== null) {
            return redirect()->to(url_to('pendaftar.detail', (int) $message['registration_id']) . '#pesan');
        }

        return $message['batch_id'] === null
            ? redirect()->route('riwayat-pesan')
            : redirect()->route('riwayat-pesan.detail', [(int) $message['batch_id']]);
    }
}
