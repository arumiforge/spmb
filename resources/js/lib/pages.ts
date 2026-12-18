import type { ComponentType } from 'react';

export type PageModule = { default: ComponentType };
/** `import.meta.glob` result: loaders (lazy, client) or modules (eager, SSR). */
export type PageMap = Record<string, PageModule | (() => Promise<PageModule>)>;

/**
 * Candidate source files of an Inertia component name, in lookup order (plan 1.2):
 *   'Error'                    → ./pages/Error.tsx
 *   'Demo/Beranda'             → ./pages/Demo/Beranda.tsx
 *   'Pendaftaran/Admin/Index'  → ./pages/Pendaftaran/Admin/Index.tsx, then
 *                                ../../app/Modules/Pendaftaran/Pages/Admin/Index.tsx
 * Pages that belong to no module live in resources/js/pages; module pages in app/Modules/<Name>/Pages.
 */
export function pagePaths(name: string): string[] {
    if (!/^[A-Za-z0-9_-]+(\/[A-Za-z0-9_-]+)*$/.test(name)) {
        throw new Error(`Invalid page name "${name}": use "<Page>", "<Folder>/<Page>" or "<Module>/<Page>".`);
    }

    const [owner, ...rest] = name.split('/');
    const paths = [`./pages/${name}.tsx`];

    if (rest.length > 0) {
        paths.push(`../../app/Modules/${owner}/Pages/${rest.join('/')}.tsx`);
    }

    return paths;
}

export async function resolvePage(name: string, pages: PageMap): Promise<PageModule> {
    const paths = pagePaths(name);
    const entry = paths.map((path) => pages[path]).find((found) => found !== undefined);

    if (!entry) {
        throw new Error(`Page not found: ${name} (${paths.join(' or ')})`);
    }

    return typeof entry === 'function' ? entry() : entry;
}
