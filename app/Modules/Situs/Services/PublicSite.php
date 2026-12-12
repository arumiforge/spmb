<?php

declare(strict_types=1);

namespace Modules\Situs\Services;

use CodeIgniter\I18n\Time;
use DateTimeInterface;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Services\WaveResolver;
use Modules\Situs\Libraries\AnswerRenderer;
use Modules\Situs\Models\SiteQuestionModel;

/**
 * Data of the React public pages (overhaul stage 7): the home page, /persyaratan, /jadwal and /tanya-jawab
 * share the wave cards, the document list and the questions, so the props are built here once, already
 * translated for the page's language (D-109) and with dates formatted on the server (WIB, D-121).
 * Keep app/Modules/Situs/Pages/situs/types.ts in step.
 */
class PublicSite
{
    /**
     * Wave cards of the current academic year in time order (D-121): status from WaveResolver (belum_dibuka,
     * aktif, ditutup, selesai), opening and closing times, quota, announcement, re-registration and test dates
     * ("akan diinformasikan" when the wave says so or no session is planned yet).
     *
     * @return list<array<string, mixed>>
     */
    public static function waves(?DateTimeInterface $now = null): array
    {
        // The app clock (Time::setTestNow in tests), as WaveSchedule reads it for the banner.
        $now ??= Time::now();

        $year = model(AcademicYearModel::class, false)->current();

        if ($year === null) {
            return [];
        }

        $resolver = new WaveResolver();
        $tes      = service('modules')->isEnabled('Tes');
        $out      = [];

        $rows = model(RegistrationWaveModel::class, false)
            ->where('academic_year_id', (int) $year['id'])
            ->where('is_active', 1)
            ->orderBy('opens_at', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        foreach ($rows as $wave) {
            $description = trim(localized($wave, 'description'));
            $quota       = $wave['quota'] === null ? 0 : (int) $wave['quota'];
            $test        = $tes && ! (bool) $wave['test_schedule_pending'] ? self::testDates((int) $wave['id']) : null;

            $out[] = [
                'id'             => (int) $wave['id'],
                'number'         => (int) $wave['number'],
                'name'           => localized($wave, 'name'),
                'description'    => $description === '' ? null : $description,
                'status'         => $resolver->status($wave, $now),
                'opens'          => tanggal_indo((string) $wave['opens_at'], true),
                'closes'         => tanggal_indo((string) $wave['closes_at'], true),
                'quota'          => $quota > 0 ? number_format($quota, 0, ',', '.') : null,
                'test'           => $test,
                'announcement'   => empty($wave['announcement_at']) ? null : tanggal_indo((string) $wave['announcement_at'], true),
                'reregistration' => empty($wave['reregistration_starts_at']) ? null : lang('SitusPublik.waves.range', [
                    tanggal_indo(substr((string) $wave['reregistration_starts_at'], 0, 10)),
                    tanggal_indo(substr((string) ($wave['reregistration_ends_at'] ?: $wave['reregistration_starts_at']), 0, 10)),
                ]),
            ];
        }

        return $out;
    }

    /**
     * "12 Januari 2027" or "12 Januari 2027 – 14 Januari 2027" from the active test sessions of a wave, or null.
     */
    private static function testDates(int $waveId): ?string
    {
        $row = db_connect()->table('test_sessions')
            ->select('MIN(test_date) AS first_day, MAX(test_date) AS last_day')
            ->where('wave_id', $waveId)
            ->where('is_active', 1)
            ->get()->getRowArray();

        if ($row === null || empty($row['first_day'])) {
            return null;
        }

        $first = tanggal_indo((string) $row['first_day']);
        $last  = tanggal_indo((string) $row['last_day']);

        return $first === $last ? $first : lang('SitusPublik.waves.range', [$first, $last]);
    }

    /**
     * Registration state for the hero and the schedule banner: open (online form open), offline (a wave runs
     * but the online form is off), upcoming or closed, with its sentence. Null without the Pendaftaran module.
     *
     * @return array{state: string, text: string}|null
     */
    public static function banner(): ?array
    {
        if (! service('modules')->isEnabled('Pendaftaran')) {
            return null;
        }

        $banner = WaveSchedule::banner();

        return ['state' => $banner['state'], 'text' => $banner['text']];
    }

    /**
     * Active document types for /persyaratan and the home teaser (D-118): uploads asked inside the form and
     * paper documents with when they are handed in by self-registered families. Empty without Berkas.
     *
     * @return list<array<string, mixed>>
     */
    public static function documents(): array
    {
        if (! service('modules')->isEnabled('Berkas')) {
            return [];
        }

        $out = [];

        foreach (model(DocumentTypeModel::class, false)->active() as $type) {
            $paper       = DocumentTypeModel::isPaper($type);
            $description = trim(localized($type, 'description'));
            $out[]       = [
                'id'          => (int) $type['id'],
                'code'        => (string) $type['code'],
                'name'        => localized($type, 'name'),
                'description' => $description === '' ? null : $description,
                'required'    => (bool) $type['is_required'],
                'kind'        => $paper ? 'paper' : 'upload',
                'inForm'      => ! $paper && (bool) $type['in_form'],
                'due'         => DocumentTypeModel::dueFor($type, 'mandiri'),
                'mayFollow'   => (bool) $type['may_follow'],
                'formats'     => $paper ? null : DocumentTypeModel::formatLabel($type),
                'maxSize'     => $paper ? null : self::size((int) $type['max_size_kb']),
                'template'    => DocumentTypeModel::templateShown($type)
                    ? ['url' => url_to('berkas.contoh', $type['code']), 'label' => DocumentTypeModel::templateLabel($type)]
                    : null,
            ];
        }

        return $out;
    }

    /**
     * Published questions grouped by topic (D-072), answers as safe HTML. Anchors follow the Indonesian topic,
     * so links to a topic work in every language. $limit > 0 returns at most that many questions (home teaser).
     *
     * @return list<array{slug: string, topic: string, items: list<array{id: string, question: string, html: string}>}>
     */
    public static function questions(int $limit = 0): array
    {
        if (! service('modules')->isEnabled('Situs')) {
            return [];
        }

        $renderer = new AnswerRenderer();
        $topics   = [];
        $used     = [];
        $count    = 0;

        foreach (model(SiteQuestionModel::class, false)->publishedByTopic() as $group) {
            $slug  = self::slug((string) $group['topic'], 'topik', $used);
            $items = [];
            $topic = (string) $group['topic'];

            foreach ($group['items'] as $item) {
                if ($limit > 0 && $count >= $limit) {
                    break;
                }

                $items[] = [
                    'id'       => 'pertanyaan-' . (int) $item['id'],
                    'question' => localized($item, 'question'),
                    'html'     => $renderer->render(localized($item, 'answer')),
                ];
                $count++;

                // The topic's translation is typed per question; the first one filled in counts.
                if ($topic === (string) $group['topic'] && localized($item, 'topic') !== (string) $item['topic']) {
                    $topic = localized($item, 'topic');
                }
            }

            if ($items !== []) {
                $topics[] = ['slug' => $slug, 'topic' => $topic, 'items' => $items];
            }

            if ($limit > 0 && $count >= $limit) {
                break;
            }
        }

        return $topics;
    }

    /**
     * Map of the school (D-091, D-096): the pasted Google Maps embed, else Google's keyless search map of the
     * address, plus the directions link. Both null without an address and embed.
     *
     * @return array{embedUrl: string|null, directionsUrl: string|null, title: string}
     */
    public static function map(): array
    {
        $name    = (string) setting('School.name');
        $address = str_replace(["\r", "\n"], ' ', (string) setting('School.address')); // searched as written in Indonesia
        $embed   = map_embed_url((string) setting('School.mapEmbed'));

        if ($embed === '' && trim($address) !== '') {
            $embed = map_search_embed_url($name . ', ' . $address);
        }

        return [
            'embedUrl'      => $embed === '' ? null : $embed,
            'directionsUrl' => trim($address) === '' && $embed === '' ? null : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(trim($name . ' ' . $address)),
            'title'         => lang('App.mapTitle', [$name]),
        ];
    }

    /**
     * Addresses of the public pages a page links to; null when the page is off (module switched off, D-147,
     * or no published question for Tanya Jawab).
     *
     * @return array{home: string, register: string|null, checkStatus: string|null, requirements: string|null, schedule: string|null, qa: string|null, guide: string|null}
     */
    public static function links(): array
    {
        $modules = service('modules');
        $situs   = $modules->isEnabled('Situs');
        $daftar  = $modules->isEnabled('Pendaftaran');

        return [
            'home'         => site_url('/'),
            'register'     => $daftar && WaveSchedule::onlineOpen() ? site_url('daftar') : null,
            'checkStatus'  => $daftar ? site_url('cek-status') : null,
            'requirements' => $situs ? site_url('persyaratan') : null,
            'schedule'     => $situs ? site_url('jadwal') : null,
            'qa'           => $situs && model(SiteQuestionModel::class, false)->hasPublished() ? site_url('tanya-jawab') : null,
            'guide'        => $modules->isEnabled('Panduan') ? site_url('panduan') : null,
        ];
    }

    /**
     * "500 KB", "2 MB", "1,5 MB".
     */
    public static function size(int $kb): string
    {
        return $kb >= 1024 ? rtrim(rtrim(number_format($kb / 1024, 1, ',', '.'), '0'), ',') . ' MB' : $kb . ' KB';
    }

    /**
     * Unique anchor id for a heading, e.g. "biaya-pendaftaran".
     *
     * @param array<string, true> $used
     */
    public static function slug(string $label, string $fallback, array &$used): string
    {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($label)), '-') ?: $fallback;
        $base = $slug;

        for ($i = 2; isset($used[$slug]); $i++) {
            $slug = $base . '-' . $i;
        }

        $used[$slug] = true;

        return $slug;
    }
}
