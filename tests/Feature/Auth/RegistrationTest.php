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
    public function test_registration_screen_is_rendered(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
    }

    public function test_a_logged_in_user_does_not_see_the_registration_screen(): void
    {
        $this->actingAs($this->admin())->get('/register')->assertRedirect('/dashboard');
    }

    public function test_a_guest_registers_with_the_client_role_and_comes_in_logged_in(): void
    {
        Event::fake([Registered::class]);

        $this->post('/register', [
            'name' => 'New Person',
            'email' => 'new@person.com',
            'password' => 'safe-password',
            'password_confirmation' => 'safe-password',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'new@person.com')->firstOrFail();

        $this->assertSame('New Person', $user->name);
        $this->assertSame(Role::where('name', 'client')->value('id'), $user->role_id);
        $this->assertTrue(Hash::check('safe-password', $user->password));
        $this->assertAuthenticatedAs($user);
        Event::assertDispatched(Registered::class, fn (Registered $event) => $event->user->is($user));
    }

    public function test_registration_validates_the_fields(): void
    {
        $this->post('/register', [])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->post('/register', [
            'name' => str_repeat('a', 256),
            'email' => 'not-an-email',
            'password' => 'curta',
            'password_confirmation' => 'curta',
        ])->assertSessionHasErrors(['name', 'email', 'password']);

        $this->post('/register', [
            'name' => 'New Person',
            'email' => 'new@person.com',
            'password' => 'safe-password',
            'password_confirmation' => 'other-password',
        ])->assertSessionHasErrors(['password'])->assertSessionDoesntHaveErrors(['name', 'email']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 2);
    }

    public function test_registration_does_not_accept_a_repeated_email(): void
    {
        $this->post('/register', [
            'name' => 'Outro Admin',
            'email' => 'admin@admin.com',
            'password' => 'safe-password',
            'password_confirmation' => 'safe-password',
        ])->assertSessionHasErrors(['email']);

        $this->assertDatabaseCount('users', 2);
    }
}
