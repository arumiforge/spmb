import type { SharedProps } from '@/types';

/** Shared props for component tests that mock usePage from @inertiajs/react. */
export function sharedProps(overrides: Partial<SharedProps> = {}): SharedProps {
    return {
        auth: { user: { id: 1, name: 'Ani Wijaya', username: 'ani', roles: ['Panitia'] } },
        can: [],
        menu: [],
        school: { name: 'SMP Contoh', shortName: 'SMP C', tagline: '', logo: null, primaryColor: '#2563EB' },
        errors: {},
        locale: 'id',
        dir: 'ltr',
        languages: [],
        urls: {
            home: '/',
            dashboard: '/admin',
            profile: '/admin/profil',
            password: '/admin/profil/kata-sandi',
            login: '/masuk',
            logout: '/keluar',
        },
        t: {},
        features: [],
        ...overrides,
    };
}
