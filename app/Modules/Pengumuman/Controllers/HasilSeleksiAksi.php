<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;
use Modules\Pengumuman\Services\ResultAudience;
use Modules\Pengumuman\Services\ResultDecider;

/**
 * The actions of Hasil Seleksi (overhaul stage 13, D-124, D-156). Each takes its rows either as
 * `registration_ids[]` (rows picked on the page) or as `semua=1` with `query` (every row of the list's current
 * filter and search, rebuilt here with the same whitelisted TableParams); `query` also brings the user back to
 * the same filtered list.
 *
 * - POST tetapkan (pengumuman.kelola): `hasil`, `kelas` (class id or `pilihan`), `catatan` → ResultDecider::decide;
 * - POST setujui (pengumuman.setujui) → ResultDecider::approve;
 * - POST buka (pengumuman.setujui): `registration_id`, `alasan` → ResultDecider::reopen;
 * - POST masukkan (pengumuman.setujui): `pengumuman_id` → ResultAudience::attach.
 *
 * Field errors come back as `errors` (hasil, kelas, catatan, alasan, pengumuman_id); the outcome as a flash
 * message.
 */
class HasilSeleksiAksi extends BaseController
{
    /**
     * Filter keys of the list => keys stored in an announcement's audience.
     */
    private const AUDIENCE_KEYS = [
        'gelombang'  => 'wave_id',
        'kelas'      => 'class_type_id',
        'sesi'       => 'session_id',
        'hasil'      => 'outcome',
        'status'     => 'status',
        'pengumuman' => 'announcement',
    ];

    public function decide(): RedirectResponse
    {
        $outcome = self::text($this->request->getPost('hasil'));
        $class   = self::text($this->request->getPost('kelas'));
        $note    = self::text($this->request->getPost('catatan'));
        $errors  = ResultDecider::check($outcome, $class, $note);

        if ($errors !== []) {
            return $this->back()->withInput()->with('errors', $errors);
        }

        try {
            [$context, $ids] = $this->targets();
            $count           = (new ResultDecider($context['yearId']))->decide($ids, $outcome, $class, $note, (int) auth()->id());
        } catch (DomainException $e) {
            return $this->back()->with('error', $e->getMessage());
        }

        if ($count['saved'] === 0) {
            return $this->back()->with('warning', lang($count['locked'] > 0 ? 'HasilSeleksi.decideAllLocked' : 'HasilSeleksi.decideUnchanged'));
        }

        $message = lang('HasilSeleksi.decideDone', [$count['saved']]);

        if ($count['locked'] > 0) {
            $message .= ' ' . lang('HasilSeleksi.decideLocked', [$count['locked']]);
        }

        return $this->back()->with('message', $message);
    }

    public function approve(): RedirectResponse
    {
        try {
            [$context, $ids] = $this->targets();
            $count           = (new ResultDecider($context['yearId']))->approve($ids, (int) auth()->id());
        } catch (DomainException $e) {
            return $this->back()->with('error', $e->getMessage());
        }

        if ($count['approved'] === 0) {
            return $this->back()->with('warning', lang('HasilSeleksi.approveNone'));
        }

        $message = lang('HasilSeleksi.approveDone', [$count['approved']]);

        if ($count['published'] > 0) {
            $message .= ' ' . lang('HasilSeleksi.approveShown', [$count['published']]);
        }

        return $this->back()->with('message', $message);
    }

    public function reopen(): RedirectResponse
    {
        $id     = (int) self::text($this->request->getPost('registration_id'));
        $reason = self::text($this->request->getPost('alasan'));

        if (mb_strlen($reason) < ResultDecider::REASON_MIN || mb_strlen($reason) > ResultDecider::REASON_MAX) {
            $error = mb_strlen($reason) > ResultDecider::REASON_MAX ? lang('HasilSeleksi.reasonTooLong', [ResultDecider::REASON_MAX]) : lang('HasilSeleksi.reasonRequired');

            return $this->back()->withInput()->with('errors', ['alasan' => $error]);
        }

        try {
            $context = HasilSeleksi::context();
            $done    = (new ResultDecider($context['yearId']))->reopen($id, $reason, (int) auth()->id());
        } catch (DomainException $e) {
            return $this->back()->with('error', $e->getMessage());
        }

        return $this->back()->with('message', lang($done['staysHidden'] ? 'HasilSeleksi.reopenHidden' : 'HasilSeleksi.reopenDone'));
    }

