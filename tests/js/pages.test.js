import { describe, expect, it } from 'vitest';
import Dashboard from '@/Pages/Dashboard.vue';
import Welcome from '@/Pages/Welcome.vue';
import { mountWith } from './helpers';

describe('Dashboard', () => {
    it('mostra o painel dentro do layout logado, com o link do dashboard destacado', () => {
        const { wrapper } = mountWith(Dashboard, { current: 'dashboard' });
        const link = wrapper.find('.breadcrumb a');

        expect(wrapper.find('.card-title').text()).toBe('Dashboard');
        expect(wrapper.find('.user-panel .info').text()).toBe('Usuário Administrador');
        expect(link.attributes('href')).toBe('/dashboard');
        expect(link.classes()).toContain('border-indigo-400');
    });

    it('não destaca o link quando a rota atual é outra', () => {
        const { wrapper } = mountWith(Dashboard, { current: 'users.index' });

        expect(wrapper.find('.breadcrumb a').classes()).not.toContain('border-indigo-400');
    });
});

describe('Página inicial', () => {
    const props = { canLogin: true, canRegister: true, laravelVersion: '13.49.0', phpVersion: '8.6.1' };
    const topLinks = (wrapper) => wrapper.findAll('.fixed a').map((a) => [a.text(), a.attributes('href')]);

    it('visitante vê os links de entrar e cadastrar', () => {
        const { wrapper } = mountWith(Welcome, { props, page: { auth: { user: null } } });

        expect(topLinks(wrapper)).toEqual([
            ['Log in', '/login'],
            ['Register', '/register'],
        ]);
    });

    it('esconde o cadastro quando ele não está disponível', () => {
        const { wrapper } = mountWith(Welcome, { props: { ...props, canRegister: false }, page: { auth: { user: null } } });

        expect(topLinks(wrapper)).toEqual([['Log in', '/login']]);
    });

    it('usuário logado vê o link para o dashboard', () => {
        const { wrapper } = mountWith(Welcome, { props });

        expect(topLinks(wrapper)).toEqual([['Dashboard', '/dashboard']]);
    });

    it('sem login disponível não mostra a barra de links', () => {
        const { wrapper } = mountWith(Welcome, { props: { ...props, canLogin: false } });

        expect(wrapper.find('.fixed').exists()).toBe(false);
    });

    it('mostra as versões do Laravel e do PHP', () => {
        const { wrapper } = mountWith(Welcome, { props });

        expect(wrapper.text()).toContain('Laravel v13.49.0 (PHP v8.6.1)');
    });
});
