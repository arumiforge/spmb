// ESLint for the React + TypeScript sources only; the old resources/js/*.js files stay unlinted until the switch.
import js from '@eslint/js';
import reactHooks from 'eslint-plugin-react-hooks';
import reactRefresh from 'eslint-plugin-react-refresh';
import globals from 'globals';
import tseslint from 'typescript-eslint';

export default tseslint.config(
    { ignores: ['node_modules', 'public', 'vendor', 'pro', 'build', 'resources/js/*.js', 'resources/js/icons/icons.generated.tsx'] },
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
        files: ['resources/js/components/ui/**/*.tsx'],
        rules: { 'react-refresh/only-export-components': 'off' },
    },
);
