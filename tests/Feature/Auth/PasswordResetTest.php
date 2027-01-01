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
     * Requests the reset link and returns the token sent by email.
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

    public function test_forgot_password_screen_is_rendered(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ForgotPassword')
                ->where('status', null)
            );
    }

    public function test_reset_link_is_sent_by_email(): void
    {
        $this->assertNotEmpty($this->requestToken());
        $this->assertDatabaseHas('password_resets', ['email' => 'client@client.com']);
    }

    public function test_link_request_validates_the_email(): void
    {
        Notification::fake();

        $this->post('/forgot-password', [])->assertSessionHasErrors(['email']);
        $this->post('/forgot-password', ['email' => 'not-an-email'])->assertSessionHasErrors(['email']);
        $this->post('/forgot-password', ['email' => 'nobody@test.com'])
            ->assertSessionHasErrors(['email' => __('passwords.user')]);

        Notification::assertNothingSent();
    }

    public function test_new_password_screen_receives_token_and_email(): void
    {
        $this->get('/reset-password/my-token?email=client@client.com')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ResetPassword')
                ->where('token', 'my-token')
                ->where('email', 'client@client.com')
            );
    }

    public function test_password_is_reset_with_a_valid_token(): void
    {
        $token = $this->requestToken();
        Event::fake([PasswordReset::class]);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'client@client.com',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect('/login')->assertSessionHas('status', __('passwords.reset'));

        $this->assertTrue(Hash::check('new-password-123', $this->client()->password));
        Event::assertDispatched(PasswordReset::class);

        // A senha antiga deixa de valer e a nova passa a valer
        $this->post('/login', ['email' => 'client@client.com', 'password' => 'client'])->assertSessionHasErrors(['email']);
        $this->post('/login', ['email' => 'client@client.com', 'password' => 'new-password-123'])->assertRedirect('/dashboard');
    }

    public function test_an_invalid_token_does_not_change_the_password(): void
    {
        $this->requestToken();

        $this->post('/reset-password', [
            'token' => 'token-errado',
            'email' => 'client@client.com',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors(['email' => __('passwords.token')]);

        $this->assertTrue(Hash::check('client', $this->client()->password));
    }

    public function test_new_password_validates_the_fields(): void
    {
        $this->post('/reset-password', [])->assertSessionHasErrors(['token', 'email', 'password']);

        $this->post('/reset-password', [
            'token' => 'x',
            'email' => 'client@client.com',
            'password' => 'curta',
            'password_confirmation' => 'diferente',
        ])->assertSessionHasErrors(['password'])->assertSessionDoesntHaveErrors(['token', 'email']);
    }

    public function test_link_request_says_what_is_wrong_with_the_email(): void
    {
        $this->post('/forgot-password', [])->assertSessionHasErrors(['email' => 'O campo email é obrigatório.']);
    }

    public function test_new_password_with_a_different_confirmation_does_not_change_the_password(): void
    {
        $this->post('/reset-password', [
            'token' => $this->requestToken(),
            'email' => 'client@client.com',
            'password' => 'new-password-123',
            'password_confirmation' => 'other-password-123',
        ])->assertSessionHasErrors(['password']);

        $this->assertTrue(Hash::check('client', $this->client()->password));
    }
}
