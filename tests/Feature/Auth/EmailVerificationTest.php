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

    public function test_rotas_de_verificacao_exigem_login(): void
    {
        $this->get('/verify-email')->assertRedirect('/login');
        $this->post('/email/verification-notification')->assertRedirect('/login');
        $this->get($this->verificationUrl($this->unverifiedUser()))->assertRedirect('/login');
    }

    public function test_usuario_nao_verificado_ve_a_tela_de_verificacao(): void
    {
        $this->actingAs($this->unverifiedUser())
            ->get('/verify-email')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/VerifyEmail')
                ->where('status', null)
            );
    }

    public function test_usuario_ja_verificado_vai_direto_para_o_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/verify-email')->assertRedirect('/dashboard');
    }

    public function test_reenvia_o_email_de_verificacao(): void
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

    public function test_nao_reenvia_email_para_quem_ja_verificou(): void
    {
        Notification::fake();

        $this->actingAs($this->admin())
            ->post('/email/verification-notification')
            ->assertRedirect('/dashboard');

        Notification::assertNothingSent();
    }

    public function test_link_assinado_verifica_o_email(): void
    {
        Event::fake([Verified::class]);
        $user = $this->unverifiedUser();

        $this->actingAs($user)
            ->get($this->verificationUrl($user))
            ->assertRedirect('/dashboard?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);
    }

    public function test_link_de_quem_ja_verificou_so_redireciona(): void
    {
        Event::fake([Verified::class]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get($this->verificationUrl($admin))
            ->assertRedirect('/dashboard?verified=1');

        Event::assertNotDispatched(Verified::class);
    }

    public function test_link_com_hash_errado_ou_sem_assinatura_nao_verifica(): void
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
