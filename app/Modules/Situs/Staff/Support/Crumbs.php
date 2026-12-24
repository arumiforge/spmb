<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Support;

use App\Modules\Pengaturan\Http\Support\Copy;

/** Title, description and breadcrumbs of a staff page of the public website: "Website", then the page. */
final class Crumbs
{
    /**
     * @param  string  $page  group with `title` and `description` in the language file
     * @param  string  $file  language file under lang/<locale>
     * @return array{title: string, description: string, breadcrumbs: list<array{label: string}>}
     */
    public static function page(string $page, string $file = 'SitusAdmin'): array
    {
        $title = Copy::get($file.'.'.$page.'.title');

        return [
            'title' => $title,
            'description' => Copy::get($file.'.'.$page.'.description'),
            'breadcrumbs' => [['label' => Copy::get('SitusAdmin.crumb')], ['label' => $title]],
        ];
    }
}
