<?php

declare(strict_types=1);

namespace Modules\Pesan\Services;

use Modules\Pesan\Libraries\Placeholders;
use Modules\Pesan\Models\NotificationTemplateModel;

/**
 * Rules of Templat Pesan (D-158): checking a template, its fixed code, and "one active template per automatic
 * event" (switching one on switches the other one of that event off). Every change is audited
 * (notification_template_created / _updated / _deleted); templates are only soft-deleted, so sent messages keep
 * their template.
 */
final class TemplateService
{
    public const NAME_MAX = 100;
    public const CODE_MAX = 40;

    /**
     * Placeholder-like words that point at D-126 data; the error then also says why they cannot be sent.
     */
    private const PRIVATE_HINTS = ['penghasilan', 'gaji', 'pendapatan', 'pekerjaan', 'nik', 'nisn', 'kk', 'wawancara', 'tagihan', 'bayar', 'pembayaran'];

    private NotificationTemplateModel $templates;

    public function __construct(?NotificationTemplateModel $templates = null)
    {
        $this->templates = $templates ?? model(NotificationTemplateModel::class, false);
    }

    /**
     * Cleans and checks posted template fields. Returns [data, errors]; errors use the field names.
     *
     * @param array<string, mixed> $input name, body, event, is_active
     *
     * @return array{0: array{name: string, body: string, event: string|null, is_active: int}, 1: array<string, string>}
     */
    public function check(array $input): array
    {
        $name  = trim((string) preg_replace('/\s+/u', ' ', self::text($input['name'] ?? '')));
        $body  = trim(str_replace("\r\n", "\n", self::text($input['body'] ?? '')));
        $event = trim(self::text($input['event'] ?? ''));
        $data  = [
            'name'      => $name,
            'body'      => $body,
            'event'     => $event === '' ? null : $event,
            'is_active' => in_array(self::text($input['is_active'] ?? ''), ['1', 'true', 'on'], true) ? 1 : 0,
        ];
        $errors = [];

        if ($name === '') {
            $errors['name'] = lang('PesanPengaturan.templates.nameRequired');
        } elseif (mb_strlen($name) > self::NAME_MAX) {
            $errors['name'] = lang('PesanPengaturan.templates.nameTooLong', [self::NAME_MAX]);
        }

        if ($body === '') {
            $errors['body'] = lang('PesanPengaturan.templates.bodyRequired');
        } elseif (mb_strlen($body) > NotificationTemplateModel::BODY_MAX) {
            $errors['body'] = lang('PesanPengaturan.templates.bodyTooLong', [NotificationTemplateModel::BODY_MAX]);
        } elseif (($unknown = Placeholders::unknown($body)) !== []) {
            $errors['body'] = self::unknownMessage($unknown);
        }

        if ($data['event'] !== null && ! array_key_exists($data['event'], NotificationTemplateModel::EVENTS)) {
            $errors['event'] = lang('PesanPengaturan.templates.eventInvalid');
        }

        return [$data, $errors];
    }

    /**
     * "Kode {penghasilan}, {nik} tidak dikenal. …" plus the D-126 sentence when one of them looks like private
     * data.
     *
     * @param list<string> $unknown
     */
    public static function unknownMessage(array $unknown): string
    {
        $codes   = implode(', ', array_map(static fn (string $key): string => '{' . $key . '}', $unknown));
        $message = lang('PesanPengaturan.templates.unknownCodes', [$codes]);

        foreach ($unknown as $key) {
            foreach (self::PRIVATE_HINTS as $hint) {
                if (str_contains($key, $hint)) {
                    return $message . ' ' . lang('PesanPengaturan.templates.privateCodes');
                }
            }
        }

        return $message;
    }

    /**
     * Inserts a template with a code made from its name. Returns [id, names of templates switched off].
     *
     * @param array{name: string, body: string, event: string|null, is_active: int} $data
     *
     * @return array{0: int, 1: list<string>}
     */
    public function create(array $data): array
    {
        $db = $this->templates->db;
        $db->transException(true)->transStart();

        $row = $data + ['code' => $this->uniqueCode($data['name']), 'channel' => 'whatsapp'];
        $this->templates->insert($row);
        $id  = (int) $this->templates->getInsertID();
        $off = $data['is_active'] === 1 && $data['event'] !== null ? $this->switchOthersOff($data['event'], $id) : [];

        $db->transComplete();

        service('audit')->log('notification_template_created', 'notification_templates', $id, null, self::auditValues($row), lang('PesanPengaturan.templates.auditCreated', [$data['name']]));

        return [$id, $off];
    }

