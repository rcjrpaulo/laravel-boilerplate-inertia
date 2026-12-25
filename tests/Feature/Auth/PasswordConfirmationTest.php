<?php

namespace Tests\Feature\Auth;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordConfirmationTest extends TestCase
{
    public function test_confirmacao_de_senha_exige_login(): void
    {
        $this->get('/confirm-password')->assertRedirect('/login');
        $this->post('/confirm-password', ['password' => 'admin'])->assertRedirect('/login');
    }

    public function test_tela_de_confirmar_senha_e_renderizada(): void
    {
        $this->actingAs($this->admin())
            ->get('/confirm-password')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ConfirmPassword'));
    }

    public function test_senha_correta_confirma_e_guarda_o_horario_na_sessao(): void
    {
        $this->actingAs($this->admin())
            ->post('/confirm-password', ['password' => 'admin'])
            ->assertRedirect('/dashboard')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('auth.password_confirmed_at');
    }

    public function test_senha_errada_nao_confirma(): void
    {
        $this->actingAs($this->admin())
            ->post('/confirm-password', ['password' => 'errada'])
            ->assertSessionHasErrors(['password' => __('auth.password')])
            ->assertSessionMissing('auth.password_confirmed_at');
    }
}
