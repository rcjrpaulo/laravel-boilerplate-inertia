import { describe, expect, it } from 'vitest';
import RoleCreate from '@/Pages/Role/Create.vue';
import RoleEdit from '@/Pages/Role/Edit.vue';
import RoleIndex from '@/Pages/Role/Index.vue';
import RoleShow from '@/Pages/Role/Show.vue';
import { mountWith } from './helpers';

const roles = {
    data: [
        { id: 1, name: 'admin', label: 'Administrador', created_at_label: '24/12/2026 18:05' },
        { id: 2, name: 'client', label: 'Cliente', created_at_label: '24/12/2026 18:05' },
    ],
    links: [{ url: '/roles?page=1', label: '1', active: true }],
};

const groupPermissions = {
    Usuários: [
        { id: 1, label: 'Criar Usuários' },
        { id: 2, label: 'Ver Usuários' },
    ],
    Grupos: [{ id: 5, label: 'Criar Grupos' }],
};

describe('Role list', () => {
    it('shows id, name, label and date of each role', () => {
        const { wrapper } = mountWith(RoleIndex, { props: { roles } });
        const rows = wrapper.findAll('tbody tr').map(tr =>
            tr
                .findAll('td')
                .slice(0, 4)
                .map(td => td.text())
        );

        expect(rows).toEqual([
            ['1', 'admin', 'Administrador', '24/12/2026 18:05'],
            ['2', 'client', 'Cliente', '24/12/2026 18:05'],
        ]);
    });

    it('has links to add, show and edit, and the pagination', () => {
        const { wrapper } = mountWith(RoleIndex, { props: { roles } });
        const hrefs = wrapper.findAll('a').map(a => a.attributes('href'));

        expect(hrefs).toEqual(
            expect.arrayContaining([
                '/roles.create',
                '/roles.show/1',
                '/roles.edit/1',
                '/roles.show/2',
                '/roles.edit/2',
                '/roles?page=1',
            ])
        );
    });

    it('deletes the role of the clicked row', async () => {
        const { wrapper, inertia } = mountWith(RoleIndex, { props: { roles } });

        await wrapper.findAll('tbody tr')[1].find('button[title=Deletar]').trigger('click');

        expect(inertia.delete).toHaveBeenCalledTimes(1);
        expect(inertia.delete).toHaveBeenCalledWith('/roles.destroy/2');
    });

    it('filters by the typed label', async () => {
        const { wrapper, inertia } = mountWith(RoleIndex, { props: { roles } });

        await wrapper.find('#filter_name').setValue('Clien');
        await wrapper
            .findAll('button')
            .find(button => button.text() === 'Filtrar')
            .element.closest('form')
            .dispatchEvent(new Event('submit'));

        expect(inertia.get).toHaveBeenCalledWith('/roles.index', { name: '', email: '', label: 'Clien' });
    });
});

describe('Create role', () => {
    it('sends name and label', async () => {
        const { wrapper, inertia } = mountWith(RoleCreate);

        await wrapper.find('#name').setValue('editor');
        await wrapper.find('#label').setValue('Editor');
        await wrapper.find('form[role=form]').trigger('submit');

        expect(inertia.post).toHaveBeenCalledWith('/roles.store', { name: 'editor', label: 'Editor' });
        expect(wrapper.findAll('a').map(a => a.attributes('href'))).toContain('/roles.index');
    });
});

describe('Edit role', () => {
    const role = { id: 2, name: 'client', label: 'Cliente', array_permissions: [2] };
    const forms = wrapper => wrapper.findAll('form[role=form]');

    it('starts with the current name, label and permissions of the role', async () => {
        const { wrapper } = mountWith(RoleEdit, { props: { role, groupPermissions } });
        await wrapper.vm.$nextTick();

        expect(wrapper.find('#name').element.value).toBe('client');
        expect(wrapper.find('#label').element.value).toBe('Cliente');
        expect(wrapper.findAll('input[type=checkbox]').map(box => [box.element.value, box.element.checked])).toEqual([
            ['1', false],
            ['2', true],
            ['5', false],
        ]);
    });

    it('shows the grouped permissions with their names', () => {
        const { wrapper } = mountWith(RoleEdit, { props: { role, groupPermissions } });

        expect(wrapper.findAll('fieldset legend').map(p => p.text())).toEqual(['Usuários', 'Grupos']);
        expect(wrapper.findAll('fieldset label').map(label => label.text())).toEqual([
            'Criar Usuários',
            'Ver Usuários',
            'Criar Grupos',
        ]);
    });

    it('updates name and label through PUT', async () => {
        const { wrapper, inertia } = mountWith(RoleEdit, { props: { role, groupPermissions } });

        await wrapper.find('#name').setValue('customer');
        await wrapper.find('#label').setValue('Freguês');
        await forms(wrapper)[0].trigger('submit');

        expect(inertia.post).toHaveBeenCalledTimes(1);
        expect(inertia.post).toHaveBeenCalledWith('/roles.update/2', {
            name: 'customer',
            label: 'Freguês',
            password: '',
            _method: 'PUT',
        });
    });

    it('sends the checked permissions to the permissions route', async () => {
        const { wrapper, inertia } = mountWith(RoleEdit, {
            props: { role: { ...role, array_permissions: [2] }, groupPermissions },
        });
        const boxes = wrapper.findAll('input[type=checkbox]');

        await boxes[2].setValue(true);
        await boxes[1].setValue(false);
        await forms(wrapper)[1].trigger('submit');

        expect(inertia.post).toHaveBeenCalledTimes(1);
        expect(inertia.post).toHaveBeenCalledWith('/roles.update.permissions/2', { permissions: [5] });
    });
});

describe('Show role', () => {
    it('shows name and label in disabled fields', () => {
        const { wrapper } = mountWith(RoleShow, { props: { role: { id: 2, name: 'client', label: 'Cliente' } } });
        const inputs = wrapper.findAll('form[role=form] input');

        expect(inputs.map(input => input.element.value)).toEqual(['client', 'Cliente']);
        expect(inputs.every(input => input.element.disabled)).toBe(true);
        expect(wrapper.findAll('a').map(a => a.attributes('href'))).toContain('/roles.index');
        expect(wrapper.vm.form).toEqual({ name: '', role_id: '', email: '', password: '' });
    });
});
