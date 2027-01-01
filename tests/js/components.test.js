import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Button from '@/Components/Button.vue';
import Checkbox from '@/Components/Checkbox.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import Input from '@/Components/Input.vue';
import InputError from '@/Components/InputError.vue';
import Label from '@/Components/Label.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import ValidationErrors from '@/Components/ValidationErrors.vue';
import Pagination from '@/Shared/Pagination.vue';
import Alert from '@/Components/Alert.vue';
import Card from '@/Components/Card.vue';
import { mountWith } from './helpers';

describe('ApplicationLogo', () => {
    it('draws the logo as svg', () => {
        const wrapper = mount(ApplicationLogo);

        expect(wrapper.element.tagName).toBe('svg');
        expect(wrapper.find('path').exists()).toBe(true);
    });
});

describe('Button', () => {
    it('is a submit button by default and shows the content', () => {
        const wrapper = mount(Button, { slots: { default: 'Salvar' } });

        expect(wrapper.attributes('type')).toBe('submit');
        expect(wrapper.text()).toBe('Salvar');
    });

    it('accepts another type', () => {
        expect(mount(Button, { props: { type: 'button' } }).attributes('type')).toBe('button');
    });
});

describe('Checkbox', () => {
    it('starts unchecked and notifies when it is checked', async () => {
        const wrapper = mount(Checkbox);

        expect(wrapper.element.checked).toBe(false);

        await wrapper.find('input').setValue(true);

        expect(wrapper.emitted('update:checked')).toEqual([[true]]);
    });

    it('shows as checked when it receives checked', () => {
        expect(mount(Checkbox, { props: { checked: true } }).element.checked).toBe(true);
    });

    it('with a list, checks according to the value and returns the updated list', async () => {
        const wrapper = mount(Checkbox, { props: { checked: ['a'], value: 'b' } });

        expect(wrapper.element.checked).toBe(false);

        await wrapper.find('input').setValue(true);

        expect(wrapper.emitted('update:checked')).toEqual([[['a', 'b']]]);
    });
});

describe('Dropdown', () => {
    const slots = { trigger: '<button id="open">Abrir</button>', content: '<span id="item">Item</span>' };
    const panel = wrapper => wrapper.find('.absolute.z-50');
    const overlay = wrapper => wrapper.find('.fixed.inset-0');
    const esc = keyCode => document.dispatchEvent(new KeyboardEvent('keydown', { keyCode }));

    it('starts closed and opens/closes when the trigger is clicked', async () => {
        const wrapper = mount(Dropdown, { slots });

        expect(panel(wrapper).element.style.display).toBe('none');
        expect(overlay(wrapper).element.style.display).toBe('none');
        expect(wrapper.find('#item').exists()).toBe(true);

        await wrapper.find('#open').trigger('click');
        expect(wrapper.vm.open).toBe(true);
        expect(panel(wrapper).element.style.display).toBe('');
        expect(overlay(wrapper).element.style.display).toBe('');

        await wrapper.find('#open').trigger('click');
        expect(wrapper.vm.open).toBe(false);
    });

    it('closes when clicking outside (on the overlay) or on an item', async () => {
        const wrapper = mount(Dropdown, { slots });

        await wrapper.find('#open').trigger('click');
        await overlay(wrapper).trigger('click');
        expect(wrapper.vm.open).toBe(false);

        await wrapper.find('#open').trigger('click');
        await wrapper.find('#item').trigger('click');
        expect(wrapper.vm.open).toBe(false);
    });

    it('closes with the Esc key, and only with it', async () => {
        const wrapper = mount(Dropdown, { slots });

        esc(27);
        expect(wrapper.vm.open).toBe(false);

        await wrapper.find('#open').trigger('click');
        esc(13);
        expect(wrapper.vm.open).toBe(true);

        esc(27);
        await nextTick();
        expect(wrapper.vm.open).toBe(false);
    });

    it('stops listening to the keyboard when it leaves the screen', () => {
        const remove = vi.spyOn(document, 'removeEventListener');
        const wrapper = mount(Dropdown, { slots });

        wrapper.unmount();

        expect(remove).toHaveBeenCalledWith('keydown', expect.any(Function));
    });

    it('aligns to the right by default, with width 48 and a white background', () => {
        const wrapper = mount(Dropdown, { slots });

        expect(panel(wrapper).classes()).toEqual(expect.arrayContaining(['w-48', 'origin-top-right', 'right-0']));
        expect(wrapper.find('.ring-1').classes()).toEqual(expect.arrayContaining(['py-1', 'bg-white']));
    });

    it('accepts left alignment, another alignment and other classes', () => {
        const left = mount(Dropdown, { slots, props: { align: 'left', contentClasses: ['bg-black'] } });
        expect(panel(left).classes()).toEqual(expect.arrayContaining(['origin-top-left', 'left-0']));
        expect(left.find('.ring-1').classes()).toContain('bg-black');

        const top = mount(Dropdown, { slots, props: { align: 'top', width: 60 } });
        expect(panel(top).classes()).toContain('origin-top');
        expect(panel(top).classes()).not.toContain('w-48');
    });
});

