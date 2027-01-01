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
 * While the submission is in progress the button is faded and disabled.
 */
async function expectButtonFollowsProcessing(wrapper, form) {
    expect(button(wrapper).attributes('disabled')).toBeUndefined();
    expect(button(wrapper).classes()).not.toContain('opacity-25');

    form.processing = true;
    await wrapper.vm.$nextTick();

    expect(button(wrapper).attributes('disabled')).toBeDefined();
    expect(button(wrapper).classes()).toContain('opacity-25');
}

describe('Login screen', () => {
    it('uses the guest layout', () => {
        for (const page of [Login, Register, ForgotPassword, ResetPassword, ConfirmPassword, VerifyEmail]) {
            expect(page.layout).toBe(GuestLayout);
        }
    });

    it('sends email, password and "remember me" to the login route', async () => {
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

    it('clears only the password when the submission ends', async () => {
        const { wrapper, inertia } = mountWith(Login);

        await submit(wrapper);
        inertia.forms[0].post.mock.calls[0][1].onFinish();

        expect(inertia.forms[0].reset).toHaveBeenCalledWith('password');
    });

    it('shows the "forgot password" link only when recovery is available', () => {
        const withLink = mountWith(Login, { props: { canResetPassword: true } }).wrapper;
        const withoutLink = mountWith(Login, { props: { canResetPassword: false } }).wrapper;

        expect(withLink.find('a').attributes('href')).toBe('/password.request');
        expect(withLink.find('a').text()).toBe('Forgot your password?');
        expect(withoutLink.find('a').exists()).toBe(false);
    });

    it('shows the status message (e.g. password reset) and the validation errors', () => {
        const { wrapper } = mountWith(Login, {
            props: { status: 'Sua senha foi redefinida!' },
            page: { errors: { email: 'Essas credenciais não foram encontradas em nossos registros.' } },
        });

        expect(wrapper.find('.text-green-600').text()).toBe('Sua senha foi redefinida!');
        expect(wrapper.find('li').text()).toBe('Essas credenciais não foram encontradas em nossos registros.');
        expect(mountWith(Login).wrapper.find('.text-green-600').exists()).toBe(false);
    });

    it('disables the button during the submission', async () => {
        const { wrapper, inertia } = mountWith(Login);

        await expectButtonFollowsProcessing(wrapper, inertia.forms[0]);
    });
});

describe('Registration screen', () => {
    it('sends name, email, password and confirmation to the registration route', async () => {
        const { wrapper, inertia } = mountWith(Register);
        const form = inertia.forms[0];

        await wrapper.find('#name').setValue('New Person');
        await wrapper.find('#email').setValue('new@person.com');
        await wrapper.find('#password').setValue('safe-password');
        await wrapper.find('#password_confirmation').setValue('safe-password');
        await submit(wrapper);

        expect(form).toMatchObject({
            name: 'New Person',
            email: 'new@person.com',
            password: 'safe-password',
            password_confirmation: 'safe-password',
            terms: false,
        });
        expect(form.post.mock.calls[0][0]).toBe('/register');
    });

    it('clears password and confirmation when the submission ends', async () => {
        const { wrapper, inertia } = mountWith(Register);

        await submit(wrapper);
        inertia.forms[0].post.mock.calls[0][1].onFinish();

        expect(inertia.forms[0].reset).toHaveBeenCalledWith('password', 'password_confirmation');
    });

    it('has a link for those already registered and disables the button during the submission', async () => {
        const { wrapper, inertia } = mountWith(Register);

        expect(wrapper.find('a').attributes('href')).toBe('/login');
        expect(wrapper.find('a').text()).toBe('Already registered?');
        await expectButtonFollowsProcessing(wrapper, inertia.forms[0]);
    });
});

describe('Forgot password screen', () => {
    it('sends the email to the route that sends the link', async () => {
        const { wrapper, inertia } = mountWith(ForgotPassword);

        await wrapper.find('#email').setValue('client@client.com');
        await submit(wrapper);

        expect(inertia.forms[0].email).toBe('client@client.com');
        expect(inertia.forms[0].post).toHaveBeenCalledWith('/password.email');
    });

    it('shows the confirmation only when the server returns the status', async () => {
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

describe('New password screen', () => {
    it('comes with the token and the email of the link and sends the new password', async () => {
        const { wrapper, inertia } = mountWith(ResetPassword, {
            props: { email: 'client@client.com', token: 'my-token' },
        });
        const form = inertia.forms[0];

        expect(wrapper.find('#email').element.value).toBe('client@client.com');

        await wrapper.find('#password').setValue('new-password-123');
        await wrapper.find('#password_confirmation').setValue('new-password-123');
        await submit(wrapper);

        expect(form).toMatchObject({
            token: 'my-token',
            email: 'client@client.com',
            password: 'new-password-123',
            password_confirmation: 'new-password-123',
        });
        expect(form.post.mock.calls[0][0]).toBe('/password.update');
    });

    it('clears password and confirmation when the submission ends and disables the button during it', async () => {
        const { wrapper, inertia } = mountWith(ResetPassword, { props: { email: 'a@a.com', token: 't' } });

        await wrapper.find('#email').setValue('fixed@a.com');
        await submit(wrapper);

        expect(inertia.forms[0].email).toBe('fixed@a.com');
        inertia.forms[0].post.mock.calls[0][1].onFinish();

        expect(inertia.forms[0].reset).toHaveBeenCalledWith('password', 'password_confirmation');
        await expectButtonFollowsProcessing(wrapper, inertia.forms[0]);
    });
});

describe('Confirm password screen', () => {
    it('sends the password for confirmation and clears the field when done', async () => {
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

describe('Verify email screen', () => {
    it('resends the verification email', async () => {
        const { wrapper, inertia } = mountWith(VerifyEmail);

        await submit(wrapper);

        expect(inertia.forms[0].post).toHaveBeenCalledWith('/verification.send');
        await expectButtonFollowsProcessing(wrapper, inertia.forms[0]);
    });

    it('says that a new link was sent only after resending', () => {
        const sent = mountWith(VerifyEmail, { props: { status: 'verification-link-sent' } }).wrapper;
        const other = mountWith(VerifyEmail, { props: { status: 'other-status' } }).wrapper;

        expect(sent.find('.text-green-600').text()).toContain('A new verification link has been sent');
        expect(other.find('.text-green-600').exists()).toBe(false);
    });

    it('has a log out button that logs out through POST', () => {
        const { wrapper } = mountWith(VerifyEmail);
        const logout = wrapper.find('a');

        expect(logout.text()).toBe('Log Out');
        expect(logout.attributes('href')).toBe('/logout');
        expect(logout.attributes('data-method')).toBe('post');
    });
});
