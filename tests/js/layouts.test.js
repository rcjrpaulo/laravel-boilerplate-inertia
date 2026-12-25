import { describe, expect, it } from 'vitest';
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

    it('mostra o menu, o nome do usuário e o conteúdo da tela', () => {
        const { wrapper } = mountWith(Authenticated, { slots });

        expect(wrapper.find('.user-panel .info').text()).toBe('Usuário Administrador');
        expect(wrapper.find('#conteudo').text()).toBe('Conteúdo');

        const menu = wrapper.findAll('.nav-sidebar a, nav.mt-2 a').map((a) => a.attributes('href'));
        expect(menu).toEqual(expect.arrayContaining(['/dashboard', '/users.index', '/roles.index']));
    });

    it('o botão Sair faz logout por POST', () => {
        const { wrapper } = mountWith(Authenticated, { slots });
        const logout = wrapper.findAll('a').find((a) => a.text() === 'Sair');

        expect(logout.attributes('href')).toBe('/logout');
        expect(logout.attributes('data-method')).toBe('post');
        expect(logout.attributes('data-as')).toBe('button');
    });

    it('usa a imagem padrão quando o usuário não tem foto', () => {
        const { wrapper } = mountWith(Authenticated, { slots });

        expect(wrapper.find('.user-panel img').attributes('src')).toBe('/images/profile.png');
        expect(wrapper.find('#userPhotoModal img').attributes('src')).toBe('/images/profile.png');
    });

    it('usa a foto do usuário (endereço público) quando ela existe', () => {
        const user = { ...adminUser, photo: 'files/user/1/foto.png', photo_url: '/storage/files/user/1/foto.png' };
        const { wrapper } = mountWith(Authenticated, { slots, page: { auth: { user } } });

        expect(wrapper.find('.user-panel img').attributes('src')).toBe('/storage/files/user/1/foto.png');
        expect(wrapper.find('#userPhotoModal img').attributes('src')).toBe('/storage/files/user/1/foto.png');
    });

    it('o nome do usuário abre o modal de foto, que envia o arquivo por PUT para o próprio usuário', () => {
        const { wrapper } = mountWith(Authenticated, { slots });
        const opener = wrapper.find('.user-panel .info a');
        const form = wrapper.find('#userPhotoModal form');

        expect(opener.attributes('data-toggle')).toBe('modal');
        expect(opener.attributes('data-target')).toBe('#userPhotoModal');
        expect(form.attributes('action')).toBe('/users.update/1');
        expect(form.attributes('method')).toBe('POST');
        expect(form.attributes('enctype')).toBe('multipart/form-data');
        expect(form.find('input[name=_token]').element.value).toBe('token-csrf');
        expect(form.find('input[name=_method]').element.value).toBe('PUT');
        expect(form.find('input[name=photo]').attributes('type')).toBe('file');
        expect(form.find('input[name=photo]').attributes()).toHaveProperty('required');
    });

    it('só mostra o cabeçalho quando a tela define um', () => {
        const without = mountWith(Authenticated, { slots }).wrapper;
        const withHeader = mountWith(Authenticated, { slots: { ...slots, header: '<h1 id="titulo">Usuários</h1>' } }).wrapper;

        expect(without.find('.content-header').exists()).toBe(false);
        expect(withHeader.find('.content-header #titulo').text()).toBe('Usuários');
    });

    it('não mostra alertas quando não há mensagens', () => {
        const { wrapper } = mountWith(Authenticated, { slots });

        expect(wrapper.findAll('.alert')).toHaveLength(0);
    });

    it('mostra as mensagens de sucesso, aviso e erro vindas do servidor', () => {
        const { wrapper } = mountWith(Authenticated, {
            slots,
            page: { flash: { success: 'Usuário criado com sucesso !', warning: 'Atenção', error: 'Houve um erro inesperado' } },
        });

        expect(wrapper.find('.alert-success').text()).toBe('Usuário criado com sucesso !');
        expect(wrapper.find('.alert-warning').text()).toBe('Atenção');
        expect(wrapper.find('.alert-danger').text()).toBe('Houve um erro inesperado');
    });

    it('mostra cada erro de validação em um alerta vermelho', () => {
        const { wrapper } = mountWith(Authenticated, {
            slots,
            page: { errors: { name: 'O campo nome é obrigatório.', email: 'O campo email é obrigatório.' } },
        });

        expect(wrapper.findAll('.alert-danger').map((alert) => alert.text())).toEqual([
            'O campo nome é obrigatório.',
            'O campo email é obrigatório.',
        ]);
    });

    it('funciona mesmo se o servidor não mandar a lista de erros', () => {
        const { wrapper } = mountWith(Authenticated, { slots, page: { errors: null } });

        expect(wrapper.findAll('.alert')).toHaveLength(0);
        expect(wrapper.vm.showingNavigationDropdown).toBe(false);
    });
});
