import { usePage } from '@inertiajs/react';
import { useEffect, useSyncExternalStore } from 'react';

import { Toaster as BaseToaster } from '@/components/ui/sonner';
import type { Flash, SharedProps } from '@/types';

import { showFlash } from './flash';

function subscribeDark(callback: () => void) {
    const observer = new MutationObserver(callback);
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    return () => observer.disconnect();
}

const DESKTOP = '(min-width: 640px)';

function subscribeDesktop(callback: () => void) {
    if (typeof window.matchMedia !== 'function') {
        return () => {};
    }
    const query = window.matchMedia(DESKTOP);
    query.addEventListener('change', callback);

    return () => query.removeEventListener('change', callback);
}

const isDark = () => document.documentElement.classList.contains('dark');
const isDesktop = () => typeof window.matchMedia === 'function' && window.matchMedia(DESKTOP).matches;

/**
 * App-wide toaster: render `<Toaster />` once in each layout. Top centre on phones, bottom end on wider screens
 * (bottom left in Arabic), follows the `dark` class on <html>, and shows the page's flash messages.
 */
export function Toaster() {
    const page = usePage<SharedProps>();
    const dir = page.props.dir === 'rtl' ? 'rtl' : 'ltr';
    const dark = useSyncExternalStore(subscribeDark, isDark, () => false);
    const desktop = useSyncExternalStore(subscribeDesktop, isDesktop, () => true);
    const flash = page.flash as Flash | undefined;

    useEffect(() => showFlash(flash), [flash]);

    return (
        <BaseToaster
            dir={dir}
            theme={dark ? 'dark' : 'light'}
            position={desktop ? (dir === 'rtl' ? 'bottom-left' : 'bottom-right') : 'top-center'}
            closeButton
        />
    );
}
