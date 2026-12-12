<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Tes\Models\TestRoomModel;
use Modules\Tes\Models\TestSessionModel;

/**
 * Test rooms (FR-TEST-01, overhaul stage 9): the React page `Tes/Ruang` lists every room with its sessions and
 * adds or edits one in a dialog. A room is a name, a capacity (the default quota of its sessions), a location
 * shown to applicants and a display order. A room used by a session can only be deactivated, not deleted.
 * Writes go through the audited model; actions redirect with a flash message or field errors.
 */
class Ruang extends BaseController
{
    public const NAME_MAX     = 60;
    public const LOCATION_MAX = 100;
    public const ORDER_MAX    = 9999;

    private TestRoomModel $rooms;

    public function __construct()
    {
        $this->rooms = model(TestRoomModel::class);
    }

    public function index(): ResponseInterface
    {
        return $this->page(null);
    }

    /**
     * GET ruang/tambah: the list with the add dialog open.
     */
    public function new(): ResponseInterface
    {
        return $this->page('new');
    }

    public function create(): RedirectResponse
    {
        return $this->save(null);
    }

    /**
     * GET ruang/(:num)/ubah: the list with the room's edit dialog open.
     */
    public function edit(int $id): RedirectResponse|ResponseInterface
    {
        return $this->rooms->find($id) === null ? $this->notFound() : $this->page($id);
    }

    public function update(int $id): RedirectResponse
    {
        $room = $this->rooms->find($id);

        return $room === null ? $this->notFound() : $this->save($room);
    }

    public function activate(int $id): RedirectResponse
    {
        return $this->setActive($id, true);
    }

    public function deactivate(int $id): RedirectResponse
    {
        return $this->setActive($id, false);
    }

    public function delete(int $id): RedirectResponse
    {
        $room = $this->rooms->find($id);

        if ($room === null) {
            return $this->notFound();
        }

        $used = $this->rooms->sessionCount($id);

        if ($used > 0) {
            return redirect()->route('tes.ruang')->with('error', lang('TesJadwal.roomInUse', [$room['name'], $used]));
        }

        $this->rooms->delete($id);

        return redirect()->route('tes.ruang')->with('message', lang('TesJadwal.roomDeleted', [$room['name']]));
    }

    /**
     * @param 'new'|int|null $editing room id whose dialog opens, 'new' for the add dialog
     */
    private function page(int|string|null $editing): ResponseInterface
    {
        $rows = array_map(static fn (array $room): array => [
            'id'        => (int) $room['id'],
            'name'      => (string) $room['name'],
            'capacity'  => (int) $room['capacity'],
            'location'  => (string) ($room['location'] ?? ''),
            'sortOrder' => (int) $room['sort_order'],
            'active'    => (int) $room['is_active'] === 1,
            'sessions'  => (int) $room['sessions'],
            'links'     => [
                'update' => url_to('tes.ruang.ubah', (int) $room['id']),
                'toggle' => url_to((int) $room['is_active'] === 1 ? 'tes.ruang.nonaktifkan' : 'tes.ruang.aktifkan', (int) $room['id']),
                'delete' => (int) $room['sessions'] === 0 ? url_to('tes.ruang.hapus', (int) $room['id']) : null,
            ],
        ], $this->rooms->withSessionCounts());

        return Inertia::render('Tes/Ruang', [
            'title'       => lang('TesJadwal.roomsTitle'),
            'description' => lang('TesJadwal.roomsIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Tes.breadcrumb')],
                ['label' => lang('TesJadwal.roomsTitle')],
            ],
            'rooms'   => $rows,
            'editing' => $editing,
            'limits'  => ['capacityMax' => TestSessionModel::QUOTA_MAX, 'nameMax' => self::NAME_MAX, 'locationMax' => self::LOCATION_MAX, 'orderMax' => self::ORDER_MAX],
            'links'   => ['index' => url_to('tes.ruang'), 'create' => url_to('tes.ruang.tambah'), 'sessions' => url_to('tes.sesi')],
        ], lang: ['TesJadwal', 'Tes', 'App']);
    }

    private function setActive(int $id, bool $active): RedirectResponse
    {
        $room = $this->rooms->find($id);

        if ($room === null) {
            return $this->notFound();
        }

        if ((int) $room['is_active'] !== ($active ? 1 : 0)) {
            $this->rooms->update($id, ['is_active' => $active ? 1 : 0]);
        }

        return redirect()->route('tes.ruang')->with('message', lang($active ? 'TesJadwal.roomActivated' : 'TesJadwal.roomDeactivated', [$room['name']]));
    }

    private function notFound(): RedirectResponse
    {
        return redirect()->route('tes.ruang')->with('error', lang('TesJadwal.roomNotFound'));
    }

    /**
     * @param array<string, mixed>|null $room
     */
    private function save(?array $room): RedirectResponse
    {
        $capacityError = lang('TesJadwal.roomCapacityError', [TestSessionModel::QUOTA_MAX]);
        $rules         = [
            'name'       => ['label' => lang('TesJadwal.roomName'), 'rules' => 'required|max_length[' . self::NAME_MAX . ']'],
            'capacity'   => ['label' => lang('TesJadwal.roomCapacity'), 'rules' => 'required|is_natural_no_zero|less_than_equal_to[' . TestSessionModel::QUOTA_MAX . ']', 'errors' => array_fill_keys(['required', 'is_natural_no_zero', 'less_than_equal_to'], $capacityError)],
            'location'   => ['label' => lang('TesJadwal.roomLocation'), 'rules' => 'permit_empty|max_length[' . self::LOCATION_MAX . ']'],
            'sort_order' => ['label' => lang('TesJadwal.roomOrder'), 'rules' => 'permit_empty|is_natural|less_than_equal_to[' . self::ORDER_MAX . ']'],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'name'       => trim((string) $this->request->getPost('name')),
            'capacity'   => (int) $this->request->getPost('capacity'),
            'location'   => trim((string) $this->request->getPost('location')) ?: null,
            'sort_order' => (int) $this->request->getPost('sort_order'),
            'is_active'  => $this->request->getPost('is_active') === '1' ? 1 : 0,
        ];

        if ($this->rooms->findByName($data['name'], $room === null ? null : (int) $room['id']) !== null) {
            return redirect()->back()->withInput()->with('errors', ['name' => lang('TesJadwal.roomNameTaken')]);
        }

        if ($room === null) {
            $this->rooms->insert($data);
        } else {
            $this->rooms->update((int) $room['id'], $data);
        }

        return redirect()->route('tes.ruang')->with('message', lang('TesJadwal.roomSaved', [$data['name']]));
    }
}
