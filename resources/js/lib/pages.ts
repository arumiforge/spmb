import type { ComponentType } from 'react';

type PageModule = { default: ComponentType };
type Loaders = Record<string, () => Promise<PageModule>>;

/**
 * Maps an Inertia component name to its source file (plan 1.2):
 *   'App/Dashboard'            → ./pages/Dashboard.tsx
 *   'Pendaftaran/Admin/Index'  → ../../app/Modules/Pendaftaran/Pages/Admin/Index.tsx
 */
export function pagePath(name: string): string {
    const [owner, ...rest] = name.split('/');

    if (!owner || rest.length === 0) {
        throw new Error(`Invalid page name "${name}": use "App/<Page>" or "<Module>/<Page>".`);
    }

    return owner === 'App' ? `./pages/${rest.join('/')}.tsx` : `../../app/Modules/${owner}/Pages/${rest.join('/')}.tsx`;
}

export async function resolvePage(name: string, pages: Loaders): Promise<PageModule> {
    const loader = pages[pagePath(name)];

    if (!loader) {
        throw new Error(`Page not found: ${name} (${pagePath(name)})`);
    }

    return loader();
}
