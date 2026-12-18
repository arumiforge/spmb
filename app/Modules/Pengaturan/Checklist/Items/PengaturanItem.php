<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Checklist\Items;

use App\Modules\Pengaturan\Checklist\ChecklistItem;

/**
 * Base of the items Pengaturan registers (R8): label and hint from `lang/<locale>/PengaturanChecklist.php`
 * (`items.<key>.label`, `items.<key>.hint`); the module is core, so the items always apply.
 */
abstract class PengaturanItem implements ChecklistItem
{
    public function label(): string
    {
        return __('PengaturanChecklist.items.'.$this->key().'.label');
    }

    public function hint(): string
    {
        return __('PengaturanChecklist.items.'.$this->key().'.hint');
    }

    public function available(): bool
    {
        return true;
    }
}
