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

        // Each real API call is a new request, without a session: without this the user
        // would stay "logged in" in the memory of the test and the token would not really be checked.
        $this->flushSession();
        Auth::forgetGuards();

        return $token;
    }

    public function test_login_returns_a_token(): void
    {
        $this->assertNotEmpty($this->token());
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_with_wrong_credentials_returns_422(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'admin@admin.com', 'password' => 'errada'])
            ->assertStatus(422)
            ->assertExactJson(['error' => ['error' => ['The credentials sent are incorrect.']]]);
    }

    public function test_logged_in_user_requires_a_token(): void
    {
        $this->getJson('/api/auth/user')
            ->assertStatus(401)
            ->assertExactJson(['error' => 'Unauthenticated.']);
    }

    public function test_logged_in_user_with_token(): void
    {
        $this->withToken($this->token())
            ->getJson('/api/auth/user')
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@admin.com')
            ->assertJsonMissingPath('user.password');
    }

    public function test_logout_deletes_only_the_token_in_use(): void
    {
        $first = $this->token();
        $this->token();

        $this->withToken($first)->postJson('/api/auth/logout')->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_logout_from_all_devices_deletes_every_token(): void
    {
        $first = $this->token();
        $this->token();

        $this->withToken($first)->postJson('/api/auth/logout-all-devices')->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_an_api_route_that_does_not_exist_returns_404_as_json(): void
    {
        $this->getJson('/api/does-not-exist')
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Not found']);
    }
}
