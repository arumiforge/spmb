<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\GuardedDelete;
use Illuminate\Validation\ValidationException;

/**
 * Deletes an academic year, class, statement, wave or document type (D-224), audited through the model. A row still
 * in use (a foreign key with `RESTRICT` points to it) is refused with a friendly message (error key `row`) telling the
 * staff member to switch it off or archive it instead; the current academic year is never deleted.
 */
final class DeleteListItem
{
    /**
     * @throws ValidationException
     */
    public function handle(AcademicYear|ClassType|ClassStatement|RegistrationWave|DocumentType $row): void
    {
        if ($row instanceof AcademicYear && $row->is_current) {
            throw ValidationException::withMessages(['row' => (string) __('PengaturanData.academicYear.deleteCurrent')]);
        }

        $key = match (true) {
            $row instanceof AcademicYear => 'academicYear',
            $row instanceof ClassType => 'classType',
            $row instanceof ClassStatement => 'classStatement',
            $row instanceof RegistrationWave => 'wave',
            default => 'documentType',
        };

        GuardedDelete::delete($row, (string) __('PengaturanData.inUse.'.$key));
    }
}
