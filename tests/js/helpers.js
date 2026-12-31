import { mount } from '@vue/test-utils';
import { vi } from 'vitest';
import { defineComponent, h, reactive } from 'vue';

/**
 * Substituto do <inertia-link>: um <a> comum que guarda método e tipo para as verificações.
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
 * Substituto do route() do Ziggy: devolve "/nome.da.rota" (ou "/nome.da.rota/parametro").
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
 * Substituto do $inertia: registra as visitas e cria formulários como o $inertia.form.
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
            csrf_token: 'token-csrf',
            ...page,
        },
    });

    // Nos métodos as páginas chamam route() global (definido pela diretiva @routes)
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

export function fakeFile(name = 'foto.png') {
    return new File(['conteudo'], name, { type: 'image/png' });
}

/**
 * Simula a escolha de um arquivo em um <input type="file">.
 */
export async function chooseFile(input, file) {
    Object.defineProperty(input.element, 'files', { value: [file], configurable: true });
    await input.trigger('change');
}
