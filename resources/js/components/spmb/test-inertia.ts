/**
 * Test double for @inertiajs/react, used by the kit tests only:
 *   vi.mock('@inertiajs/react', () => import('./test-inertia'));
 * `setPage()` changes what usePage() returns; `router` methods are vi.fn() spies.
 */
import { vi } from 'vitest';

import type { Flash, SharedProps } from '@/types';

export interface TestPage {
    url: string;
    component: string;
    props: Partial<SharedProps> & Record<string, unknown>;
    flash: Flash;
}

const basePage = (): TestPage => ({
    url: '/admin/contoh',
    component: 'App/Test',
    props: { t: {}, errors: {}, dir: 'ltr', locale: 'id' },
    flash: {},
});

let page: TestPage = basePage();

export function setPage(next: Partial<TestPage>): void {
    page = { ...basePage(), ...next, props: { ...basePage().props, ...(next.props ?? {}) } };
}

export function resetPage(): void {
    page = basePage();
}

export function usePage() {
    return page;
}

export const router = {
    get: vi.fn(),
    post: vi.fn(),
    put: vi.fn(),
    patch: vi.fn(),
    delete: vi.fn(),
    visit: vi.fn(),
    replace: vi.fn(),
    reload: vi.fn(),
    replaceProp: vi.fn(),
    on: vi.fn(() => () => {}),
};
