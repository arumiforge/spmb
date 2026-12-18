<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions;

use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Validation\ValidationException;

/**
 * Switches a class, statement, wave or document type on or off (D-224), audited through the model. Switching a wave
 * on is refused (error key `row`) when its time overlaps another active wave of the same year. Academic years are
 * archived through SaveAcademicYear (status) instead.
 */
final readonly class SetListItemActive
{
    public function __construct(private SaveRegistrationWave $waves) {}

    /**
     * @throws ValidationException
     */
    public function handle(ClassType|ClassStatement|RegistrationWave|DocumentType $row, bool $active): ClassType|ClassStatement|RegistrationWave|DocumentType
    {
        if ($active && $row instanceof RegistrationWave && ! $row->is_active) {
            $other = $this->waves->overlapping($row->academic_year_id, $row->opens_at, $row->closes_at, $row->id);

            if ($other instanceof RegistrationWave) {
                throw ValidationException::withMessages(['row' => (string) __('PengaturanData.wave.overlap', ['name' => $other->name])]);
            }
        }

        $row->is_active = $active;
        $row->save();

        return $row;
    }
}
