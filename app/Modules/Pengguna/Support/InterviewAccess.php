<?php

declare(strict_types=1);

namespace App\Modules\Pengguna\Support;

use App\Models\User;

/**
 * Access to the parent interview (D-126, D-161), given to a user directly and never through a role (D-208):
 * none, view (`wawancara.view`) or view and fill in (`wawancara.view` + `wawancara.edit`).
 */
enum InterviewAccess: string
{
    case None = 'none';
    case View = 'view';
    case Edit = 'edit';

    public const string VIEW = 'wawancara.view';

    public const string EDIT = 'wawancara.edit';

    public static function of(User $user): self
    {
        $direct = $user->getDirectPermissions()->pluck('name')->all();

        return match (true) {
            in_array(self::EDIT, $direct, true) => self::Edit,
            in_array(self::VIEW, $direct, true) => self::View,
            default => self::None,
        };
    }

    /**
     * Direct permissions of this level.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::None => [],
            self::View => [self::VIEW],
            self::Edit => [self::VIEW, self::EDIT],
        };
    }

    public function label(): string
    {
        return Copy::get('interview.'.$this->value);
    }
}
