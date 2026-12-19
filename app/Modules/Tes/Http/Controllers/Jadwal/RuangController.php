<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Jadwal;

use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Support\Input;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Ruang Tes" (`/admin/tes/ruang`, permission `tes.atur`, D-059, D-061, D-151): list, add, change, switch off or on,
 * and delete a room no session uses. Every write goes through the audited model.
 */
final class RuangController extends JadwalController
{
    public const int CAPACITY_MAX = 999;

    public const int NAME_MAX = 60;

    public const int LOCATION_MAX = 120;

    public function index(): Response
    {
        $title = self::line('rooms.title');

        return Inertia::render('Tes/Ruang', [
            'title' => $title,
            'description' => self::line('rooms.description'),
            'breadcrumbs' => self::crumbs($title),
            'rooms' => TestRoom::query()->ordered()->withCount('sessions')->get()
                ->map(static fn (TestRoom $room): array => [
                    'id' => $room->id,
                    'name' => $room->name,
                    'capacity' => $room->capacity,
                    'location' => $room->location,
                    'isActive' => $room->is_active,
                    'sessionsCount' => Input::int($room->getAttribute('sessions_count')),
                    'urls' => [
                        'update' => route('tes.ruang.update', $room, absolute: false),
                        'status' => route('tes.ruang.status', $room, absolute: false),
                        'destroy' => route('tes.ruang.destroy', $room, absolute: false),
                    ],
                ])->all(),
            'limits' => ['capacityMax' => self::CAPACITY_MAX, 'nameMax' => self::NAME_MAX, 'locationMax' => self::LOCATION_MAX],
            'storeUrl' => route('tes.ruang.store', absolute: false),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return self::attempt(static function () use ($request): string {
            $room = TestRoom::query()->create(self::input($request) + ['is_active' => true]);

            return self::line('rooms.added', ['name' => $room->name]);
        }, self::back());
    }

    public function update(Request $request, TestRoom $testRoom): RedirectResponse
    {
        return self::attempt(static function () use ($request, $testRoom): string {
            $testRoom->update(self::input($request, $testRoom));

            return self::line('rooms.saved', ['name' => $testRoom->name]);
        }, self::back());
    }

    public function status(Request $request, TestRoom $testRoom): RedirectResponse
    {
        $request->validate(['active' => ['required', 'boolean']]);
        $active = $request->boolean('active');

        return self::attempt(static function () use ($testRoom, $active): string {
            $testRoom->update(['is_active' => $active]);

            return self::line($active ? 'rooms.activated' : 'rooms.deactivated', ['name' => $testRoom->name]);
        }, self::back());
    }

    /** A room is deleted only when no session uses it (D-061, D-151); otherwise it is switched off. */
    public function destroy(TestRoom $testRoom): RedirectResponse
    {
        return self::attempt(static function () use ($testRoom): string {
            $count = $testRoom->sessions()->count();

            if ($count > 0) {
                throw ValidationException::withMessages([
                    'row' => self::line('rooms.inUse', ['name' => $testRoom->name, 'count' => $count]),
                ]);
            }

            $testRoom->delete();

            return self::line('rooms.deleted', ['name' => $testRoom->name]);
        }, self::back());
    }

    /**
     * The checked room fields. Names are unique among the rooms that are not deleted (case and spaces ignored).
     *
     * @return array{name: string, capacity: int, location: string|null}
     *
     * @throws ValidationException
     */
    private static function input(Request $request, ?TestRoom $room = null): array
    {
        $data = Validator::make($request->only(['name', 'capacity', 'location']), [
            'name' => ['required', 'string', 'max:'.self::NAME_MAX],
            'capacity' => ['required', 'integer', 'min:1', 'max:'.self::CAPACITY_MAX],
            'location' => ['nullable', 'string', 'max:'.self::LOCATION_MAX],
        ], [
            'name.required' => self::line('rooms.nameRequired'),
            'name.string' => self::line('rooms.nameRequired'),
            'name.max' => self::line('rooms.nameTooLong', ['max' => self::NAME_MAX]),
            'capacity.*' => self::line('rooms.capacityInvalid', ['max' => self::CAPACITY_MAX]),
            'location.*' => self::line('rooms.locationTooLong', ['max' => self::LOCATION_MAX]),
        ])->validate();

        $name = trim((string) preg_replace('/\s+/u', ' ', Input::string($data['name'])));
        $taken = TestRoom::query()
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->when($room instanceof TestRoom, static fn ($query) => $query->whereKeyNot($room?->id))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['name' => self::line('rooms.nameTaken')]);
        }

        $location = is_string($data['location'] ?? null) ? trim($data['location']) : '';

        return [
            'name' => $name,
            'capacity' => Input::int($data['capacity']),
            'location' => $location === '' ? null : $location,
        ];
    }

    private static function back(): string
    {
        return route('tes.ruang', absolute: false);
    }
}
