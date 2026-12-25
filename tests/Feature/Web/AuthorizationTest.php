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
     * Cada rota protegida e a permissão que ela exige.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function protectedRoutes(): array
    {
        return [
            'listar usuários' => ['get', '/users', 'read_users'],
            'tela criar usuário' => ['get', '/users/create', 'create_users'],
            'criar usuário' => ['post', '/users', 'create_users'],
            'ver usuário' => ['get', '/users/1', 'read_users'],
            'tela editar usuário' => ['get', '/users/1/edit', 'update_users'],
            'atualizar usuário' => ['put', '/users/1', 'update_users'],
            'deletar usuário' => ['delete', '/users/1', 'delete_users'],
            'listar papéis' => ['get', '/roles', 'read_roles'],
            'tela criar papel' => ['get', '/roles/create', 'create_roles'],
            'criar papel' => ['post', '/roles', 'create_roles'],
            'ver papel' => ['get', '/roles/1', 'read_roles'],
            'tela editar papel' => ['get', '/roles/1/edit', 'update_roles'],
            'atualizar papel' => ['put', '/roles/1', 'update_roles'],
            'deletar papel' => ['delete', '/roles/2', 'delete_roles'],
            'atualizar permissões do papel' => ['post', '/roles/update-permissions/2', 'update_roles'],
        ];
    }

    private const VALID_DATA = [
        '/users' => ['name' => 'Novo', 'email' => 'novo@teste.com', 'role_id' => 2, 'password' => 'segredo'],
        '/users/1' => ['name' => 'Admin'],
        '/roles' => ['name' => 'editor', 'label' => 'Editor'],
        '/roles/1' => ['label' => 'Administrador'],
    ];

    #[DataProvider('protectedRoutes')]
    public function test_visitante_e_mandado_para_o_login(string $method, string $uri, string $permission): void
    {
        $this->{$method}($uri, self::VALID_DATA[$uri] ?? [])->assertRedirect('/login');
    }

    #[DataProvider('protectedRoutes')]
    public function test_usuario_sem_a_permissao_e_barrado(string $method, string $uri, string $permission): void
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
    public function test_basta_ter_a_permissao_exata_da_rota(string $method, string $uri, string $permission): void
    {
        $client = $this->client();
        $client->role->permissions()->sync([Permission::where('name', $permission)->value('id')]);

        $response = $this->actingAs($client)->from('/dashboard')->{$method}($uri, self::VALID_DATA[$uri] ?? []);

        $response->assertSessionMissing('error')->assertSessionHasNoErrors();
        $this->assertContains($response->getStatusCode(), [200, 302]);
    }

    public function test_admin_tem_todas_as_permissoes_e_cliente_nenhuma(): void
    {
        foreach (Permission::pluck('name') as $permission) {
            $this->assertTrue(Gate::forUser($this->admin())->allows($permission), $permission);
            $this->assertFalse(Gate::forUser($this->client())->allows($permission), $permission);
        }

        $this->assertCount(8, Permission::all());
    }

    public function test_dashboard_so_exige_login(): void
    {
        $this->actingAs($this->client())
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard'));
    }

    public function test_usuario_cujo_papel_foi_deletado_fica_sem_permissao_e_o_sistema_nao_quebra(): void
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

        // O admin continua conseguindo listar e abrir esse usuário (papel vem vazio)
        $this->actingAs($this->admin())
            ->get('/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('users.data.2.role', null));
        $this->get('/users/'.$manager->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('user.role', null));
    }
}
