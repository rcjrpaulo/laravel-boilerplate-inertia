import { describe, expect, it } from 'vitest';
import GuestLayout from '@/Layouts/Guest.vue';
import ConfirmPassword from '@/Pages/Auth/ConfirmPassword.vue';
import ForgotPassword from '@/Pages/Auth/ForgotPassword.vue';
import Login from '@/Pages/Auth/Login.vue';
import Register from '@/Pages/Auth/Register.vue';
import ResetPassword from '@/Pages/Auth/ResetPassword.vue';
import VerifyEmail from '@/Pages/Auth/VerifyEmail.vue';
import { mountWith } from './helpers';

const submit = wrapper => wrapper.find('form').trigger('submit');
const button = wrapper => wrapper.find('button[type=submit]');

/**
 * Enquanto o envio está em andamento o botão fica apagado e desabilitado.
 */
async function expectButtonFollowsProcessing(wrapper, form) {
    expect(button(wrapper).attributes('disabled')).toBeUndefined();
    expect(button(wrapper).classes()).not.toContain('opacity-25');

    form.processing = true;
    await wrapper.vm.$nextTick();

    expect(button(wrapper).attributes('disabled')).toBeDefined();
    expect(button(wrapper).classes()).toContain('opacity-25');
}

describe('Tela de login', () => {
    it('usa o layout de visitante', () => {
        for (const page of [Login, Register, ForgotPassword, ResetPassword, ConfirmPassword, VerifyEmail]) {
            expect(page.layout).toBe(GuestLayout);
        }
    });

    it('envia email, senha e "lembrar de mim" para a rota de login', async () => {
        const { wrapper, inertia } = mountWith(Login, { props: { canResetPassword: true } });
        const form = inertia.forms[0];

        expect(inertia.form).toHaveBeenCalledWith({ email: '', password: '', remember: false });

        await wrapper.find('#email').setValue('admin@admin.com');
        await wrapper.find('#password').setValue('admin');
        await wrapper.find('input[type=checkbox]').setValue(true);
        await submit(wrapper);

        expect(form.email).toBe('admin@admin.com');
        expect(form.password).toBe('admin');
        expect(form.remember).toBe(true);
        expect(form.post).toHaveBeenCalledTimes(1);
        expect(form.post.mock.calls[0][0]).toBe('/login');
    });

    it('limpa só a senha quando o envio termina', async () => {
        const { wrapper, inertia } = mountWith(Login);

        await submit(wrapper);
        inertia.forms[0].post.mock.calls[0][1].onFinish();

        expect(inertia.forms[0].reset).toHaveBeenCalledWith('password');
    });

    it('mostra o link de "esqueci a senha" só quando a recuperação está disponível', () => {
        const withLink = mountWith(Login, { props: { canResetPassword: true } }).wrapper;
        const withoutLink = mountWith(Login, { props: { canResetPassword: false } }).wrapper;

        expect(withLink.find('a').attributes('href')).toBe('/password.request');
        expect(withLink.find('a').text()).toBe('Forgot your password?');
        expect(withoutLink.find('a').exists()).toBe(false);
    });

    it('mostra a mensagem de status (ex.: senha redefinida) e os erros de validação', () => {
        const { wrapper } = mountWith(Login, {
            props: { status: 'Sua senha foi redefinida!' },
            page: { errors: { email: 'Essas credenciais não foram encontradas em nossos registros.' } },
        });

        expect(wrapper.find('.text-green-600').text()).toBe('Sua senha foi redefinida!');
        expect(wrapper.find('li').text()).toBe('Essas credenciais não foram encontradas em nossos registros.');
        expect(mountWith(Login).wrapper.find('.text-green-600').exists()).toBe(false);
    });

    it('desabilita o botão durante o envio', async () => {
        const { wrapper, inertia } = mountWith(Login);

        await expectButtonFollowsProcessing(wrapper, inertia.forms[0]);
    });
});

describe('Tela de cadastro', () => {
    it('envia nome, email, senha e confirmação para a rota de cadastro', async () => {
        const { wrapper, inertia } = mountWith(Register);
        const form = inertia.forms[0];

        await wrapper.find('#name').setValue('Nova Pessoa');
        await wrapper.find('#email').setValue('nova@pessoa.com');
        await wrapper.find('#password').setValue('senha-segura');
        await wrapper.find('#password_confirmation').setValue('senha-segura');
        await submit(wrapper);

        expect(form).toMatchObject({
            name: 'Nova Pessoa',
            email: 'nova@pessoa.com',
            password: 'senha-segura',
            password_confirmation: 'senha-segura',
            terms: false,
        });
        expect(form.post.mock.calls[0][0]).toBe('/register');
    });

    it('limpa senha e confirmação quando o envio termina', async () => {
        const { wrapper, inertia } = mountWith(Register);

        await submit(wrapper);
        inertia.forms[0].post.mock.calls[0][1].onFinish();

        expect(inertia.forms[0].reset).toHaveBeenCalledWith('password', 'password_confirmation');
    });

    it('tem link para quem já é cadastrado e desabilita o botão durante o envio', async () => {
        const { wrapper, inertia } = mountWith(Register);

        expect(wrapper.find('a').attributes('href')).toBe('/login');
        expect(wrapper.find('a').text()).toBe('Already registered?');
        await expectButtonFollowsProcessing(wrapper, inertia.forms[0]);
    });
});

