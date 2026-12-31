import js from '@eslint/js';
import prettier from 'eslint-config-prettier/flat';
import vue from 'eslint-plugin-vue';
import globals from 'globals';

export default [
    { ignores: ['vendor/**', 'node_modules/**', 'public/**', 'storage/**', 'coverage/**'] },
    js.configs.recommended,
    ...vue.configs['flat/recommended'],
    {
        linterOptions: { reportUnusedDisableDirectives: 'error' },
        rules: {
            'no-var': 'error',
            'prefer-const': 'error',
            eqeqeq: ['error', 'always', { null: 'ignore' }],
            'no-unused-vars': ['error', { argsIgnorePattern: '^_', caughtErrorsIgnorePattern: '^_' }],
            'no-eval': 'error',
            'no-implied-eval': 'error',
            'no-new-func': 'error',
            complexity: ['error', 15],
            'max-depth': ['error', 4],
            'max-lines': ['error', { max: 400, skipBlankLines: true, skipComments: true }],
            'max-lines-per-function': ['error', { max: 80, skipBlankLines: true, skipComments: true }],
        },
    },
    {
        files: ['resources/js/**/*.{js,vue}'],
        // route() global vem da diretiva @routes (Ziggy) em resources/views/app.blade.php
        languageOptions: { globals: { ...globals.browser, route: 'readonly' } },
        rules: {
            'no-console': 'error',
            // As tags do projeto são kebab-case (<inertia-link>, <page-header>)
            'vue/component-name-in-template-casing': ['error', 'kebab-case', { registeredComponentsOnly: false }],
            'vue/multi-word-component-names': [
                'error',
                {
                    // Nomes herdados do Laravel Breeze ou já usados nas telas. Componente novo: duas palavras.
                    ignores: ['Alert', 'Button', 'Card', 'Checkbox', 'Dropdown', 'Input', 'Label', 'Pagination'],
                },
            ],
        },
    },
    {
        // Páginas e layouts nunca viram tag com o nome do arquivo: a página é resolvida pelo servidor
        // (Inertia::render('User/Index')) e o layout é importado com outro nome.
        files: ['resources/js/Pages/**/*.vue', 'resources/js/Layouts/**/*.vue'],
        rules: { 'vue/multi-word-component-names': 'off' },
    },
    {
        files: ['tests/js/**/*.js', '*.config.js'],
        languageOptions: { globals: { ...globals.browser, ...globals.node } },
        rules: { 'max-lines': 'off', 'max-lines-per-function': 'off' },
    },
    prettier,
];
