<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Actions\DeleteListItem;
use App\Modules\Pengaturan\Actions\SaveClassStatement;
use App\Modules\Pengaturan\Actions\SetListItemActive;
use App\Modules\Pengaturan\Models\ClassStatement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Statements an applicant ticks (D-116, D-224), shown on the "Kelas dan pernyataan" page (`/pengaturan/kelas`,
 * permission `pengaturan.pendaftaran`): for one class or for every class. Added, changed (a changed text gets a new
 * version), put in order within their class, switched on or off and deleted when not in use.
 */
final class PernyataanKelasController extends PendaftaranListController
{
    /** Translated columns of a statement. */
    private const array TRANSLATED = ['text'];

    public function store(Request $request, SaveClassStatement $save): RedirectResponse
    {
        $data = self::input($request, self::TRANSLATED);
        $classId = is_numeric($data['class_type_id'] ?? null) ? (int) $data['class_type_id'] : null;

        return self::attempt(
            static fn (): ClassStatement => $save->handle([
                'sort_order' => self::whole(ClassStatement::query()->where('class_type_id', $classId)->max('sort_order')) + 1,
                ...$data,
            ]),
            'PengaturanPendaftaran.statements.added',
            KelasController::back(),
            self::TRANSLATED,
        );
    }

    public function update(Request $request, ClassStatement $statement, SaveClassStatement $save): RedirectResponse
    {
        return self::attempt(
            static fn (): ClassStatement => $save->handle(self::input($request, self::TRANSLATED), $statement),
            'PengaturanPendaftaran.statements.saved',
            KelasController::back(),
            self::TRANSLATED,
        );
    }

    public function active(Request $request, ClassStatement $statement, SetListItemActive $set): RedirectResponse
    {
        $request->validate(['active' => ['required', 'boolean']]);

        return self::attempt(
            static fn (): mixed => $set->handle($statement, $request->boolean('active')),
            $request->boolean('active') ? 'PengaturanPendaftaran.statements.activated' : 'PengaturanPendaftaran.statements.deactivated',
            KelasController::back(),
        );
    }

    /** New order of the statements of one class (`class_type_id`, empty for those of every class). */
    public function reorder(Request $request): RedirectResponse
    {
        $request->validate([
            'class_type_id' => ['nullable', 'integer', Rule::exists('tenant.class_types', 'id')->whereNull('deleted_at')],
        ]);
        $ids = self::ids($request);
        $classId = $request->integer('class_type_id') ?: null;

        return self::attempt(
            static fn () => self::saveOrder(
                ClassStatement::query()
                    ->when($classId === null, static fn ($query) => $query->whereNull('class_type_id'), static fn ($query) => $query->where('class_type_id', $classId))
                    ->get(),
                $ids,
            ),
            'PengaturanPendaftaran.reordered',
            KelasController::back(),
        );
    }

    public function destroy(ClassStatement $statement, DeleteListItem $delete): RedirectResponse
    {
        return self::attempt(
            static fn () => $delete->handle($statement),
            'PengaturanPendaftaran.statements.deleted',
            KelasController::back(),
        );
    }
}
