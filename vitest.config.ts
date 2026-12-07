import { defineConfig, mergeConfig } from 'vitest/config';

import viteConfig from './vite.config';

export default mergeConfig(
    viteConfig,
    defineConfig({
        test: {
            environment: 'jsdom',
            globals: false,
            setupFiles: ['resources/js/test/setup.ts'],
            include: ['resources/js/**/*.test.{ts,tsx}', 'app/Modules/**/Pages/**/*.test.{ts,tsx}', 'scripts/**/*.test.mjs'],
            css: false,
        },
    }),
);
