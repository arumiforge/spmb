<?php

declare(strict_types=1);

namespace Modules\Kartu\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Kartu\Models\CardTokenModel;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;

/**
 * Staff card list (overhaul stage 8, React page `Kartu/Daftar`): the registrations of the current academic
 * year with their card (none yet, or active since a date and when it was last scanned). Search by number or
 * name, or paste a card code or the whole kartu/<token> address to find whose card it is; that lookup never
 * counts as a scan. Printing and "Buat kartu baru" go to Cetak (kartu.cetak, kartu.baru).
 */
class Daftar extends BaseController
{
    /**
     * A card address (…/kartu/<token>) or a bare token: 32 random bytes in base64url (CardTokenService).
     */
    public static function cardCode(string $query): ?string
    {
        $query = trim($query);

        if (preg_match('#/kartu/([A-Za-z0-9_-]{20,64})(?:[/?\#]|\z)#', $query, $m) === 1) {
            return $m[1];
        }

        return preg_match('/\A[A-Za-z0-9_-]{20,64}\z/', $query) === 1 ? $query : null;
    }

    public function index(): ResponseInterface
    {
        $yearId  = model(AcademicYearModel::class, false)->currentId();
        $classes = model(ClassTypeModel::class, false)->orderBy('sort_order', 'ASC')->orderBy('code', 'ASC')->findAll();
        $waves   = model(RegistrationWaveModel::class, false)->forYear($yearId);
        $query   = $this->request->getGet();
        $query   = is_array($query) ? $query : [];
        $typed   = is_string($query['q'] ?? null) ? (string) $query['q'] : '';
        $code    = self::cardCode($typed);
        $match   = null;

        // A card code is looked up by its token instead of the text search (the code is not a name).
        if ($code !== null) {
            $token = model(CardTokenModel::class, false)->findByToken($code);
            $match = [
                'state'          => $token === null ? 'unknown' : ($token['revoked_at'] === null ? 'active' : 'revoked'),
                'registrationId' => $token === null ? null : (int) $token['registration_id'],
            ];
            unset($query['q']);
        }

        $table = TableParams::make()
            ->sortable(['nomor' => 'r.registration_number', 'nama' => 's.full_name', 'kartu' => 'ct.created_at', 'dipindai' => 'ct.last_seen_at'], default: 'nomor')
            ->searchable(['r.registration_number', 's.full_name'])
            ->filter('kelas', 'r.class_type_id', self::idMap($classes))
            ->filter('gelombang', 'r.wave_id', self::idMap($waves))
            ->filter('kartu', static function ($builder, string $state): void {
                $builder->where($state === 'aktif' ? 'ct.id IS NOT NULL' : 'ct.id IS NULL', null, false);
            }, ['belum', 'aktif'])
            ->tiebreaker('r.id')
            ->fromQuery($query);

        $user = auth()->user();

        return Inertia::render('Kartu/Daftar', [
            'title'       => lang('Kartu.listTitle'),
            'description' => lang('Kartu.listIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Kartu.listTitle')],
            ],
            'cards' => static function () use ($table, $yearId, $match, $typed, $user): array {
                helper('ui');
                $builder = model(RegistrationModel::class, false)->listing()
                    ->select('ct.created_at AS card_created_at, ct.last_seen_at AS card_last_seen_at, ct.id AS card_id')
                    ->join('card_tokens ct', 'ct.registration_id = r.id AND ct.revoked_at IS NULL', 'left')
                    ->where('r.academic_year_id', $yearId);

                if ($match !== null) {
                    $builder->where('r.id', $match['registrationId'] ?? 0);
                }

                $canView = $user->can('pendaftar.view');
                $result  = $table->paginate($builder, static function (array $row) use ($canView): array {
                    $cancelled = $row['status'] === 'cancelled';
                    $hasCard   = $row['card_id'] !== null;

                    return [
                        'id'          => (int) $row['id'],
                        'number'      => (string) $row['registration_number'],
                        'name'        => (string) $row['full_name'],
                        'className'   => (string) $row['class_name'],
                        'wave'        => (string) $row['wave_name'],
                        'cancelled'   => $cancelled,
                        'statusLabel' => lang('Status.applicant.' . $row['status']),
                        'card'        => $hasCard ? [
                            'since'    => tanggal_indo(substr((string) $row['card_created_at'], 0, 10)),
                            'lastSeen' => $row['card_last_seen_at'] === null ? null : tanggal_indo((string) $row['card_last_seen_at'], true),
                        ] : null,
                        'links' => [
                            'detail' => $canView ? url_to('pendaftar.detail', (int) $row['id']) : null,
                            'print'  => $cancelled ? null : url_to('kartu.cetak', (int) $row['id']),
                            'renew'  => $cancelled || ! $hasCard ? null : url_to('kartu.baru', (int) $row['id']),
                        ],
                    ];
                });

                // The box keeps what was typed, so the table does not search again for the code.
                if ($match !== null) {
                    $result['meta']['q'] = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $typed)), 0, TableParams::MAX_SEARCH_LENGTH);
                }

                return $result;
            },
            'codeMatch' => $match === null ? null : $match['state'],
            'filters'   => [
                'classes' => array_map(static fn (array $c): array => ['value' => (string) $c['id'], 'label' => (string) $c['name']], $classes),
                'waves'   => array_map(static fn (array $w): array => ['value' => (string) $w['id'], 'label' => (string) $w['name']], $waves),
            ],
        ], lang: ['Kartu', 'Status', 'App']);
    }

    /**
     * Filter values for rows with an id: "12" => 12.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, int>
     */
    private static function idMap(array $rows): array
    {
        $out = [];

        foreach ($rows as $row) {
            $out[(string) $row['id']] = (int) $row['id'];
        }

        return $out;
    }
}
