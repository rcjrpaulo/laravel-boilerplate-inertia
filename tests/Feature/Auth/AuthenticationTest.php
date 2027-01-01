<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    public function test_login_screen_is_rendered(): void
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

    public function test_web_route_names_do_not_clash_with_the_api_ones(): void
    {
        $this->assertSame('/login', route('login', absolute: false));
        $this->assertSame('/register', route('register', absolute: false));
        $this->assertSame('/logout', route('logout', absolute: false));
        $this->assertSame('/api/auth/login', route('api.auth.login', absolute: false));
    }

    public function test_user_logs_in_with_valid_credentials(): void
    {
        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($this->admin());
    }

    public function test_user_does_not_log_in_with_a_wrong_password(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => 'admin@admin.com', 'password' => 'wrong-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_login_validates_the_fields(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
        $this->post('/login', ['email' => 'not-an-email', 'password' => 'x'])->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_remember_me_stores_the_remember_token(): void
    {
        $this->admin()->forceFill(['remember_token' => null])->save();

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin', 'remember' => true])
            ->assertRedirect('/dashboard');

        $this->assertNotNull($this->admin()->remember_token);
    }

    public function test_login_is_blocked_after_five_wrong_attempts(): void
    {
        Event::fake([Lockout::class]);

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'errada'])
                ->assertSessionHasErrors(['email' => __('auth.failed')]);
        }

        Event::assertNotDispatched(Lockout::class);

        // On the sixth attempt not even the right password gets in: it is necessary to wait
        $response = $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin']);

        $response->assertSessionHasErrors(['email']);
        $this->assertStringContainsString('Muitas tentativas de login', session('errors')->first('email'));
        $this->assertGuest();
        Event::assertDispatched(Lockout::class);
    }

    public function test_a_correct_login_resets_the_attempt_count(): void
    {
        foreach (range(1, 4) as $attempt) {
            $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'errada']);
        }

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])->assertRedirect('/dashboard');
        $this->post('/logout');

        foreach (range(1, 4) as $attempt) {
            $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'errada'])
                ->assertSessionHasErrors(['email' => __('auth.failed')]);
        }
    }

    public function test_a_logged_in_user_does_not_see_the_login_screen(): void
    {
        $this->actingAs($this->admin())->get('/login')->assertRedirect('/dashboard');
    }

    public function test_login_goes_back_to_the_screen_the_guest_tried_to_open(): void
    {
        $this->get('/users')->assertRedirect('/login');

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect('/users');
    }

    public function test_user_logs_out(): void
    {
        $this->actingAs($this->admin())
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_a_guest_is_redirected_to_the_login_on_protected_screens(): void
    {
        foreach (['/dashboard', '/users', '/users/create', '/users/1', '/users/1/edit', '/roles', '/roles/create', '/roles/1', '/roles/1/edit'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }
}
