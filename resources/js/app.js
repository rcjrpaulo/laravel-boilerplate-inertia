import { createInertiaApp, Link } from '@inertiajs/vue3';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

// The pages (resources/js/Pages/**/*.vue) are resolved by the @inertiajs/vite plugin.
createInertiaApp({
    pages: './Pages',
    progress: {
        color: '#4B5563',
    },
    withApp(app) {
        app
            // route() in the templates and in this.route() (the routes come from the @routes directive)
            .use(ZiggyVue)
            // <inertia-link> available in every component
            .component('InertiaLink', Link);
    },
});
