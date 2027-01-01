<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    /**
     * Each protected route and the permission it requires.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function protectedRoutes(): array
    {
        return [
            'list users' => ['get', '/users', 'read_users'],
            'create user screen' => ['get', '/users/create', 'create_users'],
            'create user' => ['post', '/users', 'create_users'],
            'show user' => ['get', '/users/1', 'read_users'],
            'edit user screen' => ['get', '/users/1/edit', 'update_users'],
            'update user' => ['put', '/users/1', 'update_users'],
            'delete user' => ['delete', '/users/1', 'delete_users'],
            'list roles' => ['get', '/roles', 'read_roles'],
            'create role screen' => ['get', '/roles/create', 'create_roles'],
            'create role' => ['post', '/roles', 'create_roles'],
            'show role' => ['get', '/roles/1', 'read_roles'],
            'edit role screen' => ['get', '/roles/1/edit', 'update_roles'],
            'update role' => ['put', '/roles/1', 'update_roles'],
            'delete role' => ['delete', '/roles/2', 'delete_roles'],
            'update role permissions' => ['post', '/roles/update-permissions/2', 'update_roles'],
        ];
    }

    private const VALID_DATA = [
        '/users' => ['name' => 'New', 'email' => 'new@test.com', 'role_id' => 2, 'password' => 'secret'],
        '/users/1' => ['name' => 'Admin'],
        '/roles' => ['name' => 'editor', 'label' => 'Editor'],
        '/roles/1' => ['label' => 'Administrador'],
    ];

    #[DataProvider('protectedRoutes')]
    public function test_a_guest_is_sent_to_the_login(string $method, string $uri, string $permission): void
    {
        $this->{$method}($uri, self::VALID_DATA[$uri] ?? [])->assertRedirect('/login');
    }

    #[DataProvider('protectedRoutes')]
    public function test_a_user_without_the_permission_is_blocked(string $method, string $uri, string $permission): void
    {
        $this->assertFalse(Gate::forUser($this->client())->allows($permission));
        $before = [User::count(), Role::count(), Role::find(1)->permissions()->count()];

        $this->actingAs($this->client())
            ->from('/dashboard')
            ->{$method}($uri, self::VALID_DATA[$uri] ?? [])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error', 'Houve um erro inesperado')
            ->assertSessionMissing('success');

        $this->assertSame($before, [User::count(), Role::count(), Role::find(1)->permissions()->count()]);
    }

    #[DataProvider('protectedRoutes')]
    public function test_having_the_exact_permission_of_the_route_is_enough(string $method, string $uri, string $permission): void
    {
        $client = $this->client();
        $client->role->permissions()->sync([Permission::where('name', $permission)->value('id')]);

        $response = $this->actingAs($client)->from('/dashboard')->{$method}($uri, self::VALID_DATA[$uri] ?? []);

        $response->assertSessionMissing('error')->assertSessionHasNoErrors();
        $this->assertContains($response->getStatusCode(), [200, 302]);
    }

    public function test_admin_has_every_permission_and_client_has_none(): void
    {
        foreach (Permission::pluck('name') as $permission) {
            $this->assertTrue(Gate::forUser($this->admin())->allows($permission), $permission);
            $this->assertFalse(Gate::forUser($this->client())->allows($permission), $permission);
        }

        $this->assertCount(8, Permission::all());
    }

    public function test_dashboard_only_requires_login(): void
    {
        $this->actingAs($this->client())
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard'));
    }

    public function test_a_user_whose_role_was_deleted_has_no_permission_and_the_system_does_not_break(): void
    {
        $role = Role::factory()->create(['name' => 'gerente', 'label' => 'Gerente']);
        $role->permissions()->sync(Permission::pluck('id')->all());
        $manager = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($manager)->get('/users')->assertOk();

        $role->delete();
        $manager = $manager->fresh();

        $this->assertFalse(Gate::forUser($manager)->allows('read_users'));
        $this->actingAs($manager)->from('/dashboard')->get('/users')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error');
        $this->actingAs($manager)->get('/dashboard')->assertOk();

        // The admin can still list and open that user (the role comes empty)
        $this->actingAs($this->admin())
            ->get('/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('users.data.2.role', null));
        $this->get('/users/'.$manager->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('user.role', null));
    }
}
