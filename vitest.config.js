import vue from '@vitejs/plugin-vue';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vitest/config';

// Testes dos componentes, layouts e páginas Vue (resources/js) com cobertura mínima de 99%.
export default defineConfig({
    plugins: [vue()],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
    },
    test: {
        environment: 'jsdom',
        include: ['tests/js/**/*.test.js'],
        maxWorkers: 2,
        restoreMocks: true,
        coverage: {
            provider: 'v8',
            include: ['resources/js/**/*.{js,vue}'],
            // app.js só inicializa o Inertia (createInertiaApp + plugins), não tem regra do projeto
            exclude: ['resources/js/app.js'],
            reporter: ['text', 'text-summary'],
            reportsDirectory: 'coverage',
            thresholds: {
                statements: 99,
                branches: 99,
                functions: 99,
                lines: 99,
            },
        },
    },
});
