<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin());
    }

    public function test_listar_papeis(): void
    {
        $this->get(route('roles.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Role/Index')
                ->has('roles.data', 2)
                ->where('roles.data.0.name', 'admin')
                ->where('roles.data.1.label', 'Cliente')
            );
    }

    public function test_tela_de_criar_papel(): void
    {
        $this->get(route('roles.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Role/Create'));
    }

    public function test_criar_papel(): void
    {
        $response = $this->post(route('roles.store'), ['name' => 'editor', 'label' => 'Editor']);

        $role = Role::where('name', 'editor')->firstOrFail();

        $response->assertRedirect(route('roles.show', $role))
            ->assertSessionHas('success', 'Papel criado com sucesso !');
    }

    public function test_mostrar_papel(): void
    {
        $role = Role::where('name', 'client')->firstOrFail();

        $this->get(route('roles.show', $role))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Role/Show')
                ->where('role.id', $role->id)
                ->where('role.label', 'Cliente')
            );
    }

    public function test_tela_de_editar_papel_lista_permissoes_agrupadas(): void
    {
        $role = Role::where('name', 'admin')->firstOrFail();

        $this->get(route('roles.edit', $role))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Role/Edit')
                ->where('role.id', $role->id)
                ->where('role.array_permissions', Permission::pluck('id')->all())
                ->has('groupPermissions.Usuários', 4)
                ->has('groupPermissions.Grupos', 4)
            );
    }

    public function test_atualizar_papel(): void
    {
        $role = Role::where('name', 'client')->firstOrFail();

        $this->put(route('roles.update', $role), ['name' => 'customer', 'label' => 'Freguês'])
            ->assertRedirect(route('roles.edit', $role))
            ->assertSessionHas('success', 'Papel atualizado com sucesso !');

        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'customer', 'label' => 'Freguês']);
    }

    public function test_atualizar_permissoes_do_papel(): void
    {
        $role = Role::where('name', 'client')->firstOrFail();
        $permission = Permission::where('name', 'read_users')->firstOrFail();

        $this->from(route('roles.edit', $role))
            ->post(route('roles.update.permissions', $role), ['permissions' => [$permission->id]])
            ->assertRedirect(route('roles.edit', $role))
            ->assertSessionHas('success', 'Permissões do papel atualizadas com sucesso !');

        $this->assertSame([$permission->id], $role->permissions()->pluck('permissions.id')->all());
    }

    public function test_deletar_papel(): void
    {
        $role = Role::factory()->create();

        $this->delete(route('roles.destroy', $role))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('success', 'Papel deletado com sucesso !');

        $this->assertSoftDeleted('roles', ['id' => $role->id]);
    }
}
