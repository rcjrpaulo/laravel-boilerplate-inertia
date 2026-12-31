import { beforeEach, describe, expect, it, vi } from 'vitest';
import UserCreate from '@/Pages/User/Create.vue';
import UserEdit from '@/Pages/User/Edit.vue';
import UserIndex from '@/Pages/User/Index.vue';
import UserShow from '@/Pages/User/Show.vue';
import { chooseFile, fakeFile, mountWith } from './helpers';

const roles = [
    { id: 1, label: 'Administrador' },
    { id: 2, label: 'Cliente' },
];

const users = {
    data: [
        {
            id: 1,
            name: 'Usuário Administrador',
            email: 'admin@admin.com',
            role: { label: 'Administrador' },
            created_at_label: '24/12/2026 18:05',
        },
        {
            id: 2,
            name: 'Usuário Cliente',
            email: 'client@client.com',
            role: { label: 'Cliente' },
            created_at_label: '25/12/2026 09:00',
        },
        { id: 3, name: 'Sem Papel', email: 'sem@papel.com', role: null, created_at_label: '25/12/2026 10:00' },
    ],
    links: [
        { url: null, label: '&laquo; Anterior', active: false },
        { url: '/users?page=1', label: '1', active: true },
    ],
};

beforeEach(() => {
    vi.stubGlobal('URL', { createObjectURL: vi.fn(() => 'blob:previa-da-foto') });
});

describe('Lista de usuários', () => {
    const rows = wrapper => wrapper.findAll('tbody tr').map(tr => tr.findAll('td').map(td => td.text()));

    it('mostra id, nome, email, papel e data de cada usuário', () => {
        const { wrapper } = mountWith(UserIndex, { props: { users } });

        expect(rows(wrapper).map(cells => cells.slice(0, 5))).toEqual([
            ['1', 'Usuário Administrador', 'admin@admin.com', 'Administrador', '24/12/2026 18:05'],
            ['2', 'Usuário Cliente', 'client@client.com', 'Cliente', '25/12/2026 09:00'],
            ['3', 'Sem Papel', 'sem@papel.com', '', '25/12/2026 10:00'],
        ]);
    });

    it('tem links para adicionar, ver e editar', () => {
        const { wrapper } = mountWith(UserIndex, { props: { users } });
        const hrefs = wrapper.findAll('a').map(a => a.attributes('href'));

        expect(hrefs).toEqual(
            expect.arrayContaining([
                '/users.create',
                '/users.show/2',
                '/users.edit/2',
                '/users.show/3',
                '/users.edit/3',
            ])
        );
    });

    it('não deixa o usuário logado deletar a si mesmo', () => {
        const { wrapper } = mountWith(UserIndex, { props: { users } });
        const [own, other] = wrapper.findAll('tbody tr');

        expect(own.find('button[title=Deletar]').exists()).toBe(false);
        expect(other.find('button[title=Deletar]').exists()).toBe(true);
    });

    it('deleta o usuário da linha clicada', async () => {
        const { wrapper, inertia } = mountWith(UserIndex, { props: { users } });

        await wrapper.findAll('tbody tr')[1].find('button[title=Deletar]').trigger('click');

        expect(inertia.delete).toHaveBeenCalledTimes(1);
        expect(inertia.delete).toHaveBeenCalledWith('/users.destroy/2');
    });

    it('filtra pelo nome digitado', async () => {
        const { wrapper, inertia } = mountWith(UserIndex, { props: { users } });

        await wrapper.find('#filter_name').setValue('Cliente');
        await wrapper
            .findAll('button')
            .find(button => button.text() === 'Filtrar')
            .element.closest('form')
            .dispatchEvent(new Event('submit'));

        expect(inertia.get).toHaveBeenCalledWith('/users.index', { name: 'Cliente', email: '' });
    });

    it('mostra a paginação com os links recebidos', () => {
        const { wrapper } = mountWith(UserIndex, { props: { users } });

        expect(wrapper.find('a[href="/users?page=1"]').text()).toBe('1');
        expect(wrapper.find('span.text-gray-400').text()).toBe('« Anterior');
    });
});

