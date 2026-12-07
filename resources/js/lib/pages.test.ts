import { describe, expect, it } from 'vitest';

import { pagePath, resolvePage } from './pages';

describe('pagePath', () => {
    it('maps App pages to resources/js/pages', () => {
        expect(pagePath('App/Dashboard')).toBe('./pages/Dashboard.tsx');
    });

    it('maps module pages to app/Modules/<Name>/Pages', () => {
        expect(pagePath('Pendaftaran/Admin/Index')).toBe('../../app/Modules/Pendaftaran/Pages/Admin/Index.tsx');
    });

    it('rejects names without an owner', () => {
        expect(() => pagePath('Dashboard')).toThrow(/Invalid page name/);
    });
});

describe('resolvePage', () => {
    it('loads the module and fails clearly for unknown pages', async () => {
        const Page = () => null;
        const pages = { './pages/Dashboard.tsx': async () => ({ default: Page }) };

        await expect(resolvePage('App/Dashboard', pages)).resolves.toEqual({ default: Page });
        await expect(resolvePage('App/Missing', pages)).rejects.toThrow(/Page not found: App\/Missing/);
    });
});
