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
} as const;
