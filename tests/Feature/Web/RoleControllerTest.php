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

    public function test_list_roles(): void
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

    public function test_create_role_screen(): void
    {
        $this->get(route('roles.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Role/Create'));
    }

    public function test_create_role(): void
    {
        $response = $this->post(route('roles.store'), ['name' => 'editor', 'label' => 'Editor']);

        $role = Role::where('name', 'editor')->firstOrFail();

        $response->assertRedirect(route('roles.show', $role))
            ->assertSessionHas('success', 'Papel criado com sucesso !');
    }

    public function test_show_role(): void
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

    public function test_edit_role_screen_lists_grouped_permissions(): void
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

    public function test_update_role(): void
    {
        $role = Role::where('name', 'client')->firstOrFail();

        $this->put(route('roles.update', $role), ['name' => 'customer', 'label' => 'Freguês'])
            ->assertRedirect(route('roles.edit', $role))
            ->assertSessionHas('success', 'Papel atualizado com sucesso !');

        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'customer', 'label' => 'Freguês']);
    }

    public function test_update_role_permissions(): void
    {
        $role = Role::where('name', 'client')->firstOrFail();
        $permission = Permission::where('name', 'read_users')->firstOrFail();

        $this->from(route('roles.edit', $role))
            ->post(route('roles.update.permissions', $role), ['permissions' => [$permission->id]])
            ->assertRedirect(route('roles.edit', $role))
            ->assertSessionHas('success', 'Permissões do papel atualizadas com sucesso !');

        $this->assertSame([$permission->id], $role->permissions()->pluck('permissions.id')->all());
    }

    public function test_delete_role(): void
    {
        $role = Role::factory()->create();

        $this->delete(route('roles.destroy', $role))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('success', 'Papel deletado com sucesso !');

        $this->assertSoftDeleted('roles', ['id' => $role->id]);
    }

    public function test_creating_a_role_requires_name_and_label_as_text(): void
    {
        $this->post(route('roles.store'), [])->assertSessionHasErrors(['name', 'label']);
        $this->post(route('roles.store'), ['name' => ['a'], 'label' => ['b']])->assertSessionHasErrors(['name', 'label']);

        $this->assertDatabaseCount('roles', 2);
    }

    public function test_updating_a_role_only_accepts_text(): void
    {
        $role = Role::where('name', 'client')->firstOrFail();

        $this->put(route('roles.update', $role), ['name' => ['a'], 'label' => ['b']])
            ->assertSessionHasErrors(['name', 'label']);

        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'client', 'label' => 'Cliente']);
    }

    public function test_updating_only_the_label_keeps_the_name(): void
    {
        $role = Role::where('name', 'client')->firstOrFail();

        $this->put(route('roles.update', $role), ['label' => 'Freguês'])->assertSessionHas('success');

        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'client', 'label' => 'Freguês']);
    }

    public function test_updating_permissions_with_nothing_checked_removes_all(): void
    {
        $role = Role::where('name', 'admin')->firstOrFail();
        $this->assertSame(8, $role->permissions()->count());

        $this->from(route('roles.edit', $role))
            ->post(route('roles.update.permissions', $role), [])
            ->assertRedirect(route('roles.edit', $role));

        $this->assertSame(0, $role->permissions()->count());
    }

    public function test_new_permissions_start_to_apply_to_the_users_of_the_role(): void
    {
        $role = Role::where('name', 'client')->firstOrFail();

        $this->post(route('roles.update.permissions', $role), [
            'permissions' => [Permission::where('name', 'read_users')->value('id')],
        ]);

        $this->actingAs($this->client());

        $this->get(route('users.index'))->assertOk();
        $this->from('/dashboard')->get(route('users.create'))->assertRedirect('/dashboard');
    }

    public function test_deleting_a_role_removes_the_permissions_linked_to_it(): void
    {
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::pluck('id')->all());

        $this->delete(route('roles.destroy', $role))->assertSessionHas('success');

        $this->assertSoftDeleted('roles', ['id' => $role->id]);
        $this->assertDatabaseMissing('permission_role', ['role_id' => $role->id]);
        $this->assertDatabaseCount('permissions', 8);
    }

    public function test_a_deleted_role_leaves_the_list_and_no_longer_opens(): void
    {
        $role = Role::factory()->create(['label' => 'Temporário']);
        $this->delete(route('roles.destroy', $role));

        $this->get(route('roles.index'))
            ->assertInertia(fn (Assert $page) => $page->has('roles.data', 2));

        $this->from(route('roles.index'))
            ->get(route('roles.show', $role->id))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('error');
    }

    public function test_list_filters_by_label(): void
    {
        $this->get(route('roles.index', ['label' => 'Clien']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('roles.data', 1)
                ->where('roles.data.0.name', 'client')
            );
    }

    public function test_list_is_paginated_and_can_come_without_pagination(): void
    {
        Role::factory()->count(3)->create();

        $this->get(route('roles.index', ['items_per_page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('roles.data', 2)
                ->where('roles.total', 5)
                ->where('roles.last_page', 3)
            );

        $this->get(route('roles.index', ['pagination' => 0]))
            ->assertInertia(fn (Assert $page) => $page->has('roles', 5));
    }
}
