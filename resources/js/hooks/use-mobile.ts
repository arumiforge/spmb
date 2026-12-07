import { useEffect, useState } from 'react';

/** Below Tailwind's `md` breakpoint the admin sidebar becomes a sheet (D-137). */
export const MOBILE_BREAKPOINT = 768;

/** True on phone widths; follows window resizes. Adapted from shadcn/ui (MIT). */
export function useIsMobile(): boolean {
    const [isMobile, setIsMobile] = useState<boolean>(() =>
        typeof window === 'undefined' ? false : window.innerWidth < MOBILE_BREAKPOINT,
    );

    useEffect(() => {
        const query = window.matchMedia(`(max-width: ${MOBILE_BREAKPOINT - 1}px)`);
        const onChange = () => setIsMobile(window.innerWidth < MOBILE_BREAKPOINT);

        query.addEventListener('change', onChange);
        onChange();

        return () => query.removeEventListener('change', onChange);
    }, []);

    return isMobile;
}
