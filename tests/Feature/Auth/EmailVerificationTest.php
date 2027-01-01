<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    private function unverifiedUser(): User
    {
        return User::factory()->create(['email_verified_at' => null]);
    }

    private function verificationUrl(User $user, ?string $email = null): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($email ?? $user->email),
        ]);
    }

    public function test_verification_routes_require_login(): void
    {
        $this->get('/verify-email')->assertRedirect('/login');
        $this->post('/email/verification-notification')->assertRedirect('/login');
        $this->get($this->verificationUrl($this->unverifiedUser()))->assertRedirect('/login');
    }

    public function test_an_unverified_user_sees_the_verification_screen(): void
    {
        $this->actingAs($this->unverifiedUser())
            ->get('/verify-email')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/VerifyEmail')
                ->where('status', null)
            );
    }

    public function test_an_already_verified_user_goes_straight_to_the_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/verify-email')->assertRedirect('/dashboard');
    }

    public function test_resends_the_verification_email(): void
    {
        Notification::fake();
        $user = $this->unverifiedUser();

        $this->actingAs($user)
            ->from('/verify-email')
            ->post('/email/verification-notification')
            ->assertRedirect('/verify-email')
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_does_not_resend_the_email_to_someone_already_verified(): void
    {
        Notification::fake();

        $this->actingAs($this->admin())
            ->post('/email/verification-notification')
            ->assertRedirect('/dashboard');

        Notification::assertNothingSent();
    }

    public function test_signed_link_verifies_the_email(): void
    {
        Event::fake([Verified::class]);
        $user = $this->unverifiedUser();

        $this->actingAs($user)
            ->get($this->verificationUrl($user))
            ->assertRedirect('/dashboard?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);
    }

    public function test_link_of_someone_already_verified_only_redirects(): void
    {
        Event::fake([Verified::class]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get($this->verificationUrl($admin))
            ->assertRedirect('/dashboard?verified=1');

        Event::assertNotDispatched(Verified::class);
    }

    public function test_link_with_a_wrong_hash_or_without_a_signature_does_not_verify(): void
    {
        $user = $this->unverifiedUser();

        $this->actingAs($user)->from('/verify-email')
            ->get($this->verificationUrl($user, 'outro@email.com'))
            ->assertRedirect('/verify-email');

        $this->actingAs($user)->from('/verify-email')
            ->get('/verify-email/'.$user->id.'/'.sha1($user->email))
            ->assertRedirect('/verify-email');

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