describe('DropdownLink', () => {
    it('is an Inertia link that passes on destination, method and content', () => {
        const { wrapper } = mountWith(DropdownLink, {
            slots: { default: 'Sair' },
            props: { href: '/logout', method: 'post' },
        });

        expect(wrapper.element.tagName).toBe('A');
        expect(wrapper.text()).toBe('Sair');
        expect(wrapper.attributes('href')).toBe('/logout');
        expect(wrapper.attributes('data-method')).toBe('post');
        expect(wrapper.classes()).toContain('block');
    });
});

describe('Input', () => {
    it('shows the value and notifies each change', async () => {
        const wrapper = mount(Input, { props: { modelValue: 'abc' } });

        expect(wrapper.element.value).toBe('abc');

        await wrapper.find('input').setValue('abcd');

        expect(wrapper.emitted('update:modelValue')).toEqual([['abcd']]);
    });

    it('focus() puts the cursor in the field', () => {
        const wrapper = mount(Input, { attachTo: document.body });

        wrapper.vm.focus();

        expect(document.activeElement).toBe(wrapper.element);
        wrapper.unmount();
    });
});

describe('InputError', () => {
    it('shows the message when there is one and hides when there is none', async () => {
        const wrapper = mount(InputError, { props: { message: 'Campo obrigatório' } });

        expect(wrapper.text()).toBe('Campo obrigatório');
        expect(wrapper.isVisible()).toBe(true);

        await wrapper.setProps({ message: '' });

        expect(wrapper.element.style.display).toBe('none');
    });
});

describe('Label', () => {
    it('uses the value text when given', () => {
        expect(mount(Label, { props: { value: 'Email' }, slots: { default: 'Outro' } }).text()).toBe('Email');
    });

    it('shows the content without a value', () => {
        expect(mount(Label, { slots: { default: 'Senha' } }).text()).toBe('Senha');
    });
});

describe('NavLink and ResponsiveNavLink', () => {
    it('NavLink highlights the link of the current screen', () => {
        const active = mountWith(NavLink, {
            props: { href: '/dashboard', active: true },
            slots: { default: 'Dashboard' },
        }).wrapper;
        const inactive = mountWith(NavLink, { props: { href: '/users', active: false } }).wrapper;

        expect(active.attributes('href')).toBe('/dashboard');
        expect(active.text()).toBe('Dashboard');
        expect(active.classes()).toContain('border-indigo-400');
        expect(inactive.classes()).toContain('border-transparent');
        expect(inactive.classes()).not.toContain('border-indigo-400');
    });

    it('ResponsiveNavLink highlights the link of the current screen', () => {
        const active = mountWith(ResponsiveNavLink, {
            props: { active: true },
            slots: { default: 'Usuários' },
        }).wrapper;
        const inactive = mountWith(ResponsiveNavLink, { props: { active: false } }).wrapper;

        expect(active.text()).toBe('Usuários');
        expect(active.classes()).toContain('bg-indigo-50');
        expect(inactive.classes()).toContain('border-transparent');
        expect(inactive.classes()).not.toContain('bg-indigo-50');
    });
});

