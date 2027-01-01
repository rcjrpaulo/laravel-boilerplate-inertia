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
        // The global route() comes from the @routes directive (Ziggy) in resources/views/app.blade.php
        languageOptions: { globals: { ...globals.browser, route: 'readonly' } },
        rules: {
            'no-console': 'error',
            // The tags of the project are kebab-case (<inertia-link>, <page-header>)
            'vue/component-name-in-template-casing': ['error', 'kebab-case', { registeredComponentsOnly: false }],
            'vue/multi-word-component-names': [
                'error',
                {
                    // Names inherited from Laravel Breeze or already used on the screens. New component: two words.
                    ignores: ['Alert', 'Button', 'Card', 'Checkbox', 'Dropdown', 'Input', 'Label', 'Pagination'],
                },
            ],
        },
    },
    {
        // Pages and layouts never become a tag with the file name: the page is resolved by the server
        // (Inertia::render('User/Index')) and the layout is imported under another name.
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
