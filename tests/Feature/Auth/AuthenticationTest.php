<?php

namespace Tests\Feature\Auth;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    public function test_tela_de_login_e_renderizada(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('canResetPassword', true)
                ->where('status', null)
                ->where('auth.user', null)
            );
    }

    public function test_nomes_de_rota_web_nao_colidem_com_os_da_api(): void
    {
        $this->assertSame('/login', route('login', absolute: false));
        $this->assertSame('/register', route('register', absolute: false));
        $this->assertSame('/logout', route('logout', absolute: false));
        $this->assertSame('/api/auth/login', route('api.auth.login', absolute: false));
    }

    public function test_usuario_faz_login_com_credenciais_validas(): void
    {
        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($this->admin());
    }

    public function test_usuario_nao_faz_login_com_senha_errada(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => 'admin@admin.com', 'password' => 'senha-errada'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_usuario_faz_logout(): void
    {
        $this->actingAs($this->admin())
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_visitante_e_redirecionado_para_o_login_nas_telas_protegidas(): void
    {
        foreach (['/dashboard', '/users', '/users/create', '/users/1', '/users/1/edit', '/roles', '/roles/create', '/roles/1', '/roles/1/edit'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }
}