describe('ValidationErrors', () => {
    it('shows nothing without errors', () => {
        const { wrapper } = mountWith(ValidationErrors);

        expect(wrapper.find('ul').exists()).toBe(false);
        expect(wrapper.text()).toBe('');
    });

    it('lists each validation error coming from the server', () => {
        const { wrapper } = mountWith(ValidationErrors, {
            page: { errors: { email: 'O campo email é obrigatório.', password: 'O campo senha é obrigatório.' } },
        });

        expect(wrapper.text()).toContain('Whoops! Something went wrong.');
        expect(wrapper.findAll('li').map(li => li.text())).toEqual([
            'O campo email é obrigatório.',
            'O campo senha é obrigatório.',
        ]);
    });
});

describe('Pagination', () => {
    const links = [
        { url: null, label: '&laquo; Anterior', active: false },
        { url: '/users?page=1', label: '1', active: true },
        { url: '/users?page=2', label: '2', active: false },
        { url: '/users?page=2', label: 'Next', active: false },
    ];

    it('shows clickable links for the pages and plain text for what has no destination', () => {
        const { wrapper } = mountWith(Pagination, { props: { links } });

        const anchors = wrapper.findAll('a');
        expect(anchors.map(a => a.attributes('href'))).toEqual(['/users?page=1', '/users?page=2', '/users?page=2']);
        expect(anchors.map(a => a.text())).toEqual(['1', '2', 'Next']);

        const disabled = wrapper.find('span.text-gray-400');
        expect(disabled.text()).toBe('« Anterior');
    });

    it('highlights only the current page', () => {
        const { wrapper } = mountWith(Pagination, { props: { links } });
        const [first, second] = wrapper.findAll('a');

        expect(first.classes()).toContain('bg-indigo-600');
        expect(first.attributes('aria-current')).toBe('page');
        expect(second.classes()).not.toContain('bg-indigo-600');
        expect(second.attributes()).not.toHaveProperty('aria-current');
    });

    it('decodes the arrows that Laravel sends as HTML in the links too', () => {
        const { wrapper } = mountWith(Pagination, {
            props: {
                links: [
                    { url: '/users?page=2', label: 'Próximo &raquo;', active: false },
                    { url: null, label: 'Next', active: false },
                ],
            },
        });

        expect(wrapper.find('a').text()).toBe('Próximo »');
        expect(wrapper.find('span.text-gray-400').text()).toBe('Next');
    });
});

describe('Alert', () => {
    it('uses one color and one icon for each type of message', () => {
        for (const [type, color] of [
            ['success', 'text-green-800'],
            ['warning', 'text-amber-800'],
            ['error', 'text-red-800'],
        ]) {
            const { wrapper } = mountWith(Alert, { props: { type }, slots: { default: 'Mensagem' } });

            expect(wrapper.attributes('role')).toBe('alert');
            expect(wrapper.classes()).toContain(color);
            expect(wrapper.find('svg').exists()).toBe(true);
            expect(wrapper.text()).toBe('Mensagem');
        }
    });

    it('only accepts the known types', () => {
        const { validator } = Alert.props.type;

        expect(validator('success')).toBe(true);
        expect(validator('info')).toBe(false);
    });
});

describe('Card', () => {
    it('shows the title, the actions and the content', () => {
        const { wrapper } = mountWith(Card, {
            props: { title: 'Usuários' },
            slots: { actions: '<b>Adicionar</b>', default: '<p>Lista</p>' },
        });

        expect(wrapper.find('header h2').text()).toBe('Usuários');
        expect(wrapper.find('header b').text()).toBe('Adicionar');
        expect(wrapper.find('p').text()).toBe('Lista');
    });
});
