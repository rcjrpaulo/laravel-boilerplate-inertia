<?php

namespace Tests\Feature\API;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    public function test_cadastro_pela_api_cria_usuario_com_o_papel_cliente(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Pessoa API',
            'email' => 'api@teste.com',
            'password' => 'segredo',
        ]);

        $user = User::where('email', 'api@teste.com')->firstOrFail();

        $response->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.name', 'Pessoa API')
            ->assertJsonPath('user.email', 'api@teste.com')
            ->assertJsonPath('user.role_id', Role::where('name', 'client')->value('id'))
            ->assertJsonMissingPath('user.password');

        $this->assertTrue(Hash::check('segredo', $user->password));
        // Cadastrar não faz login: o token vem da rota de login
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_usuario_cadastrado_pela_api_consegue_logar(): void
    {
        $this->postJson('/api/auth/register', ['name' => 'Pessoa API', 'email' => 'api@teste.com', 'password' => 'segredo'])->assertOk();

        $token = $this->postJson('/api/auth/login', ['email' => 'api@teste.com', 'password' => 'segredo'])
            ->assertOk()
            ->json('token');

        $this->assertNotEmpty($token);
    }

    public function test_cadastro_pela_api_valida_os_campos(): void
    {
        $this->postJson('/api/auth/register', [])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['name', 'email', 'password']]);

        $this->postJson('/api/auth/register', ['name' => 'X', 'email' => 'nao-e-email', 'password' => 'segredo'])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['email']])
            ->assertJsonMissingPath('error.name');

        $this->postJson('/api/auth/register', ['name' => 'X', 'email' => 'admin@admin.com', 'password' => 'segredo'])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['email']]);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_login_pela_api_exige_email_e_senha(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['email', 'password']]);
    }

    public function test_rotas_protegidas_da_api_exigem_token(): void
    {
        $this->postJson('/api/auth/logout')->assertStatus(401)->assertExactJson(['error' => 'Unauthenticated.']);
        $this->postJson('/api/auth/logout-all-devices')->assertStatus(401)->assertExactJson(['error' => 'Unauthenticated.']);
        $this->withToken('token-invalido')->getJson('/api/auth/user')->assertStatus(401);
    }
}
