<?php

namespace Tests\Feature\Web;

use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin());
    }

    /*
     * CREATE
     * */

    public function test_criar_usuario(): void
    {
        $this->assertDatabaseCount('users', 2);

        $dados = [
            'name' => 'teste',
            'email' => 'teste@teste.com',
            'role_id' => Role::first()->id,
            'photo' => null,
            'password' => 'teste',
        ];

        $this->post(route('users.store'), $dados)
            ->assertStatus(302);

        $this->assertDatabaseHas('users', ['name' => 'teste']);
        $this->assertDatabaseCount('users', 3);
    }

    /*
     * READ - List
     * */

    public function test_listar_usuarios(): void
    {
        $this->get(route('users.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Index')
                ->has('users.data', 2)
                ->where('users.data.0.email', 'admin@admin.com')
                ->where('users.data.0.role.label', 'Administrador')
            );
    }

    /*
     * READ - Show
     * */

    public function test_mostrar_usuario(): void
    {
        $usuario = User::factory()->create();

        $this->get(route('users.show', $usuario))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Show')
                ->where('user.id', $usuario->id)
                ->where('user.role.id', $usuario->role_id)
            );
    }

    /*
     * UPDATE
     * */

    public function test_atualizar_usuario(): void
    {
        $usuario = User::factory()->create(['name' => 'old name']);

        $this->assertDatabaseHas('users', ['name' => 'old name']);

        $dados = [
            'name' => 'new name',
            'email' => 'mail@mail.com',
            'role_id' => '1',
            'photo' => null,
        ];

        $this->put(route('users.update', $usuario), $dados)
            ->assertStatus(302);

        $this->assertDatabaseHas('users', ['name' => 'new name']);
        $this->assertDatabaseMissing('users', ['name' => 'old name']);
    }

    /*
     * DELETE
     * */

    public function test_deletar_usuario(): void
    {
        $usuario = User::factory()->create();

        $this->assertDatabaseHas('users', ['name' => $usuario->name]);

        $this->delete(route('users.destroy', $usuario))
            ->assertStatus(302);

        $this->assertDatabaseMissing('users', ['name' => $usuario->name]);
    }
}
