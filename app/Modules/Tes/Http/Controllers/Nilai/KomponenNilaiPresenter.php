<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Nilai;

use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Tes\Enums\ComponentKind;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Scores\Decimal;
use App\Modules\Tes\Scores\ScoreComponents;

/** Props of "Komponen Nilai": the years to choose from and the components of the chosen one, in order. */
final readonly class KomponenNilaiPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function props(?int $yearId): array
    {
        $years = AcademicYear::query()->ordered()->get();
        $year = $years->firstWhere('id', $yearId) ?? $years->firstWhere('is_current', true) ?? $years->first();
        $title = Copy::get('NilaiKomponen.title');

        return [
            'title' => $title,
            'description' => Copy::get('NilaiKomponen.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'year' => $year instanceof AcademicYear ? ['id' => $year->id, 'name' => $year->name] : null,
            'years' => $years->map(static fn (AcademicYear $option): array => [
                'id' => $option->id,
                'name' => $option->name,
                'current' => $option->is_current,
                'url' => route('pengaturan.tes.nilai', ['tahun' => $option->id], absolute: false),
            ])->values()->all(),
            'components' => $year instanceof AcademicYear ? $this->components($year->id) : [],
            'limits' => [
                'name' => ScoreComponents::NAME_MAX,
                'code' => ScoreComponents::CODE_MAX,
                'option' => ScoreComponents::OPTION_MAX,
                'optionsMin' => ScoreComponents::OPTIONS_MIN,
                'optionsMax' => ScoreComponents::OPTIONS_MAX,
            ],
            'actions' => [
                'store' => route('pengaturan.tes.nilai.tambah', ['tahun' => $year?->id], absolute: false),
                'reorder' => route('pengaturan.tes.nilai.urutkan', ['tahun' => $year?->id], absolute: false),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function components(int $yearId): array
    {
        $rows = TestComponent::query()->ofYear($yearId)->withExists('results')->get();

        return array_values($rows->map(static function (TestComponent $component): array {
            $action = static fn (string $name): string => route('pengaturan.tes.nilai.'.$name, $component, absolute: false);

            return [
                'id' => $component->id,
                'name' => $component->name,
                'code' => $component->code,
                'kind' => $component->kind->value,
                'min' => self::plain($component->min_score),
                'max' => self::plain($component->max_score),
                'weight' => $component->kind === ComponentKind::Score ? self::plain($component->weight) : '',
                'options' => $component->grade_options ?? [],
                'active' => $component->is_active,
                'used' => (bool) $component->getAttribute('results_exists'),
                'actions' => ['update' => $action('ubah'), 'toggle' => $action('aktif'), 'destroy' => $action('hapus')],
            ];
        })->all());
    }

    private static function plain(?string $stored): string
    {
        return $stored === null ? '' : Decimal::plain($stored);
    }
}
