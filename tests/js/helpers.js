import { mount } from '@vue/test-utils';
import { vi } from 'vitest';
import { defineComponent, h, reactive } from 'vue';

/**
 * Stand-in for <inertia-link>: a plain <a> that keeps method and type for the assertions.
 */
export const InertiaLink = defineComponent({
    name: 'InertiaLink',
    props: {
        href: { type: String, default: undefined },
        method: { type: String, default: undefined },
        as: { type: String, default: undefined },
    },
    setup(props, { slots }) {
        return () => h('a', { href: props.href, 'data-method': props.method, 'data-as': props.as }, slots.default?.());
    },
});

/**
 * Stand-in for the route() of Ziggy: returns "/route.name" (or "/route.name/parameter").
 */
export function makeRoute(current = 'dashboard') {
    return vi.fn((name, params) => {
        if (name === undefined) {
            return { current: candidate => candidate === current };
        }

        return params === undefined ? `/${name}` : `/${name}/${params}`;
    });
}

/**
 * Stand-in for $inertia: records the visits and creates forms like $inertia.form.
 */
export function makeInertia() {
    const forms = [];

    return {
        forms,
        get: vi.fn(),
        post: vi.fn(),
        delete: vi.fn(),
        form: vi.fn((data = {}) => {
            const form = reactive({
                ...data,
                processing: false,
                reset: vi.fn(),
                post: vi.fn(),
            });
            forms.push(form);

            return form;
        }),
    };
}

export const adminUser = { id: 1, name: 'Usuário Administrador', email: 'admin@admin.com', photo_url: null };

export function mountWith(component, { props = {}, page = {}, slots = {}, attachTo, current } = {}) {
    const inertia = makeInertia();
    const route = makeRoute(current);
    const $page = reactive({
        props: {
            auth: { user: adminUser },
            errors: {},
            flash: { success: null, warning: null, error: null },
            csrf_token: 'csrf-token',
            ...page,
        },
    });

    // In the methods the pages call the global route() (defined by the @routes directive)
    vi.stubGlobal('route', route);

    const wrapper = mount(component, {
        props,
        slots,
        attachTo,
        global: {
            mocks: { $page, $inertia: inertia, route },
            components: { InertiaLink },
        },
    });

    return { wrapper, inertia, route, $page };
}

export function fakeFile(name = 'photo.png') {
    return new File(['content'], name, { type: 'image/png' });
}

/**
 * Simulates choosing a file in an <input type="file">.
 */
export async function chooseFile(input, file) {
    Object.defineProperty(input.element, 'files', { value: [file], configurable: true });
    await input.trigger('change');
}
