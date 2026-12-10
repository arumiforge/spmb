import { useEffect, useState } from 'react';

/**
 * Id of the section in view, for the contents list of a long public page (Tanya Jawab topics, guide sections).
 * Watches the elements with these ids through IntersectionObserver inside an effect, so the server render and
 * browsers without the API simply get null (nothing highlighted). The first section in page order that crosses
 * the upper part of the screen wins.
 *
 * Shared by the Panduan pages (imported through @modules); a candidate for resources/js/hooks.
 */
export function useActiveSection(ids: string[]): string | null {
    const [active, setActive] = useState<string | null>(null);
    const key = ids.join('\n');

    useEffect(() => {
        if (typeof IntersectionObserver === 'undefined' || key === '') {
            return;
        }

        const order = key.split('\n');
        const elements = order
            .map((id) => document.getElementById(id))
            .filter((element): element is HTMLElement => element !== null);
        const inView = new Set<string>();

        const observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        inView.add(entry.target.id);
                    } else {
                        inView.delete(entry.target.id);
                    }
                }
                const first = order.find((id) => inView.has(id));
                if (first !== undefined) {
                    setActive(first);
                }
            },
            // A band from below the sticky header to 40% of the screen height.
            { rootMargin: '-80px 0px -60% 0px' },
        );

        elements.forEach((element) => observer.observe(element));

        return () => observer.disconnect();
    }, [key]);

    return active;
}
