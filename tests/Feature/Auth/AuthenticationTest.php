<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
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

    public function test_login_valida_os_campos(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
        $this->post('/login', ['email' => 'nao-e-email', 'password' => 'x'])->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_lembrar_de_mim_grava_o_token_de_lembranca(): void
    {
        $this->admin()->forceFill(['remember_token' => null])->save();

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin', 'remember' => true])
            ->assertRedirect('/dashboard');

        $this->assertNotNull($this->admin()->remember_token);
    }

    public function test_login_e_bloqueado_depois_de_cinco_tentativas_erradas(): void
    {
        Event::fake([Lockout::class]);

        foreach (range(1, 5) as $tentativa) {
            $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'errada'])
                ->assertSessionHasErrors(['email' => __('auth.failed')]);
        }

        Event::assertNotDispatched(Lockout::class);

        // Na sexta tentativa nem a senha certa entra: é preciso esperar
        $response = $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin']);

        $response->assertSessionHasErrors(['email']);
        $this->assertStringContainsString('Muitas tentativas de login', session('errors')->first('email'));
        $this->assertGuest();
        Event::assertDispatched(Lockout::class);
    }

    public function test_login_certo_zera_a_contagem_de_tentativas(): void
    {
        foreach (range(1, 4) as $tentativa) {
            $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'errada']);
        }

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])->assertRedirect('/dashboard');
        $this->post('/logout');

        foreach (range(1, 4) as $tentativa) {
            $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'errada'])
                ->assertSessionHasErrors(['email' => __('auth.failed')]);
        }
    }

    public function test_usuario_logado_nao_ve_a_tela_de_login(): void
    {
        $this->actingAs($this->admin())->get('/login')->assertRedirect('/dashboard');
    }

    public function test_login_volta_para_a_tela_que_o_visitante_tentou_abrir(): void
    {
        $this->get('/users')->assertRedirect('/login');

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect('/users');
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
