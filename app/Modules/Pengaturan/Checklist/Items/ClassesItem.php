<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Checklist\Items;

use App\Modules\Pengaturan\Models\ClassType;

/** At least one active class an applicant can choose. */
final class ClassesItem extends PengaturanItem
{
    public function key(): string
    {
        return 'classes';
    }

    public function permission(): string
    {
        return 'pengaturan.pendaftaran';
    }

    public function route(): string
    {
        return 'pengaturan.kelas';
    }

    public function done(): bool
    {
        return ClassType::query()->active()->exists();
    }
}
