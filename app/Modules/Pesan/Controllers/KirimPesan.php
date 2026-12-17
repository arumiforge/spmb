<?php

declare(strict_types=1);

namespace Modules\Pesan\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use DateTimeImmutable;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Services\WhatsAppLinks;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Models\NotificationTemplateModel;
use Modules\Pesan\Services\MessageQueue;
use Modules\Pesan\Services\RecipientQuery;

/**
 * Kirim Pesan (admin/pesan, permission pesan.kirim; D-125, D-158), React page `Pesan/KirimPesan`: choose an active
 * template, the recipients (filters or picked children), check the count, the children that are skipped and one
 * rendered example, then send now or at a later time. The choice lives in the query string (`templat`,
 * `filter[<key>]`, `pilih`), so the page reloads only the preview props while staff move through the steps.
 *
 * Without a connected provider nothing is queued: the page lists the recipients with a "Buka WhatsApp" button
 * each (ready message, D-125 step 1, D-139).
 */
class KirimPesan extends BaseController
{
    public const FALLBACK_PER_PAGE = 20;

    public function index(): ResponseInterface
    {
        $query     = new RecipientQuery();
        $get       = (array) $this->request->getGet();
        $audience  = $query->audience($get);
        $templates = model(NotificationTemplateModel::class, false)->activeList();
        $template  = self::pickTemplate($templates, $get['templat'] ?? null);
        $driver    = Drivers::current();
        $year      = model(AcademicYearModel::class, false)->current();
        $user      = auth()->user();

        $response = Inertia::render('Pesan/KirimPesan', [
            'title'       => lang('Pesan.title'),
            'description' => $year === null ? lang('Pesan.introNoYear') : lang('Pesan.intro', [$year['code']]),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Pesan.breadcrumb')],
                ['label' => lang('Pesan.title')],
            ],
            'templates' => array_map(static fn (array $t): array => [
                'id'     => (int) $t['id'],
                'name'   => (string) $t['name'],
                'body'   => (string) $t['body'],
                'manual' => $t['event'] === null,
                'event'  => $t['event'] === null ? null : (string) (NotificationTemplateModel::EVENTS[$t['event']] ?? $t['event']),
            ], $templates),
            'filters'  => self::filterOptions($query),
            'provider' => [
                'connected' => $driver !== null,
                'fake'      => $driver?->name() === Drivers::FAKE,
                'canSetUp'  => $user?->can('sistem.modul') === true,
            ],
            'selection' => static fn (): array => [
                'template' => $template === null ? null : (int) $template['id'],
                'filters'  => (object) $audience['filters'],
                'ids'      => $audience['ids'],
                'picked'   => $query->picked($audience['ids']),
            ],
            'preview'  => static fn (): ?array => $template === null ? null : self::preview($query, $template, $audience),
            'fallback' => fn (): ?array => $template === null || $driver !== null ? null : $this->fallback($query, $template, $audience),
            'found'    => Inertia::optional(fn (): array => $query->search((string) $this->request->getGet('cari'))),
            'schedule' => [
                'min'      => self::toInput(Time::now()->addMinutes(5)->toDateTimeString()),
                'timezone' => (string) setting('School.timezoneLabel'),
            ],
            'token' => bin2hex(random_bytes(16)),
            'links' => [
                'index'     => url_to('kirim-pesan'),
                'send'      => url_to('kirim-pesan.simpan'),
                'history'   => url_to('riwayat-pesan'),
                'templates' => $user?->can('pesan.atur') === true ? site_url('admin/pengaturan/templat-pesan') : null,
                'provider'  => $user?->can('sistem.modul') === true ? site_url('admin/pengaturan/layanan-whatsapp') : null,
            ],
        ], lang: ['Pesan', 'PesanStatus', 'App']);