describe('Criar usuário', () => {
    async function fill(wrapper) {
        await wrapper.find('#name').setValue('Maria');
        await wrapper.find('#email').setValue('maria@teste.com');
        await wrapper.find('#password').setValue('segredo');
        await wrapper.find('#role_id').setValue(2);
    }

    it('lista os papéis para escolha', () => {
        const { wrapper } = mountWith(UserCreate, { props: { roles } });

        expect(wrapper.findAll('#role_id option').map(option => [option.element.value, option.text()])).toEqual([
            ['1', 'Administrador'],
            ['2', 'Cliente'],
        ]);
        expect(wrapper.findAll('a').map(a => a.attributes('href'))).toContain('/users.index');
    });

    it('sem foto, envia os dados do formulário', async () => {
        const { wrapper, inertia } = mountWith(UserCreate, { props: { roles } });

        await fill(wrapper);
        await wrapper.find('form[role=form]').trigger('submit');

        expect(inertia.post).toHaveBeenCalledTimes(1);
        expect(inertia.post).toHaveBeenCalledWith('/users.store', {
            name: 'Maria',
            email: 'maria@teste.com',
            password: 'segredo',
            role_id: 2,
            url: '',
        });
    });

    it('ao escolher uma foto mostra a prévia', async () => {
        const { wrapper } = mountWith(UserCreate, { props: { roles } });

        expect(wrapper.find('img.w-20').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('Foto selecionada');

        await chooseFile(wrapper.find('#photo'), fakeFile());

        expect(wrapper.find('img.w-20').attributes('src')).toBe('blob:previa-da-foto');
        expect(wrapper.text()).toContain('Foto selecionada');
    });

    it('com foto, envia o arquivo junto com os dados', async () => {
        const { wrapper, inertia } = mountWith(UserCreate, { props: { roles } });
        const file = fakeFile();

        await fill(wrapper);
        await chooseFile(wrapper.find('#photo'), file);
        await wrapper.find('form[role=form]').trigger('submit');

        const [url, data] = inertia.post.mock.calls[0];

        expect(inertia.post).toHaveBeenCalledTimes(1);
        expect(url).toBe('/users.store');
        expect(data).toBeInstanceOf(FormData);
        expect(data.get('photo')).toBeInstanceOf(File);
        expect(data.get('photo').name).toBe('foto.png');
        expect(Object.fromEntries([...data.entries()].filter(([key]) => key !== 'photo'))).toEqual({
            name: 'Maria',
            email: 'maria@teste.com',
            role_id: '2',
            password: 'segredo',
        });
    });
});

describe('Editar usuário', () => {
    const user = { id: 2, name: 'Usuário Cliente', email: 'client@client.com', role_id: 2, photo_url: null };

    it('começa com os dados atuais do usuário e a senha em branco', async () => {
        const { wrapper } = mountWith(UserEdit, { props: { user, roles } });
        await wrapper.vm.$nextTick();

        expect(wrapper.find('#name').element.value).toBe('Usuário Cliente');
        expect(wrapper.find('#email').element.value).toBe('client@client.com');
        expect(wrapper.find('#role_id').element.value).toBe('2');
        expect(wrapper.find('#password').element.value).toBe('');
        expect(wrapper.findAll('a').map(a => a.attributes('href'))).toContain('/users.index');
    });

    it('mostra a foto atual, ou a imagem padrão quando não há foto', () => {
        const withoutPhoto = mountWith(UserEdit, { props: { user, roles } }).wrapper;
        const withPhoto = mountWith(UserEdit, {
            props: { user: { ...user, photo_url: '/storage/files/user/2/foto.png' }, roles },
        }).wrapper;

        expect(withoutPhoto.find('form[role=form] img').attributes('src')).toBe('/images/profile.png');
        expect(withPhoto.find('form[role=form] img').attributes('src')).toBe('/storage/files/user/2/foto.png');
    });

    it('envia as alterações por PUT, sem foto nova', async () => {
        const { wrapper, inertia } = mountWith(UserEdit, { props: { user, roles } });

        await wrapper.find('#name').setValue('Cliente Novo');
        await wrapper.find('#email').setValue('novo@client.com');
        await wrapper.find('#role_id').setValue(1);
        await wrapper.find('form[role=form]').trigger('submit');

        const [url, data] = inertia.post.mock.calls[0];

        expect(url).toBe('/users.update/2');
        expect(Object.fromEntries(data.entries())).toEqual({
            photo: '',
            name: 'Cliente Novo',
            email: 'novo@client.com',
            role_id: '1',
            password: '',
            _method: 'PUT',
        });
    });

    it('ao escolher uma foto troca a imagem pela prévia e envia o arquivo', async () => {
        const { wrapper, inertia } = mountWith(UserEdit, { props: { user, roles } });

        await chooseFile(wrapper.find('#photo'), fakeFile('nova.png'));

        const images = wrapper.findAll('form[role=form] img');
        expect(images).toHaveLength(1);
        expect(images[0].attributes('src')).toBe('blob:previa-da-foto');

        await wrapper.find('#password').setValue('nova-senha');
        await wrapper.find('form[role=form]').trigger('submit');

        const data = inertia.post.mock.calls[0][1];
        expect(data.get('photo').name).toBe('nova.png');
        expect(data.get('password')).toBe('nova-senha');
    });

    it('selectNewPhoto abre a escolha de arquivo', () => {
        const { wrapper } = mountWith(UserEdit, { props: { user, roles } });
        const click = vi.spyOn(wrapper.find('#photo').element, 'click');

        wrapper.vm.selectNewPhoto();

        expect(click).toHaveBeenCalledTimes(1);
    });
});

describe('Ver usuário', () => {
    const user = {
        id: 2,
        name: 'Usuário Cliente',
        email: 'client@client.com',
        role: { label: 'Cliente' },
        photo_url: '/storage/files/user/2/foto.png',
    };

    it('mostra os dados do usuário em campos bloqueados', () => {
        const { wrapper } = mountWith(UserShow, { props: { user } });

        for (const [id, value] of [
            ['#name', 'Usuário Cliente'],
            ['#email', 'client@client.com'],
            ['#role_id', 'Cliente'],
        ]) {
            expect(wrapper.find(id).element.value).toBe(value);
            expect(wrapper.find(id).element.disabled).toBe(true);
        }

        expect(wrapper.find('form[role=form] img').attributes('src')).toBe('/storage/files/user/2/foto.png');
        expect(wrapper.findAll('a').map(a => a.attributes('href'))).toContain('/users.index');
        expect(wrapper.vm.form).toEqual({ name: '', role_id: '', email: '', password: '' });
    });

    it('usa a imagem padrão sem foto e deixa o papel vazio quando o papel foi deletado', () => {
        const { wrapper } = mountWith(UserShow, { props: { user: { ...user, role: null, photo_url: null } } });

        expect(wrapper.find('form[role=form] img').attributes('src')).toBe('/images/profile.png');
        expect(wrapper.find('#role_id').element.value).toBe('');
    });
});
