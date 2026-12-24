<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Support;

use App\Modules\Pengaturan\Http\Support\Copy;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Facades\Route;

/**
 * Links from the website pages to the settings that fill the rest of a public page: only those the signed-in staff
 * member may open.
 */
final readonly class SettingLinks
{
    /** Route name => permission; the texts are in lang/<locale>/SitusTampilan.php (`settingLinks`). */
    private const array PAGES = [
        'pengaturan.sekolah' => 'pengaturan.sekolah',
        'pengaturan.tampilan' => 'pengaturan.sekolah',
        'pengaturan.kelas' => 'pengaturan.pendaftaran',
        'pengaturan.jenis-dokumen' => 'pengaturan.pendaftaran',
        'pengaturan.alur' => 'pengaturan.pendaftaran',
        'pengaturan.gelombang' => 'pengaturan.pendaftaran',
    ];

    public function __construct(private Gate $gate) {}

    /**
     * @param  list<key-of<self::PAGES>>  $pages
     * @return list<array{label: string, url: string}>
     */
    public function for(array $pages): array
    {
        $links = [];

        foreach ($pages as $page) {
            if (Route::has($page) && $this->gate->allows(self::PAGES[$page])) {
                $links[] = [
                    'label' => Copy::get('SitusTampilan.settingLinks.'.str_replace('pengaturan.', '', $page)),
                    'url' => route($page, absolute: false),
                ];
            }
        }

        return $links;
    }
}