describe('Tela de esqueci a senha', () => {
    it('envia o email para a rota que manda o link', async () => {
        const { wrapper, inertia } = mountWith(ForgotPassword);

        await wrapper.find('#email').setValue('client@client.com');
        await submit(wrapper);

        expect(inertia.forms[0].email).toBe('client@client.com');
        expect(inertia.forms[0].post).toHaveBeenCalledWith('/password.email');
    });

    it('mostra a confirmação de envio só quando o servidor devolve o status', async () => {
        const sent = mountWith(ForgotPassword, {
            props: { status: 'Enviamos seu link de redefinição de senha por e-mail!' },
        });

        expect(sent.wrapper.find('.text-green-600').text()).toBe(
            'Enviamos seu link de redefinição de senha por e-mail!'
        );
        expect(mountWith(ForgotPassword).wrapper.find('.text-green-600').exists()).toBe(false);
        await expectButtonFollowsProcessing(sent.wrapper, sent.inertia.forms[0]);
    });
});

describe('Tela de nova senha', () => {
    it('já vem com o token e o email do link e envia a nova senha', async () => {
        const { wrapper, inertia } = mountWith(ResetPassword, {
            props: { email: 'client@client.com', token: 'meu-token' },
        });
        const form = inertia.forms[0];

        expect(wrapper.find('#email').element.value).toBe('client@client.com');

        await wrapper.find('#password').setValue('nova-senha-123');
        await wrapper.find('#password_confirmation').setValue('nova-senha-123');
        await submit(wrapper);

        expect(form).toMatchObject({
            token: 'meu-token',
            email: 'client@client.com',
            password: 'nova-senha-123',
            password_confirmation: 'nova-senha-123',
        });
        expect(form.post.mock.calls[0][0]).toBe('/password.update');
    });

    it('limpa senha e confirmação quando o envio termina e desabilita o botão durante o envio', async () => {
        const { wrapper, inertia } = mountWith(ResetPassword, { props: { email: 'a@a.com', token: 't' } });

        await wrapper.find('#email').setValue('corrigido@a.com');
        await submit(wrapper);

        expect(inertia.forms[0].email).toBe('corrigido@a.com');
        inertia.forms[0].post.mock.calls[0][1].onFinish();

        expect(inertia.forms[0].reset).toHaveBeenCalledWith('password', 'password_confirmation');
        await expectButtonFollowsProcessing(wrapper, inertia.forms[0]);
    });
});

describe('Tela de confirmar senha', () => {
    it('envia a senha para confirmação e limpa o campo ao terminar', async () => {
        const { wrapper, inertia } = mountWith(ConfirmPassword);
        const form = inertia.forms[0];

        await wrapper.find('#password').setValue('admin');
        await submit(wrapper);

        expect(form.password).toBe('admin');
        expect(form.post.mock.calls[0][0]).toBe('/password.confirm');

        form.post.mock.calls[0][1].onFinish();

        expect(form.reset).toHaveBeenCalledWith();
        await expectButtonFollowsProcessing(wrapper, form);
    });
});

describe('Tela de verificar email', () => {
    it('reenvia o email de verificação', async () => {
        const { wrapper, inertia } = mountWith(VerifyEmail);

        await submit(wrapper);

        expect(inertia.forms[0].post).toHaveBeenCalledWith('/verification.send');
        await expectButtonFollowsProcessing(wrapper, inertia.forms[0]);
    });

    it('avisa que um novo link foi enviado só depois do reenvio', () => {
        const sent = mountWith(VerifyEmail, { props: { status: 'verification-link-sent' } }).wrapper;
        const other = mountWith(VerifyEmail, { props: { status: 'outro-status' } }).wrapper;

        expect(sent.find('.text-green-600').text()).toContain('A new verification link has been sent');
        expect(other.find('.text-green-600').exists()).toBe(false);
    });

    it('tem botão de sair que faz logout por POST', () => {
        const { wrapper } = mountWith(VerifyEmail);
        const logout = wrapper.find('a');

        expect(logout.text()).toBe('Log Out');
        expect(logout.attributes('href')).toBe('/logout');
        expect(logout.attributes('data-method')).toBe('post');
    });
});
