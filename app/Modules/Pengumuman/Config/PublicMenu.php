<?php

use Modules\Pengumuman\Models\AnnouncementModel;

/**
 * Link in the public website navigation (layouts/public, PublicProps::site()): "Pengumuman" shows only while at
 * least one announcement is visible (approved or published, publish time reached; D-156). The footer adds the
 * same link while it is in the menu (Situs FooterLinks::visible()). Lower order comes first.
 *
 * This file is required inside ModuleRegistry::collect(): keep variables in the closure so they cannot overwrite
 * the caller's.
 */
return (static function (): array {
    if (model(AnnouncementModel::class, false)->visible()->countAllResults() === 0) {
        return [];
    }

    return [['label' => lang('PengumumanPublik.nav'), 'url' => 'pengumuman', 'order' => 60]];
})();
