<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Checklist\Items;

use App\Models\User;

/** At least two active staff accounts (support accounts of the platform do not count, D-209). */
final class TeamItem extends PengaturanItem
{
    public const int MINIMUM = 2;

    public function key(): string
    {
        return 'team';
    }

    public function permission(): string
    {
        return 'pengguna.create';
    }

    public function route(): string
    {
        return 'pengguna.index';
    }

    public function done(): bool
    {
        return User::query()->staff()->active()->limit(self::MINIMUM)->count() >= self::MINIMUM;
    }
}
