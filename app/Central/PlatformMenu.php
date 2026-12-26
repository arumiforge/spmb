<?php

declare(strict_types=1);

namespace App\Central;

use App\Http\Data\MenuGroupData;
use App\Http\Data\MenuItemData;
use Illuminate\Support\Facades\Route;

/**
 * The sidebar of a Platform Admin on a central host (shared prop `menu`, App\Http\Frontend\SharedProps::menu()).
 * Platform pages are named on the first central host only, so entries link by path on the current host. A page
 * whose route is not registered (a module that is not installed) is left out.
 */
final class PlatformMenu
{
    /**
     * Entries: label key in lang/id/AdminPlatform.php, path, route name (null: always there), icon.
     *
     * @var list<array{0: string, 1: string, 2: string|null, 3: string}>
     */
    private const array ITEMS = [
        ['home', '/', null, 'home'],
        ['schools', '/sekolah', 'platform.sekolah.index', 'school'],
        // R9 billing (D-230)
        ['plans', '/paket', 'platform.paket.index', 'package'],
        ['subscriptions', '/langganan', 'platform.langganan.index', 'calendar-days'],
        ['payments', '/pembayaran', 'platform.pembayaran.index', 'wallet'],
        // R9 billing end
        ['server', '/kondisi-server', 'platform.server', 'server'],
        ['queues', '/horizon', 'horizon.index', 'chart-line'],
        ['settings', '/pengaturan-platform', 'platform.pengaturan', 'settings'],
        // Tanya Asisten (D-278)
        ['ai', '/koneksi-ai', 'platform.ai.index', 'message-circle-question-mark'],
        ['admins', '/admin-platform', 'platform.admin.index', 'users'],
        ['support', '/akses-dukungan', 'platform.dukungan', 'key'],
        ['reference', '/referensi', 'platform.referensi.index', 'book'],
    ];

    /**
     * @return list<MenuGroupData>
     */
    public static function groups(): array
    {
        $items = [];

        foreach (self::ITEMS as [$key, $path, $route, $icon]) {
            if ($route !== null && ! Route::has($route)) {
                continue;
            }

            $pattern = ltrim($path, '/');
            $label = __('AdminPlatform.menu.'.$key);
            $items[] = new MenuItemData(
                label: is_string($label) ? $label : $key,
                url: url($path),
                icon: $icon,
                active: $pattern === '' ? request()->is('/') : request()->is($pattern, $pattern.'/*'),
            );
        }

        return [new MenuGroupData(label: '', items: $items)];
    }
}
