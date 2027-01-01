import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import Authenticated from '@/Layouts/Authenticated.vue';
import Guest from '@/Layouts/Guest.vue';
import { adminUser, mountWith } from './helpers';

describe('Guest layout', () => {
    it('shows the logo with a link to the home page and the screen content', () => {
        const { wrapper } = mountWith(Guest, { slots: { default: '<p id="content">Formulário</p>' } });

        expect(wrapper.find('a').attributes('href')).toBe('/');
        expect(wrapper.find('a svg').exists()).toBe(true);
        expect(wrapper.find('#content').text()).toBe('Formulário');
    });
});

describe('Authenticated layout', () => {
    const slots = { default: '<p id="content">Conteúdo</p>' };
    const alerts = (wrapper, type) => wrapper.findAll(`[role=alert][data-type=${type}]`).map(alert => alert.text());
    const openModal = wrapper => wrapper.find('#open-photo-modal').trigger('click');

    it('shows the menu, the user name and the screen content', () => {
        const { wrapper } = mountWith(Authenticated, { slots });

        expect(wrapper.find('#open-photo-modal').text()).toBe('Usuário Administrador');
        expect(wrapper.find('main #content').text()).toBe('Conteúdo');
        expect(wrapper.findAll('#menu nav a').map(a => [a.text(), a.attributes('href')])).toEqual([
            ['Dashboard', '/dashboard'],
            ['Usuários', '/users.index'],
            ['Papéis', '/roles.index'],
        ]);
    });

    it('highlights in the menu only the area where the user is', () => {
        const { wrapper } = mountWith(Authenticated, { slots, current: 'users.*' });
        const highlighted = wrapper.findAll('#menu nav a').filter(a => a.classes('bg-indigo-600'));

        expect(highlighted.map(a => a.text())).toEqual(['Usuários']);
    });

    it('the "Sair" button logs out through POST', () => {
        const { wrapper } = mountWith(Authenticated, { slots });
        const logout = wrapper.findAll('a').find(a => a.text() === 'Sair');

        expect(logout.attributes('href')).toBe('/logout');
        expect(logout.attributes('data-method')).toBe('post');
        expect(logout.attributes('data-as')).toBe('button');
    });

    it('uses the default image when the user has no photo', async () => {
        const { wrapper } = mountWith(Authenticated, { slots });
        await openModal(wrapper);

        expect(wrapper.find('#open-photo-modal img').attributes('src')).toBe('/images/profile.png');
        expect(wrapper.find('#photo-modal img').attributes('src')).toBe('/images/profile.png');
    });

    it('uses the user photo (public address) when there is one', async () => {
        const user = { ...adminUser, photo: 'files/user/1/photo.png', photo_url: '/storage/files/user/1/photo.png' };
        const { wrapper } = mountWith(Authenticated, { slots, page: { auth: { user } } });
        await openModal(wrapper);

        expect(wrapper.find('#open-photo-modal img').attributes('src')).toBe('/storage/files/user/1/photo.png');
        expect(wrapper.find('#photo-modal img').attributes('src')).toBe('/storage/files/user/1/photo.png');
    });

    it('the user name opens the photo modal, which sends the file through PUT to their own user', async () => {
        const { wrapper } = mountWith(Authenticated, { slots });

        expect(wrapper.find('#photo-modal').exists()).toBe(false);
        await openModal(wrapper);

        const form = wrapper.find('#photo-modal form');
        expect(form.attributes('action')).toBe('/users.update/1');
        expect(form.attributes('method')).toBe('POST');
        expect(form.attributes('enctype')).toBe('multipart/form-data');
        expect(form.find('input[name=_token]').element.value).toBe('csrf-token');
        expect(form.find('input[name=_method]').element.value).toBe('PUT');
        expect(form.find('input[name=photo]').attributes('type')).toBe('file');
        expect(form.find('input[name=photo]').attributes()).toHaveProperty('required');
        expect(form.find('button[type=submit]').text()).toBe('Atualizar foto');
    });

    it('the photo modal closes on the X, on the "Fechar" button and when clicking outside, but not when clicking inside', async () => {
        const { wrapper } = mountWith(Authenticated, { slots });
        const modal = () => wrapper.find('#photo-modal');

        await openModal(wrapper);
        await modal().find('h2').trigger('click');
        expect(modal().exists()).toBe(true);

        await modal().find('button[aria-label=Fechar]').trigger('click');
        expect(modal().exists()).toBe(false);

        await openModal(wrapper);
        await modal()
            .findAll('button')
            .find(button => button.text() === 'Fechar')
            .trigger('click');
        expect(modal().exists()).toBe(false);

        await openModal(wrapper);
        await modal().trigger('click');
        expect(modal().exists()).toBe(false);
    });

    it('the Esc key closes the modal, and the other keys do not', async () => {
        const { wrapper } = mountWith(Authenticated, { slots });
        const press = async key => {
            document.dispatchEvent(new KeyboardEvent('keydown', { key }));
            await wrapper.vm.$nextTick();
        };

        await openModal(wrapper);
        await press('a');
        expect(wrapper.find('#photo-modal').exists()).toBe(true);

        await press('Escape');
        expect(wrapper.find('#photo-modal').exists()).toBe(false);
    });

    it('stops listening to the keyboard when it leaves the screen', () => {
        const remove = vi.spyOn(document, 'removeEventListener');
        const { wrapper } = mountWith(Authenticated, { slots });
        const { closeOnEscape } = wrapper.vm;

        wrapper.unmount();

        expect(remove).toHaveBeenCalledWith('keydown', closeOnEscape);
    });

    describe('menu button', () => {
        const originalWidth = window.innerWidth;
        const toggle = wrapper => wrapper.find('#toggle-menu').trigger('click');

        beforeEach(() => {
            window.innerWidth = 1280;
        });
        afterEach(() => {
            window.innerWidth = originalWidth;
        });

        it('on a computer it collapses the menu, and the choice lasts for the next page', async () => {
            const first = mountWith(Authenticated, { slots }).wrapper;
            expect(first.find('#menu').classes()).toContain('lg:visible');

            await toggle(first);
            expect(first.find('#menu').classes()).not.toContain('lg:visible');

            const next = mountWith(Authenticated, { slots }).wrapper;
            expect(next.find('#menu').classes()).not.toContain('lg:visible');

            await toggle(next);
            expect(next.find('#menu').classes()).toContain('lg:visible');
        });

        it('on a phone it opens the menu over the screen and closes when tapping outside', async () => {
            window.innerWidth = 390;
            const { wrapper } = mountWith(Authenticated, { slots });

            expect(wrapper.find('#menu').classes()).toContain('invisible');
            expect(wrapper.find('#menu-overlay').exists()).toBe(false);

            await toggle(wrapper);
            expect(wrapper.find('#menu').classes()).toContain('visible');

            await wrapper.find('#menu-overlay').trigger('click');
            expect(wrapper.find('#menu').classes()).toContain('invisible');
        });
    });

    it('only shows the header when the screen defines one', () => {
        const without = mountWith(Authenticated, { slots }).wrapper;
        const withHeader = mountWith(Authenticated, {
            slots: { ...slots, header: '<h1 id="title">Usuários</h1>' },
        }).wrapper;

        expect(without.find('main h1').exists()).toBe(false);
        expect(withHeader.find('main #title').text()).toBe('Usuários');
    });

    it('shows no alerts when there are no messages', () => {
        const { wrapper } = mountWith(Authenticated, { slots });

        expect(wrapper.findAll('[role=alert]')).toHaveLength(0);
    });

    it('shows the success, warning and error messages coming from the server', () => {
        const { wrapper } = mountWith(Authenticated, {
            slots,
            page: {
                flash: {
                    success: 'Usuário criado com sucesso !',
                    warning: 'Atenção',
                    error: 'Houve um erro inesperado',
                },
            },
        });

        expect(alerts(wrapper, 'success')).toEqual(['Usuário criado com sucesso !']);
        expect(alerts(wrapper, 'warning')).toEqual(['Atenção']);
        expect(alerts(wrapper, 'error')).toEqual(['Houve um erro inesperado']);
    });

    it('shows each validation error in a red alert', () => {
        const { wrapper } = mountWith(Authenticated, {
            slots,
            page: { errors: { name: 'O campo nome é obrigatório.', email: 'O campo email é obrigatório.' } },
        });

        expect(alerts(wrapper, 'error')).toEqual(['O campo nome é obrigatório.', 'O campo email é obrigatório.']);
        expect(wrapper.find('[role=alert]').classes()).toContain('text-red-800');
    });

    it('works even if the server does not send the error list', () => {
        const { wrapper } = mountWith(Authenticated, { slots, page: { errors: null } });

        expect(wrapper.findAll('[role=alert]')).toHaveLength(0);
    });
});
