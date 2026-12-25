<?php

namespace Tests\Feature\Web;

use Illuminate\Foundation\Application;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PagesTest extends TestCase
{
    public function test_pagina_inicial_e_publica(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('canLogin', true)
                ->where('canRegister', true)
                ->where('laravelVersion', Application::VERSION)
                ->where('phpVersion', PHP_VERSION)
            );
    }

    public function test_dashboard_exige_login_e_compartilha_usuario_e_flash(): void
    {
        $this->actingAs($this->admin())
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('auth.user.email', 'admin@admin.com')
                ->where('flash', ['success' => null, 'warning' => null, 'error' => null])
                ->has('csrf_token')
            );
    }
}
