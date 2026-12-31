<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    /**
     * Pede o link de redefinição e devolve o token enviado por e-mail.
     */
    private function requestToken(): string
    {
        Notification::fake();

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'client@client.com'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', __('passwords.sent'));

        $token = null;

        Notification::assertSentTo($this->client(), ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        return $token;
    }

    public function test_tela_de_esqueci_a_senha_e_renderizada(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ForgotPassword')
                ->where('status', null)
            );
    }

    public function test_link_de_redefinicao_e_enviado_por_email(): void
    {
        $this->assertNotEmpty($this->requestToken());
        $this->assertDatabaseHas('password_resets', ['email' => 'client@client.com']);
    }

    public function test_pedido_de_link_valida_o_email(): void
    {
        Notification::fake();

        $this->post('/forgot-password', [])->assertSessionHasErrors(['email']);
        $this->post('/forgot-password', ['email' => 'nao-e-email'])->assertSessionHasErrors(['email']);
        $this->post('/forgot-password', ['email' => 'ninguem@teste.com'])
            ->assertSessionHasErrors(['email' => __('passwords.user')]);

        Notification::assertNothingSent();
    }

    public function test_tela_de_nova_senha_recebe_token_e_email(): void
    {
        $this->get('/reset-password/meu-token?email=client@client.com')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ResetPassword')
                ->where('token', 'meu-token')
                ->where('email', 'client@client.com')
            );
    }

    public function test_senha_e_redefinida_com_token_valido(): void
    {
        $token = $this->requestToken();
        Event::fake([PasswordReset::class]);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'client@client.com',
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ])->assertRedirect('/login')->assertSessionHas('status', __('passwords.reset'));

        $this->assertTrue(Hash::check('nova-senha-123', $this->client()->password));
        Event::assertDispatched(PasswordReset::class);

        // A senha antiga deixa de valer e a nova passa a valer
        $this->post('/login', ['email' => 'client@client.com', 'password' => 'client'])->assertSessionHasErrors(['email']);
        $this->post('/login', ['email' => 'client@client.com', 'password' => 'nova-senha-123'])->assertRedirect('/dashboard');
    }

    public function test_token_invalido_nao_troca_a_senha(): void
    {
        $this->requestToken();

        $this->post('/reset-password', [
            'token' => 'token-errado',
            'email' => 'client@client.com',
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ])->assertSessionHasErrors(['email' => __('passwords.token')]);

        $this->assertTrue(Hash::check('client', $this->client()->password));
    }

    public function test_nova_senha_valida_os_campos(): void
    {
        $this->post('/reset-password', [])->assertSessionHasErrors(['token', 'email', 'password']);

        $this->post('/reset-password', [
            'token' => 'x',
            'email' => 'client@client.com',
            'password' => 'curta',
            'password_confirmation' => 'diferente',
        ])->assertSessionHasErrors(['password'])->assertSessionDoesntHaveErrors(['token', 'email']);
    }

    public function test_pedido_de_link_diz_o_que_ha_de_errado_no_email(): void
    {
        $this->post('/forgot-password', [])->assertSessionHasErrors(['email' => 'O campo email é obrigatório.']);
    }

    public function test_nova_senha_com_confirmacao_diferente_nao_troca_a_senha(): void
    {
        $this->post('/reset-password', [
            'token' => $this->requestToken(),
            'email' => 'client@client.com',
            'password' => 'nova-senha-123',
            'password_confirmation' => 'outra-senha-123',
        ])->assertSessionHasErrors(['password']);

        $this->assertTrue(Hash::check('client', $this->client()->password));
    }
}