        // Children's names and numbers: never cached by the browser or a proxy.
        return $response->setHeader('Cache-Control', 'private, no-store');
    }

    /**
     * POST admin/pesan: queue the send-out and open its log. Fields: templat, filter[…] or pilih, waktu
     * (sekarang|nanti), jadwal (datetime-local, when waktu = nanti), kunci (one-time key of the screen).
     */
    public function send(): RedirectResponse
    {
        $query     = new RecipientQuery();
        $post      = (array) $this->request->getPost();
        $audience  = $query->audience($post);
        $templates = model(NotificationTemplateModel::class, false)->activeList();
        $template  = self::pickTemplate($templates, $post['templat'] ?? null);
        $back      = url_to('kirim-pesan') . self::queryString($template, $audience);

        if ($template === null) {
            return redirect()->to($back)->with('errors', ['templat' => lang('Pesan.templateNeeded')]);
        }

        if (! Drivers::connected()) {
            return redirect()->to($back)->with('error', lang('Pesan.noProviderSend'));
        }

        $scheduledAt = null;

        if (($post['waktu'] ?? 'sekarang') === 'nanti') {
            $scheduledAt = self::fromInput((string) ($post['jadwal'] ?? ''));

            if ($scheduledAt === null) {
                return redirect()->to($back)->with('errors', ['jadwal' => lang('Pesan.scheduleInvalid')]);
            }

            if ($scheduledAt <= Time::now()->toDateTimeString()) {
                return redirect()->to($back)->with('errors', ['jadwal' => lang('Pesan.schedulePast')]);
            }
        }

        $token  = (string) ($post['kunci'] ?? '');
        $token  = preg_match('/\A[A-Za-z0-9_-]{16,64}\z/', $token) === 1 ? $token : null;
        $userId = auth()->id();
        $queue  = new MessageQueue();

        if ($token !== null && ($existing = $queue->batchByToken($token, $userId === null ? null : (int) $userId)) !== null) {
            return redirect()->route('riwayat-pesan.detail', [(int) $existing['id']])->with('message', lang('Pesan.alreadySent'));
        }

        $rows = $query->rows($audience);

        if ($rows === [] || $query->summary($audience)['valid'] === 0) {
            return redirect()->to($back)->with('errors', ['penerima' => lang('Pesan.noRecipients')]);
        }

        $stored = ['year' => $query->yearId(), 'filters' => (object) $audience['filters'], 'ids' => $audience['ids']];
        $result = $queue->queueManual($template, $rows, $stored, $scheduledAt, $userId === null ? null : (int) $userId, $token);

        if ($result === null) {
            return redirect()->to($back)->with('error', lang('Pesan.noProviderSend'));
        }

        helper('ui');
        $message = $scheduledAt === null
            ? lang('Pesan.queuedNow', [$result['queued']])
            : lang('Pesan.queuedLater', [$result['queued'], tanggal_indo($scheduledAt, true)]);

        if ($result['skipped'] > 0) {
            $message .= ' ' . lang('Pesan.queuedSkipped', [$result['skipped']]);
        }

        return redirect()->route('riwayat-pesan.detail', [$result['batchId']])->with('message', $message);
    }

    /**
     * The template with this id among the active ones, or null.
     *
     * @param list<array<string, mixed>> $templates
     *
     * @return array<string, mixed>|null
     */
    private static function pickTemplate(array $templates, mixed $id): ?array
    {
        if (! is_scalar($id) || (int) $id <= 0) {
            return null;
        }

        foreach ($templates as $template) {
            if ((int) $template['id'] === (int) $id) {
                return $template;
            }
        }

        return null;
    }

    /**
     * The filters the screen offers (only those with choices), in a fixed order.
     *
     * @return list<array{key: string, label: string, options: list<array{value: string, label: string}>}>
     */
    private static function filterOptions(RecipientQuery $query): array
    {
        $out = [];

        foreach ($query->options() as $key => $choices) {
            if ($choices !== []) {
                $out[] = ['key' => $key, 'label' => lang('Pesan.filters.' . $key), 'options' => $choices];
            }
        }

        return $out;
    }

    /**
     * Counts and one rendered example (the first child with a valid number, else the first child).
     *
     * @param array<string, mixed>                                  $template
     * @param array{filters: array<string, string>, ids: list<int>} $audience
     *
     * @return array{total: int, valid: int, skipped: int, example: array{name: string, number: string, phone: string|null, body: string}|null}
     */
    private static function preview(RecipientQuery $query, array $template, array $audience): array
    {
        $summary = $query->summary($audience);
        $example = null;

        if ($summary['total'] > 0) {
            $builder = $query->builder($audience)
                ->orderBy('s.full_name', 'ASC')
                ->orderBy('r.registration_number', 'ASC');
            $rows  = $builder->limit(50)->get()->getResultArray();
            $first = null;

            foreach ($rows as $row) {
                if (WhatsAppLinks::normalise((string) $row['contact_phone']) !== null) {
                    $first = $row;
                    break;
                }
            }

            $first ??= $rows[0] ?? null;

            if ($first !== null) {
                $message = (new MessageQueue())->render($template, $first);
                $example = [
                    'name'   => (string) $first['full_name'],
                    'number' => (string) $first['registration_number'],
                    'phone'  => $message['phone'] === null ? null : RiwayatPesan::maskPhone($message['phone']),
                    'body'   => $message['body'],
                ];
            }
        }

        return $summary + ['example' => $example];
    }

    /**
     * Without a provider: the recipients, a page at a time, each with a wa.me link carrying the rendered message.
     *
     * @param array<string, mixed>                                  $template
     * @param array{filters: array<string, string>, ids: list<int>} $audience
     *
     * @return array{data: list<array{id: int, name: string, number: string, phone: string|null, url: string|null}>, page: int, lastPage: int, total: int}
     */
    private function fallback(RecipientQuery $query, array $template, array $audience): array
    {
        $total    = $query->builder($audience)->countAllResults();
        $lastPage = max(1, (int) ceil($total / self::FALLBACK_PER_PAGE));
        $page     = min($lastPage, max(1, (int) $this->request->getGet('halaman')));
        $queue    = new MessageQueue();
        $rows     = $query->rows($audience, self::FALLBACK_PER_PAGE, ($page - 1) * self::FALLBACK_PER_PAGE);

        return [
            'data' => array_map(static function (array $row) use ($queue, $template): array {
                $message = $queue->render($template, $row);

                return [
                    'id'     => (int) $row['id'],
                    'name'   => (string) $row['full_name'],
                    'number' => (string) $row['registration_number'],
                    'phone'  => $message['phone'] === null ? null : (string) $row['contact_phone'],
                    'url'    => $message['phone'] === null ? null : WhatsAppLinks::url($message['phone'], $message['body']),
                ];
            }, $rows),
            'page'     => $page,
            'lastPage' => $lastPage,
            'total'    => $total,
        ];
    }

    /**
     * "?templat=1&filter[kelas]=2" for the way back after an error.
     *
     * @param array<string, mixed>|null                             $template
     * @param array{filters: array<string, string>, ids: list<int>} $audience
     */
    private static function queryString(?array $template, array $audience): string
    {
        $query = array_filter([
            'templat' => $template === null ? null : (int) $template['id'],
            'filter'  => $audience['filters'] === [] ? null : $audience['filters'],
            'pilih'   => $audience['ids'] === [] ? null : implode(',', $audience['ids']),
        ], static fn (mixed $v): bool => $v !== null);

        return $query === [] ? '' : '?' . http_build_query($query);
    }

    private static function toInput(string $datetime): string
    {
        return str_replace(' ', 'T', substr($datetime, 0, 16));
    }

    /**
     * A datetime-local value ("2027-01-05T08:00") as "Y-m-d H:i:00", or null when it is not a real date and time.
     */
    private static function fromInput(string $value): ?string
    {
        $value = str_replace('T', ' ', trim($value));

        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value);

            if ($date !== false && $date->format($format) === $value) {
                return $date->format('Y-m-d H:i:00');
            }
        }

        return null;
    }
}
