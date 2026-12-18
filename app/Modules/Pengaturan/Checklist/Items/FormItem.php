<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Checklist\Items;

use App\Modules\Pengaturan\Enums\FormStatus;
use App\Modules\Pengaturan\Models\FormDefinition;

/** A published version of the applicant form exists (D-228). */
final class FormItem extends PengaturanItem
{
    public function key(): string
    {
        return 'form';
    }

    public function permission(): string
    {
        return 'pengaturan.pendaftaran';
    }

    public function route(): string
    {
        return 'pengaturan.formulir';
    }

    public function done(): bool
    {
        return FormDefinition::query()->where('status', FormStatus::Published)->exists();
    }
}
