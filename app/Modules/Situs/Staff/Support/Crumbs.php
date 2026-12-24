<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Support;

use App\Modules\Pengaturan\Http\Support\Copy;

/** Title, description and breadcrumbs of a staff page of the public website: "Website", then the page. */
final class Crumbs
{
    /**
     * @param  string  $page  group in lang/<locale>/SitusAdmin.php with `title` and `description`
     * @return array{title: string, description: string, breadcrumbs: list<array{label: string}>}
     */
    public static function page(string $page): array
    {
        $title = Copy::get('SitusAdmin.'.$page.'.title');

        return [
            'title' => $title,
            'description' => Copy::get('SitusAdmin.'.$page.'.description'),
            'breadcrumbs' => [['label' => Copy::get('SitusAdmin.crumb')], ['label' => $title]],
        ];
    }
}
