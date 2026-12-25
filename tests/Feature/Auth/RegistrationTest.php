<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    public function test_tela_de_cadastro_e_renderizada(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
    }

    public function test_usuario_logado_nao_ve_a_tela_de_cadastro(): void
    {
        $this->actingAs($this->admin())->get('/register')->assertRedirect('/dashboard');
    }

    public function test_visitante_se_cadastra_com_o_papel_cliente_e_ja_entra_logado(): void
    {
        Event::fake([Registered::class]);

        $this->post('/register', [
            'name' => 'Nova Pessoa',
            'email' => 'nova@pessoa.com',
            'password' => 'senha-segura',
            'password_confirmation' => 'senha-segura',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'nova@pessoa.com')->firstOrFail();

        $this->assertSame('Nova Pessoa', $user->name);
        $this->assertSame(Role::where('name', 'client')->value('id'), $user->role_id);
        $this->assertTrue(Hash::check('senha-segura', $user->password));
        $this->assertAuthenticatedAs($user);
        Event::assertDispatched(Registered::class, fn (Registered $event) => $event->user->is($user));
    }

    public function test_cadastro_valida_os_campos(): void
    {
        $this->post('/register', [])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->post('/register', [
            'name' => str_repeat('a', 256),
            'email' => 'nao-e-email',
            'password' => 'curta',
            'password_confirmation' => 'curta',
        ])->assertSessionHasErrors(['name', 'email', 'password']);

        $this->post('/register', [
            'name' => 'Nova Pessoa',
            'email' => 'nova@pessoa.com',
            'password' => 'senha-segura',
            'password_confirmation' => 'outra-senha',
        ])->assertSessionHasErrors(['password'])->assertSessionDoesntHaveErrors(['name', 'email']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 2);
    }

    public function test_cadastro_nao_aceita_email_repetido(): void
    {
        $this->post('/register', [
            'name' => 'Outro Admin',
            'email' => 'admin@admin.com',
            'password' => 'senha-segura',
            'password_confirmation' => 'senha-segura',
        ])->assertSessionHasErrors(['email']);

        $this->assertDatabaseCount('users', 2);
    }
}
