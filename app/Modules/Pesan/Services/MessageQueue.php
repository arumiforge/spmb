<?php

declare(strict_types=1);

namespace Modules\Pesan\Services;

use CodeIgniter\I18n\Time;
use Modules\Pendaftaran\Services\WhatsAppLinks;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Libraries\Placeholders;
use Modules\Pesan\Models\NotificationBatchModel;
use Modules\Pesan\Models\NotificationModel;
use Modules\Pesan\Models\NotificationTemplateModel;

/**
 * Puts WhatsApp messages in the queue (D-125, D-158): one notification_batches row per send-out and one
 * notifications row per child with a valid number, rendered from the template with PlaceholderValues (the closed
 * placeholder list only, D-126). The worker (QueueWorker, `pesan:kirim`) sends them.
 *
 * The dedupe key (template + registration + event) is unique and rows are inserted with INSERT IGNORE, so the same
 * message is never queued twice and a duplicate never throws, which matters inside the transactions of the hooks.
 * A manual send-out uses `batch:<id>` as the event. Without a connected provider nothing is queued.
 *
 * Not final: tests replace it to check that a failing queue never undoes a registration or a publication.
 */
class MessageQueue
{
    public const CHUNK = 100;

    public function __construct(private readonly ?PlaceholderValues $values = null)
    {
    }

    /**
     * A send-out from Kirim Pesan. Returns the batch with what was queued, or null without a provider.
     *
     * @param array<string, mixed>       $template    notification_templates row
     * @param list<array<string, mixed>> $rows        RecipientQuery::rows()
     * @param array<string, mixed>       $audience    as chosen (filters or picked ids), stored with the batch
     * @param string|null                $scheduledAt 'Y-m-d H:i:s' in the future, or null for now
     * @param string|null                $token       the screen's one-time key: a second post with it is ignored
     *
     * @return array{batchId: int, queued: int, skipped: int, total: int, existing: bool}|null
     */
    public function queueManual(array $template, array $rows, array $audience, ?string $scheduledAt, ?int $createdBy, ?string $token = null): ?array
    {
        if (! Drivers::connected()) {
            return null;
        }

        if ($token !== null && ($existing = $this->batchByToken($token, $createdBy)) !== null) {
            return ['batchId' => (int) $existing['id'], 'queued' => 0, 'skipped' => 0, 'total' => (int) $existing['total'], 'existing' => true];
        }

        $db = db_connect();
        $db->transStart();

        $batchId = $this->createBatch($template, NotificationBatchModel::MANUAL, null, (string) $template['name'], $audience + ($token === null ? [] : ['token' => $token]), $scheduledAt, $createdBy);
        $result  = $this->insertMessages($template, $rows, 'batch:' . $batchId, $batchId, $scheduledAt, $createdBy);
        $this->finishBatch($batchId, count($rows), count($rows) - $result['queued']);

        service('audit')->log('notification_batch_created', 'notification_batches', $batchId, null, [
            'template'     => (string) $template['name'],
            'audience'     => $audience,
            'total'        => count($rows),
            'queued'       => $result['queued'],
            'skipped'      => count($rows) - $result['queued'],
            'scheduled_at' => $scheduledAt,
        ], lang('Pesan.audit.batch', [(string) $template['name'], $result['queued']]), $createdBy);

        $db->transComplete();

        return ['batchId' => $batchId, 'queued' => $result['queued'], 'skipped' => count($rows) - $result['queued'], 'total' => count($rows), 'existing' => false];
    }

    /**
     * Messages of an automatic event (registration received, result published) for these children. Children that
     * already have this template's message for the event are skipped; when none is left no batch is made.
     *
     * @param array<string, mixed>       $template notification_templates row with `event`
     * @param list<array<string, mixed>> $rows     withStudent()/listing() rows
     *
     * @return array{batchId: int, queued: int, skipped: int, total: int}|null
     */
    public function queueEvent(array $template, string $event, array $rows, ?string $title = null): ?array
    {
        if ($rows === [] || ! Drivers::connected()) {
            return null;
        }

        $keys = [];

        foreach ($rows as $row) {
            $keys[(int) $row['id']] = NotificationModel::dedupeKey($template['id'], $row['id'], $event);
        }

        $known = array_column(
            db_connect()->table('notifications')->select('dedupe_key')->whereIn('dedupe_key', array_values($keys))->get()->getResultArray(),
            'dedupe_key',
        );
        $fresh = array_values(array_filter($rows, static fn (array $row): bool => ! in_array($keys[(int) $row['id']], $known, true)));

        if ($fresh === []) {
            return null;
        }

        $title ??= (string) (NotificationTemplateModel::EVENTS[$event] ?? $template['name']);
        $batchId = $this->createBatch($template, NotificationBatchModel::EVENT, $event, $title, ['event' => $event, 'ids' => array_map(static fn (array $r): int => (int) $r['id'], $fresh)], null, null);
        $result  = $this->insertMessages($template, $fresh, $event, $batchId, null, null);

        if ($result['queued'] === 0) {
            db_connect()->table('notification_batches')->where('id', $batchId)->delete();

            return null;
        }

        $this->finishBatch($batchId, count($fresh), count($fresh) - $result['queued']);

        return ['batchId' => $batchId, 'queued' => $result['queued'], 'skipped' => count($fresh) - $result['queued'], 'total' => count($fresh)];
    }

