/**
 * Fixed texts of the admin shell. The dashboard is Indonesian only (plan 1.4), and the shell must work on
 * every admin page whatever language files the page asked for, so these few labels live here rather than
 * in the `t` prop. Keep them in step with the old layout's App.* lines.
 */
export const shellText = {
    mainMenu: 'Menu utama',
    toggleMenu: 'Buka atau tutup menu',
    userMenu: 'Menu akun',
    breadcrumb: 'Lokasi halaman',
    myProfile: 'Profil saya',
    changePassword: 'Ganti kata sandi',
    viewSite: 'Lihat halaman depan',
    logout: 'Keluar',
    darkMode: 'Tampilan gelap',
    lightMode: 'Tampilan terang',
    skipToContent: 'Langsung ke isi halaman',
    /** D-087: plain text, no link, at the end of the dashboard footer. */
    developedBy: 'Developed by : Mr. F',
} as const;

/** One or two letters for the avatar: first letters of the first and last name. */
export function initials(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);

    return (
        ((parts[0]?.[0] ?? '') + (parts.length > 1 ? (parts[parts.length - 1]?.[0] ?? '') : '')).toUpperCase() || '?'
    );
}
