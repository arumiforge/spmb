<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Actions\DeleteListItem;
use App\Modules\Pengaturan\Actions\SaveClassType;
use App\Modules\Pengaturan\Actions\SetListItemActive;
use App\Modules\Pengaturan\Data\ClassStatementData;
use App\Modules\Pengaturan\Data\ClassTypeData;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Kelas dan pernyataan" (`/pengaturan/kelas`, permission `pengaturan.pendaftaran`, D-115, D-116, D-224): the classes
 * an applicant chooses and, on the same page, the statements they tick (PernyataanKelasController writes those).
 * Classes are added, changed, put in order, switched on or off and deleted when not in use.
 */
final class KelasController extends PendaftaranListController
{
    /** Translated columns of a class. */
    private const array TRANSLATED = ['name', 'description'];

    public function index(): Response
    {
        $title = Copy::get('PengaturanPendaftaran.classes.title');
        $classes = ClassType::query()->ordered()->withCount('statements')->get();

        return Inertia::render('Pengaturan/Kelas', [
            'title' => $title,
            'description' => Copy::get('PengaturanPendaftaran.classes.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'classes' => $classes->map(static fn (ClassType $class): array => [
                ...ClassTypeData::fromModel($class)->toArray(),
                'statementsCount' => self::whole($class->getAttribute('statements_count')),
            ])->all(),
            'statements' => ClassStatement::query()->ordered()->get()
                ->map(static fn (ClassStatement $statement): ClassStatementData => ClassStatementData::fromModel($statement))->all(),
        ]);
    }

    public function store(Request $request, SaveClassType $save): RedirectResponse
    {
        return self::attempt(
            static fn (): ClassType => $save->handle([
                'sort_order' => self::whole(ClassType::query()->max('sort_order')) + 1,
                ...self::input($request, self::TRANSLATED),
            ]),
            'PengaturanPendaftaran.classes.added',
            self::back(),
            self::TRANSLATED,
        );
    }

    public function update(Request $request, ClassType $classType, SaveClassType $save): RedirectResponse
    {
        return self::attempt(
            static fn (): ClassType => $save->handle(self::input($request, self::TRANSLATED), $classType),
            'PengaturanPendaftaran.classes.saved',
            self::back(),
            self::TRANSLATED,
        );
    }

    public function active(Request $request, ClassType $classType, SetListItemActive $set): RedirectResponse
    {
        $request->validate(['active' => ['required', 'boolean']]);

        return self::attempt(
            static fn (): mixed => $set->handle($classType, $request->boolean('active')),
            $request->boolean('active') ? 'PengaturanPendaftaran.classes.activated' : 'PengaturanPendaftaran.classes.deactivated',
            self::back(),
        );
    }

    public function reorder(Request $request): RedirectResponse
    {
        $ids = self::ids($request);

        return self::attempt(
            static fn () => self::saveOrder(ClassType::query()->get(), $ids),
            'PengaturanPendaftaran.reordered',
            self::back(),
        );
    }

    public function destroy(ClassType $classType, DeleteListItem $delete): RedirectResponse
    {
        return self::attempt(
            static fn () => $delete->handle($classType),
            'PengaturanPendaftaran.classes.deleted',
            self::back(),
        );
    }

    public static function back(): string
    {
        return route('pengaturan.kelas', absolute: false);
    }
}