    /**
     * The rendered message for one child: [number or null, body, payload].
     *
     * @param array<string, mixed> $template
     * @param array<string, mixed> $row
     *
     * @return array{phone: string|null, body: string, payload: array<string, string>}
     */
    public function render(array $template, array $row): array
    {
        $body   = (string) $template['body'];
        $values = ($this->values ?? new PlaceholderValues())->for($row, Placeholders::used($body));

        return [
            'phone'   => WhatsAppLinks::normalise((string) ($row['contact_phone'] ?? '')),
            'body'    => Placeholders::render($body, $values),
            'payload' => $values,
        ];
    }

    /**
     * A manual batch made earlier with this one-time key by the same person, or null.
     *
     * @return array<string, mixed>|null
     */
    public function batchByToken(string $token, ?int $createdBy): ?array
    {
        $db      = db_connect();
        $builder = $db->table('notification_batches')
            ->where('kind', NotificationBatchModel::MANUAL)
            ->where("JSON_UNQUOTE(JSON_EXTRACT(audience, '$.token')) = " . $db->escape($token), null, false);
        $createdBy === null ? $builder->where('created_by', null) : $builder->where('created_by', $createdBy);

        $row = $builder->orderBy('id', 'DESC')->get(1)->getRowArray();

        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $template
     * @param array<string, mixed> $audience
     */
    private function createBatch(array $template, string $kind, ?string $event, string $title, array $audience, ?string $scheduledAt, ?int $createdBy): int
    {
        $now = Time::now()->toDateTimeString();
        db_connect()->table('notification_batches')->insert([
            'template_id'  => (int) $template['id'],
            'kind'         => $kind,
            'event'        => $event,
            'title'        => mb_substr($title, 0, 150),
            'audience'     => json_encode($audience, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'total'        => 0,
            'skipped'      => 0,
            'scheduled_at' => $scheduledAt,
            'created_by'   => $createdBy,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        return (int) db_connect()->insertID();
    }

    private function finishBatch(int $batchId, int $total, int $skipped): void
    {
        db_connect()->table('notification_batches')->where('id', $batchId)->update([
            'total'      => $total,
            'skipped'    => $skipped,
            'updated_at' => Time::now()->toDateTimeString(),
        ]);
    }

    /**
     * @param array<string, mixed>       $template
     * @param list<array<string, mixed>> $rows
     *
     * @return array{queued: int}
     */
    private function insertMessages(array $template, array $rows, string $event, int $batchId, ?string $scheduledAt, ?int $createdBy): array
    {
        $now    = Time::now()->toDateTimeString();
        $queued = 0;

        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            $insert = [];

            foreach ($chunk as $row) {
                $message = $this->render($template, $row);

                if ($message['phone'] === null) {
                    continue;
                }

                $insert[] = [
                    'batch_id'        => $batchId,
                    'template_id'     => (int) $template['id'],
                    'registration_id' => (int) $row['id'],
                    'recipient_phone' => $message['phone'],
                    'payload'         => json_encode($message['payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'body'            => $message['body'],
                    'status'          => NotificationModel::QUEUED,
                    'attempts'        => 0,
                    'dedupe_key'      => NotificationModel::dedupeKey($template['id'], $row['id'], $event),
                    'scheduled_at'    => $scheduledAt,
                    'created_by'      => $createdBy,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
            }

            if ($insert !== []) {
                $queued += (int) db_connect()->table('notifications')->ignore(true)->insertBatch($insert);
            }
        }

        return ['queued' => $queued];
    }
}
