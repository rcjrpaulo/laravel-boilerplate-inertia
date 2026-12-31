import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import Authenticated from '@/Layouts/Authenticated.vue';
import Guest from '@/Layouts/Guest.vue';
import { adminUser, mountWith } from './helpers';

describe('Layout Guest', () => {
    it('mostra o logo com link para a página inicial e o conteúdo da tela', () => {
        const { wrapper } = mountWith(Guest, { slots: { default: '<p id="conteudo">Formulário</p>' } });

        expect(wrapper.find('a').attributes('href')).toBe('/');
        expect(wrapper.find('a svg').exists()).toBe(true);
        expect(wrapper.find('#conteudo').text()).toBe('Formulário');
    });
});

describe('Layout Authenticated', () => {
    const slots = { default: '<p id="conteudo">Conteúdo</p>' };
    const alerts = (wrapper, type) => wrapper.findAll(`[role=alert][data-type=${type}]`).map(alert => alert.text());
    const openModal = wrapper => wrapper.find('#open-photo-modal').trigger('click');

    it('mostra o menu, o nome do usuário e o conteúdo da tela', () => {
        const { wrapper } = mountWith(Authenticated, { slots });

        expect(wrapper.find('#open-photo-modal').text()).toBe('Usuário Administrador');
        expect(wrapper.find('main #conteudo').text()).toBe('Conteúdo');
        expect(wrapper.findAll('#menu nav a').map(a => [a.text(), a.attributes('href')])).toEqual([
            ['Dashboard', '/dashboard'],
            ['Usuários', '/users.index'],
            ['Papéis', '/roles.index'],
        ]);
    });

    it('destaca no menu só a área em que o usuário está', () => {
        const { wrapper } = mountWith(Authenticated, { slots, current: 'users.*' });
        const highlighted = wrapper.findAll('#menu nav a').filter(a => a.classes('bg-indigo-600'));

        expect(highlighted.map(a => a.text())).toEqual(['Usuários']);
    });

    it('o botão Sair faz logout por POST', () => {
        const { wrapper } = mountWith(Authenticated, { slots });
        const logout = wrapper.findAll('a').find(a => a.text() === 'Sair');

        expect(logout.attributes('href')).toBe('/logout');
        expect(logout.attributes('data-method')).toBe('post');
        expect(logout.attributes('data-as')).toBe('button');
    });

    it('usa a imagem padrão quando o usuário não tem foto', async () => {
        const { wrapper } = mountWith(Authenticated, { slots });
        await openModal(wrapper);

        expect(wrapper.find('#open-photo-modal img').attributes('src')).toBe('/images/profile.png');
        expect(wrapper.find('#photo-modal img').attributes('src')).toBe('/images/profile.png');
    });

    it('usa a foto do usuário (endereço público) quando ela existe', async () => {
        const user = { ...adminUser, photo: 'files/user/1/foto.png', photo_url: '/storage/files/user/1/foto.png' };
        const { wrapper } = mountWith(Authenticated, { slots, page: { auth: { user } } });
        await openModal(wrapper);

        expect(wrapper.find('#open-photo-modal img').attributes('src')).toBe('/storage/files/user/1/foto.png');
        expect(wrapper.find('#photo-modal img').attributes('src')).toBe('/storage/files/user/1/foto.png');
    });

    it('o nome do usuário abre o modal de foto, que envia o arquivo por PUT para o próprio usuário', async () => {
        const { wrapper } = mountWith(Authenticated, { slots });

        expect(wrapper.find('#photo-modal').exists()).toBe(false);
        await openModal(wrapper);

        const form = wrapper.find('#photo-modal form');
        expect(form.attributes('action')).toBe('/users.update/1');
        expect(form.attributes('method')).toBe('POST');
        expect(form.attributes('enctype')).toBe('multipart/form-data');
        expect(form.find('input[name=_token]').element.value).toBe('token-csrf');
        expect(form.find('input[name=_method]').element.value).toBe('PUT');
        expect(form.find('input[name=photo]').attributes('type')).toBe('file');
        expect(form.find('input[name=photo]').attributes()).toHaveProperty('required');
        expect(form.find('button[type=submit]').text()).toBe('Atualizar foto');
    });

    it('o modal de foto fecha no X, no botão Fechar e ao clicar fora, mas não ao clicar dentro', async () => {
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

    it('a tecla Esc fecha o modal, e as outras teclas não', async () => {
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

    it('para de ouvir o teclado quando sai da tela', () => {
        const remove = vi.spyOn(document, 'removeEventListener');
        const { wrapper } = mountWith(Authenticated, { slots });
        const { closeOnEscape } = wrapper.vm;

        wrapper.unmount();

        expect(remove).toHaveBeenCalledWith('keydown', closeOnEscape);
    });

    describe('botão do menu', () => {
        const originalWidth = window.innerWidth;
        const toggle = wrapper => wrapper.find('#toggle-menu').trigger('click');

        beforeEach(() => {
            window.innerWidth = 1280;
        });
        afterEach(() => {
            window.innerWidth = originalWidth;
        });

        it('no computador recolhe o menu, e a escolha vale para a próxima página', async () => {
            const first = mountWith(Authenticated, { slots }).wrapper;
            expect(first.find('#menu').classes()).toContain('lg:visible');

            await toggle(first);
            expect(first.find('#menu').classes()).not.toContain('lg:visible');

            const next = mountWith(Authenticated, { slots }).wrapper;
            expect(next.find('#menu').classes()).not.toContain('lg:visible');

            await toggle(next);
            expect(next.find('#menu').classes()).toContain('lg:visible');
        });

        it('no celular abre o menu por cima da tela e fecha ao tocar fora', async () => {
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

    it('só mostra o cabeçalho quando a tela define um', () => {
        const without = mountWith(Authenticated, { slots }).wrapper;
        const withHeader = mountWith(Authenticated, {
            slots: { ...slots, header: '<h1 id="titulo">Usuários</h1>' },
        }).wrapper;

        expect(without.find('main h1').exists()).toBe(false);
        expect(withHeader.find('main #titulo').text()).toBe('Usuários');
    });

    it('não mostra alertas quando não há mensagens', () => {
        const { wrapper } = mountWith(Authenticated, { slots });

        expect(wrapper.findAll('[role=alert]')).toHaveLength(0);
    });

    it('mostra as mensagens de sucesso, aviso e erro vindas do servidor', () => {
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

    it('mostra cada erro de validação em um alerta vermelho', () => {
        const { wrapper } = mountWith(Authenticated, {
            slots,
            page: { errors: { name: 'O campo nome é obrigatório.', email: 'O campo email é obrigatório.' } },
        });

        expect(alerts(wrapper, 'error')).toEqual(['O campo nome é obrigatório.', 'O campo email é obrigatório.']);
        expect(wrapper.find('[role=alert]').classes()).toContain('text-red-800');
    });

    it('funciona mesmo se o servidor não mandar a lista de erros', () => {
        const { wrapper } = mountWith(Authenticated, { slots, page: { errors: null } });

        expect(wrapper.findAll('[role=alert]')).toHaveLength(0);
    });
});
