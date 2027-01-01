<?php

namespace Tests\Feature\API;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    public function test_registration_through_the_api_creates_a_user_with_the_client_role(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'API Person',
            'email' => 'api@test.com',
            'password' => 'secret',
        ]);

        $user = User::where('email', 'api@test.com')->firstOrFail();

        $response->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.name', 'API Person')
            ->assertJsonPath('user.email', 'api@test.com')
            ->assertJsonPath('user.role_id', Role::where('name', 'client')->value('id'))
            ->assertJsonMissingPath('user.password');

        $this->assertTrue(Hash::check('secret', $user->password));
        // Registering does not log in: the token comes from the login route
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_a_user_registered_through_the_api_can_log_in(): void
    {
        $this->postJson('/api/auth/register', ['name' => 'API Person', 'email' => 'api@test.com', 'password' => 'secret'])->assertOk();

        $token = $this->postJson('/api/auth/login', ['email' => 'api@test.com', 'password' => 'secret'])
            ->assertOk()
            ->json('token');

        $this->assertNotEmpty($token);
    }

    public function test_registration_through_the_api_validates_the_fields(): void
    {
        $this->postJson('/api/auth/register', [])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['name', 'email', 'password']]);

        $this->postJson('/api/auth/register', ['name' => 'X', 'email' => 'not-an-email', 'password' => 'secret'])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['email']])
            ->assertJsonMissingPath('error.name');

        $this->postJson('/api/auth/register', ['name' => 'X', 'email' => 'admin@admin.com', 'password' => 'secret'])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['email']]);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_login_through_the_api_requires_email_and_password(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['email', 'password']]);
    }

    public function test_protected_api_routes_require_a_token(): void
    {
        $this->postJson('/api/auth/logout')->assertStatus(401)->assertExactJson(['error' => 'Unauthenticated.']);
        $this->postJson('/api/auth/logout-all-devices')->assertStatus(401)->assertExactJson(['error' => 'Unauthenticated.']);
        $this->withToken('token-invalido')->getJson('/api/auth/user')->assertStatus(401);
    }
}
