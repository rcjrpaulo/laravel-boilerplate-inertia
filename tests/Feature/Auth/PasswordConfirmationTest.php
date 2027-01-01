<?php

namespace Tests\Feature\Auth;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordConfirmationTest extends TestCase
{
    public function test_password_confirmation_requires_login(): void
    {
        $this->get('/confirm-password')->assertRedirect('/login');
        $this->post('/confirm-password', ['password' => 'admin'])->assertRedirect('/login');
    }

    public function test_confirm_password_screen_is_rendered(): void
    {
        $this->actingAs($this->admin())
            ->get('/confirm-password')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ConfirmPassword'));
    }

    public function test_the_right_password_confirms_and_stores_the_time_in_the_session(): void
    {
        $this->actingAs($this->admin())
            ->post('/confirm-password', ['password' => 'admin'])
            ->assertRedirect('/dashboard')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('auth.password_confirmed_at');
    }

    public function test_a_wrong_password_does_not_confirm(): void
    {
        $this->actingAs($this->admin())
            ->post('/confirm-password', ['password' => 'errada'])
            ->assertSessionHasErrors(['password' => __('auth.password')])
            ->assertSessionMissing('auth.password_confirmed_at');
    }
}
