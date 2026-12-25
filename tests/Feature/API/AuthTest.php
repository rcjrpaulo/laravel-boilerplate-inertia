<?php

namespace Tests\Feature\API;

use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthTest extends TestCase
{
    /**
     * Faz login pela API e devolve o token (Bearer) gerado.
     */
    private function token(): string
    {
        $token = $this->postJson('/api/auth/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertOk()
            ->json('token');

        // Cada chamada real da API é uma requisição nova, sem sessão: sem isso o usuário
        // continuaria "logado" na memória do teste e o token não seria conferido de verdade.
        $this->flushSession();
        Auth::forgetGuards();

        return $token;
    }

    public function test_login_devolve_token(): void
    {
        $this->assertNotEmpty($this->token());
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_com_credenciais_erradas_devolve_422(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'admin@admin.com', 'password' => 'errada'])
            ->assertStatus(422)
            ->assertExactJson(['error' => ['error' => ['The credentials sent are incorrect.']]]);
    }

    public function test_usuario_logado_exige_token(): void
    {
        $this->getJson('/api/auth/user')
            ->assertStatus(401)
            ->assertExactJson(['error' => 'Unauthenticated.']);
    }

    public function test_usuario_logado_com_token(): void
    {
        $this->withToken($this->token())
            ->getJson('/api/auth/user')
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@admin.com')
            ->assertJsonMissingPath('user.password');
    }

    public function test_logout_apaga_somente_o_token_usado(): void
    {
        $first = $this->token();
        $this->token();

        $this->withToken($first)->postJson('/api/auth/logout')->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_logout_de_todos_os_dispositivos_apaga_todos_os_tokens(): void
    {
        $first = $this->token();
        $this->token();

        $this->withToken($first)->postJson('/api/auth/logout-all-devices')->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_rota_inexistente_da_api_devolve_404_em_json(): void
    {
        $this->getJson('/api/nao-existe')
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Not found']);
    }
}
