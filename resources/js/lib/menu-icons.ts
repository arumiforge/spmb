import type { IconName } from '@/icons/Icon';

/**
 * Menu icons are Lucide names (and a few older aliases) in the module menus sent with the `menu` shared
 * prop. React shows Hugeicons instead (D-136);
 * unknown names fall back to a neutral icon so a new menu entry never breaks the sidebar.
 */
export const MENU_ICONS: Record<string, IconName> = {
    'app-window': 'browser',
    book: 'book-open-01',
    'book-open': 'book-open-01',
    calendar: 'calendar-03',
    'calendar-days': 'calendar-check-in-01',
    'graduation-cap': 'school',
    'id-card': 'id',
    'list-checks': 'checkmark-badge-01',
    chart: 'pie-chart',
    'chart-pie': 'pie-chart',
    'chart-column': 'chart-column',
    'chart-line': 'chart-line-data-01',
    'chart-increase': 'chart-increase',
    globe: 'globe',
    'help-circle': 'help-circle',
    'time-quarter-pass': 'time-quarter-pass',
    'time-schedule': 'time-schedule',
    check: 'checkmark-circle-02',
    'circle-check': 'checkmark-circle-02',
    clipboard: 'clipboard',
    clock: 'clock-01',
    cog: 'setting-01',
    settings: 'setting-01',
    grid: 'grid-view',
    'layout-grid': 'grid-view',
    home: 'home-01',
    house: 'home-01',
    inbox: 'inbox',
    key: 'lock-key',
    lock: 'lock-key',
    link: 'link-01',
    megaphone: 'megaphone-01',
    'message-circle-question-mark': 'message-question',
    'circle-help': 'help-circle',
    'life-buoy': 'user-switch',
    plus: 'add-01',
    school: 'school',
    server: 'computer',
    shield: 'security-check',
    sparkles: 'sparkles',
    'user-check': 'user-check-01',
    'user-multiple': 'user-multiple',
    'file-verified': 'file-verified',
    users: 'user-group',
    user: 'user',
    'file-text': 'file-01',
    file: 'file-01',
    newspaper: 'news',
    bell: 'notification-01',
    mail: 'mail-01',
    search: 'search',
    upload: 'upload-04',
    download: 'download-04',
    package: 'package',
    wallet: 'wallet-01',
    banknote: 'money-01',
};

export const FALLBACK_MENU_ICON: IconName = 'dashboard-square-01';

export function menuIcon(name: string | null | undefined): IconName {
    return (name && MENU_ICONS[name]) || FALLBACK_MENU_ICON;
}
