import { describe, expect, it } from 'vitest';

import { pagePaths, resolvePage } from './pages';

describe('pagePaths', () => {
    it('maps single names to resources/js/pages', () => {
        expect(pagePaths('Error')).toEqual(['./pages/Error.tsx']);
    });

    it('tries resources/js/pages first, then app/Modules/<Name>/Pages', () => {
        expect(pagePaths('Pendaftaran/Admin/Index')).toEqual([
            './pages/Pendaftaran/Admin/Index.tsx',
            '../../app/Modules/Pendaftaran/Pages/Admin/Index.tsx',
        ]);
    });

    it('rejects names that could leave the page folders', () => {
        expect(() => pagePaths('../secret')).toThrow(/Invalid page name/);
        expect(() => pagePaths('')).toThrow(/Invalid page name/);
    });
});

describe('resolvePage', () => {
    const Page = () => null;
    const ModulePage = () => null;

    it('loads lazy pages and fails clearly for unknown pages', async () => {
        const pages = {
            './pages/Demo/Beranda.tsx': async () => ({ default: Page }),
            '../../app/Modules/Pendaftaran/Pages/Admin/Index.tsx': async () => ({ default: ModulePage }),
        };

        await expect(resolvePage('Demo/Beranda', pages)).resolves.toEqual({ default: Page });
        await expect(resolvePage('Pendaftaran/Admin/Index', pages)).resolves.toEqual({ default: ModulePage });
        await expect(resolvePage('Missing', pages)).rejects.toThrow(/Page not found: Missing/);
    });

    it('accepts eager modules (SSR bundle)', async () => {
        await expect(resolvePage('Error', { './pages/Error.tsx': { default: Page } })).resolves.toEqual({
            default: Page,
        });
    });
});