    /**
     * Saves changes (the code stays). Returns [changed, names of templates switched off].
     *
     * @param array<string, mixed>                                                      $before
     * @param array{name?: string, body?: string, event?: string|null, is_active?: int} $data
     *
     * @return array{0: bool, 1: list<string>}
     */
    public function update(array $before, array $data): array
    {
        $id          = (int) $before['id'];
        [$old, $new] = service('audit')->diff(self::auditValues($before), self::auditValues($data));

        if ($new === []) {
            return [false, []];
        }

        $db = $this->templates->db;
        $db->transException(true)->transStart();

        $this->templates->update($id, $data);
        $event  = array_key_exists('event', $data) ? $data['event'] : ($before['event'] ?? null);
        $active = (int) ($data['is_active'] ?? $before['is_active']) === 1;
        $off    = $active && $event !== null ? $this->switchOthersOff((string) $event, $id) : [];

        $db->transComplete();

        service('audit')->log('notification_template_updated', 'notification_templates', $id, $old, $new, lang('PesanPengaturan.templates.auditUpdated', [(string) ($data['name'] ?? $before['name'])]));

        return [true, $off];
    }

    /**
     * Soft delete: messages already queued or sent keep their template row.
     *
     * @param array<string, mixed> $template
     */
    public function delete(array $template): void
    {
        $this->templates->delete((int) $template['id']);
        service('audit')->log('notification_template_deleted', 'notification_templates', (int) $template['id'], self::auditValues($template), null, lang('PesanPengaturan.templates.auditDeleted', [(string) $template['name']]));
    }

    /**
     * Active template of each automatic event: event => [id, name].
     *
     * @return array<string, array{id: int, name: string}>
     */
    public function activeByEvent(): array
    {
        $out = [];

        foreach (array_keys(NotificationTemplateModel::EVENTS) as $event) {
            $row = $this->templates->activeFor($event);

            if ($row !== null) {
                $out[$event] = ['id' => (int) $row['id'], 'name' => (string) $row['name']];
            }
        }

        return $out;
    }

    /**
     * A code from the name ("Pesan umum" → "pesan_umum"), unique also against deleted templates.
     */
    public function uniqueCode(string $name): string
    {
        $base = strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '_', (string) (function_exists('transliterator_transliterate') ? transliterator_transliterate('Any-Latin; Latin-ASCII', $name) : $name)));
        $base = trim($base, '_');
        $base = $base === '' ? 'templat' : $base;
        $base = rtrim(substr($base, 0, self::CODE_MAX - 4), '_');

        $taken = array_column($this->templates->builder()->select('code')->like('code', $base, 'after')->get()->getResultArray(), 'code');
        $code  = $base;

        for ($n = 2; in_array($code, $taken, true); $n++) {
            $code = $base . '_' . $n;
        }

        return $code;
    }

    /**
     * Switches off every other active template of $event; each is audited. Returns their names.
     *
     * @return list<string>
     */
    private function switchOthersOff(string $event, int $keepId): array
    {
        $others = $this->templates->where('event', $event)->where('is_active', 1)->where('id !=', $keepId)->findAll();
        $names  = [];

        foreach ($others as $row) {
            $this->templates->update((int) $row['id'], ['is_active' => 0]);
            service('audit')->log('notification_template_updated', 'notification_templates', (int) $row['id'], ['is_active' => 1], ['is_active' => 0], lang('PesanPengaturan.templates.auditSwitched', [(string) $row['name']]));
            $names[] = (string) $row['name'];
        }

        return $names;
    }

    /**
     * Columns shown in the audit log.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function auditValues(array $row): array
    {
        $values = array_intersect_key($row, array_flip(['name', 'body', 'event', 'is_active']));

        if (array_key_exists('is_active', $values)) {
            $values['is_active'] = (int) $values['is_active'];
        }

        return $values;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
