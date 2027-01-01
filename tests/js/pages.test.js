import { describe, expect, it } from 'vitest';
import Dashboard from '@/Pages/Dashboard.vue';
import Welcome from '@/Pages/Welcome.vue';
import { mountWith } from './helpers';

describe('Dashboard', () => {
    it('shows the panel inside the logged-in layout, with the page path', () => {
        const { wrapper } = mountWith(Dashboard, { current: 'dashboard' });

        expect(wrapper.find('h1').text()).toBe('Dashboard');
        expect(wrapper.find('section h2').text()).toBe('Dashboard');
        expect(wrapper.find('#open-photo-modal').text()).toBe('Usuário Administrador');
        expect(wrapper.find('nav ol a').attributes('href')).toBe('/dashboard');
        expect(wrapper.find('nav ol [aria-current=page]').text()).toBe('Dashboard');
    });
});

describe('Home page', () => {
    const props = { canLogin: true, canRegister: true, laravelVersion: '13.49.0', phpVersion: '8.6.1' };
    const topLinks = wrapper => wrapper.findAll('.fixed a').map(a => [a.text(), a.attributes('href')]);

    it('a guest sees the log in and register links', () => {
        const { wrapper } = mountWith(Welcome, { props, page: { auth: { user: null } } });

        expect(topLinks(wrapper)).toEqual([
            ['Log in', '/login'],
            ['Register', '/register'],
        ]);
    });

    it('hides registration when it is not available', () => {
        const { wrapper } = mountWith(Welcome, {
            props: { ...props, canRegister: false },
            page: { auth: { user: null } },
        });

        expect(topLinks(wrapper)).toEqual([['Log in', '/login']]);
    });

    it('a logged-in user sees the link to the dashboard', () => {
        const { wrapper } = mountWith(Welcome, { props });

        expect(topLinks(wrapper)).toEqual([['Dashboard', '/dashboard']]);
    });

    it('does not show the link bar when login is not available', () => {
        const { wrapper } = mountWith(Welcome, { props: { ...props, canLogin: false } });

        expect(wrapper.find('.fixed').exists()).toBe(false);
    });

    it('shows the Laravel and PHP versions', () => {
        const { wrapper } = mountWith(Welcome, { props });

        expect(wrapper.text()).toContain('Laravel v13.49.0 (PHP v8.6.1)');
    });
});