    public function attach(): RedirectResponse
    {
        $announcementId = (int) self::text($this->request->getPost('pengumuman_id'));

        if ($announcementId < 1) {
            return $this->back()->withInput()->with('errors', ['pengumuman_id' => lang('HasilSeleksi.announcementRequired')]);
        }

        try {
            [$context, $ids, $filter] = $this->targets();
            $count                    = (new ResultAudience($context['yearId']))->attach($announcementId, $ids, $filter, (int) auth()->id());
        } catch (DomainException $e) {
            return $this->back()->with('error', $e->getMessage());
        }

        $skipped = $count['draft'] + $count['none'] + $count['shown'];

        if ($count['attached'] === 0) {
            return $this->back()->with('warning', lang('HasilSeleksi.attachNone'));
        }

        $message = lang($count['visible'] ? 'HasilSeleksi.attachDoneVisible' : 'HasilSeleksi.attachDone', [$count['attached']]);

        if ($skipped > 0) {
            $message .= ' ' . lang('HasilSeleksi.attachSkipped', [$skipped]);
        }

        return $this->back()->with('message', $message);
    }

    /**
     * The rows of the action: [context, registration ids, audience filter (empty when picked one by one)].
     *
     * @return array{0: array<string, mixed>, 1: list<int>, 2: array<string, mixed>}
     *
     * @throws DomainException when nothing is chosen
     */
    private function targets(): array
    {
        $context = HasilSeleksi::context();

        if ((string) $this->request->getPost('semua') === '1') {
            $table = $context['table']->fromQuery($this->listQuery());
            $ids   = $context['query']->ids($table);

            if ($ids === []) {
                throw new DomainException(lang('HasilSeleksi.nothingChosen'));
            }

            $filter = [];

            foreach ($table->filters() as $key => $value) {
                if (isset(self::AUDIENCE_KEYS[$key])) {
                    $filter[self::AUDIENCE_KEYS[$key]] = ctype_digit($value) ? (int) $value : $value;
                }
            }

            if ($table->search() !== '') {
                $filter['q'] = $table->search();
            }

            // An empty filter means "every row of the year": record that, so the audience never looks unset.
            return [$context, $ids, $filter === [] ? ['academic_year' => (string) ($context['year']['code'] ?? '')] : $filter];
        }

        $chosen = $this->request->getPost('registration_ids');
        $ids    = [];

        foreach (is_array($chosen) ? $chosen : [] as $value) {
            $ids[] = is_scalar($value) && ctype_digit((string) $value) ? (int) $value : 0;
        }

        if ($ids === []) {
            throw new DomainException(lang('HasilSeleksi.nothingChosen'));
        }

        return [$context, $ids, []];
    }

    /**
     * The list's query string posted as `query` ("filter[kelas]=1&q=budi"), parsed.
     *
     * @return array<string, mixed>
     */
    private function listQuery(): array
    {
        $raw = ltrim(self::text($this->request->getPost('query')), '?');
        parse_str(mb_substr($raw, 0, 2000), $params);

        return $params;
    }

    /**
     * Back to the list with the same filters, search, sort and page.
     */
    private function back(): RedirectResponse
    {
        $params = array_intersect_key($this->listQuery(), array_flip(['page', 'per_page', 'sort', 'q', 'filter']));
        $query  = http_build_query($params);

        return redirect()->to(url_to('hasil-seleksi') . ($query === '' ? '' : '?' . $query));
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
