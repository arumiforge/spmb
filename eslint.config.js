// ESLint for the React + TypeScript sources. Generated code (Wayfinder routes and actions, generated types,
// icons) and build output (public/build, bootstrap/ssr) are not linted.
import js from '@eslint/js';
import reactHooks from 'eslint-plugin-react-hooks';
import reactRefresh from 'eslint-plugin-react-refresh';
import globals from 'globals';
import tseslint from 'typescript-eslint';

export default tseslint.config(
    {
        ignores: [
            'node_modules',
            'public',
            'vendor',
            'pro',
            'build',
            'bootstrap/ssr',
            'resources/js/routes',
            'resources/js/actions',
            'resources/js/wayfinder',
            'resources/js/types/generated.d.ts',
            'resources/js/icons/icons.generated.tsx',
        ],
    },
    {
        files: ['resources/js/**/*.{ts,tsx}', 'app/Modules/**/Pages/**/*.{ts,tsx}'],
        extends: [js.configs.recommended, ...tseslint.configs.recommended],
        languageOptions: { ecmaVersion: 2022, globals: globals.browser },
        plugins: { 'react-hooks': reactHooks, 'react-refresh': reactRefresh },
        rules: {
            ...reactHooks.configs.recommended.rules,
            'react-refresh/only-export-components': ['warn', { allowConstantExport: true }],
            '@typescript-eslint/consistent-type-imports': 'error',
            '@typescript-eslint/no-unused-vars': ['error', { argsIgnorePattern: '^_' }],
            // RTL (D-109): logical classes only (ms-/me-/ps-/pe-/start-/end-), never left/right ones.
            'no-restricted-syntax': [
                'error',
                {
                    selector: 'Literal[value=/(^|\\s|:)-?(ml|mr|pl|pr|left|right|rounded-l|rounded-r|border-l|border-r)-/]',
                    message: 'Use logical classes (ms-, me-, ps-, pe-, start-, end-, rounded-s, border-s) for RTL (D-109).',
                },
            ],
        },
    },
    {
        // Browser tests (Playwright, D-210): Node for the harness, browser globals inside page.evaluate.
        files: ['tests/Browser/**/*.ts'],
        extends: [js.configs.recommended, ...tseslint.configs.recommended],
        languageOptions: { ecmaVersion: 2023, globals: { ...globals.node, ...globals.browser } },
        rules: {
            '@typescript-eslint/consistent-type-imports': 'error',
            '@typescript-eslint/no-unused-vars': ['error', { argsIgnorePattern: '^_' }],
        },
    },
    {
        files: ['resources/js/components/ui/**/*.tsx'],
        rules: { 'react-refresh/only-export-components': 'off' },
    },
);
