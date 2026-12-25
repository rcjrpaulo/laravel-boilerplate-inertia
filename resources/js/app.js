import { createInertiaApp, Link } from '@inertiajs/vue3';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

// As páginas (resources/js/Pages/**/*.vue) são resolvidas pelo plugin @inertiajs/vite.
createInertiaApp({
    pages: './Pages',
    progress: {
        color: '#4B5563',
    },
    withApp(app) {
        app
            // route() nos templates e em this.route() (as rotas vêm da diretiva @routes)
            .use(ZiggyVue)
            // <inertia-link> disponível em todos os componentes
            .component('InertiaLink', Link);
    },
});
