import { sharedProps as baseProps } from '@/test/inertia';
import type { SharedProps } from '@/types';

/** Shared props of a signed-in staff member, for component tests that mock usePage from @inertiajs/react. */
export function sharedProps(overrides: Partial<SharedProps> = {}): SharedProps {
    return baseProps({
        auth: {
            user: {
                id: 1,
                name: 'Ani Wijaya',
                username: 'ani',
                email: 'ani@contoh.test',
                isSupport: false,
                isPlatform: false,
                roles: ['Panitia'],
            },
        },
        ...overrides,
    });
}
