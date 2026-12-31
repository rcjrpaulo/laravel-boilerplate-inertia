import { describe, expect, it } from 'vitest';
import Dashboard from '@/Pages/Dashboard.vue';
import Welcome from '@/Pages/Welcome.vue';
import { mountWith } from './helpers';

describe('Dashboard', () => {
    it('mostra o painel dentro do layout logado, com o caminho da página', () => {
        const { wrapper } = mountWith(Dashboard, { current: 'dashboard' });

        expect(wrapper.find('h1').text()).toBe('Dashboard');
        expect(wrapper.find('section h2').text()).toBe('Dashboard');
        expect(wrapper.find('#open-photo-modal').text()).toBe('Usuário Administrador');
        expect(wrapper.find('nav ol a').attributes('href')).toBe('/dashboard');
        expect(wrapper.find('nav ol [aria-current=page]').text()).toBe('Dashboard');
    });
});

describe('Página inicial', () => {
    const props = { canLogin: true, canRegister: true, laravelVersion: '13.49.0', phpVersion: '8.6.1' };
    const topLinks = wrapper => wrapper.findAll('.fixed a').map(a => [a.text(), a.attributes('href')]);

    it('visitante vê os links de entrar e cadastrar', () => {
        const { wrapper } = mountWith(Welcome, { props, page: { auth: { user: null } } });

        expect(topLinks(wrapper)).toEqual([
            ['Log in', '/login'],
            ['Register', '/register'],
        ]);
    });

    it('esconde o cadastro quando ele não está disponível', () => {
        const { wrapper } = mountWith(Welcome, {
            props: { ...props, canRegister: false },
            page: { auth: { user: null } },
        });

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
