<?php

namespace Tests\Feature\Web;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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

    /*
     * Regras de negócio e validações
     * */

    public function test_tela_de_criar_usuario_lista_os_papeis(): void
    {
        $this->get(route('users.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Create')
                ->has('roles', 2)
                ->where('roles.0', ['id' => 1, 'label' => 'Administrador', 'created_at_label' => ''])
            );
    }

    public function test_tela_de_editar_usuario_traz_usuario_e_papeis(): void
    {
        $this->get(route('users.edit', $this->client()))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Edit')
                ->where('user.email', 'client@client.com')
                ->where('user.role.name', 'client')
                ->where('user.photo_url', null)
                ->missing('user.password')
                ->has('roles', 2)
            );
    }

    public function test_criar_usuario_guarda_a_senha_criptografada_e_avisa_o_sucesso(): void
    {
        $response = $this->post(route('users.store'), [
            'name' => 'Maria',
            'email' => 'maria@teste.com',
            'role_id' => 2,
            'password' => 'segredo',
        ]);

        $user = User::where('email', 'maria@teste.com')->firstOrFail();

        $response->assertRedirect(route('users.show', $user))
            ->assertSessionHas('success', 'Usuário criado com sucesso !');

        $this->assertSame(2, $user->role_id);
        $this->assertNull($user->photo);
        $this->assertNotSame('segredo', $user->password);
        $this->assertTrue(Hash::check('segredo', $user->password));
    }

    public function test_criar_usuario_exige_nome_email_papel_e_senha(): void
    {
        $this->post(route('users.store'), [])
            ->assertSessionHasErrors(['name', 'email', 'role_id', 'password'])
            ->assertSessionDoesntHaveErrors(['photo']);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_criar_usuario_so_aceita_arquivo_como_foto(): void
    {
        $this->post(route('users.store'), [
            'name' => 'Maria',
            'email' => 'maria@teste.com',
            'role_id' => 2,
            'password' => 'segredo',
            'photo' => 'isto-nao-e-um-arquivo',
        ])->assertSessionHasErrors(['photo']);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_criar_usuario_com_foto_salva_o_arquivo_na_pasta_do_usuario(): void
    {
        Storage::fake('public');

        $this->post(route('users.store'), [
            'name' => 'Maria',
            'email' => 'maria@teste.com',
            'role_id' => 2,
            'password' => 'segredo',
            'photo' => UploadedFile::fake()->create('foto.png', 10, 'image/png'),
        ])->assertSessionHas('success');

        $user = User::where('email', 'maria@teste.com')->firstOrFail();

        $this->assertStringStartsWith("files/user/{$user->id}/", $user->photo);
        Storage::disk('public')->assertExists($user->photo);
        $this->assertSame(Storage::disk('public')->url($user->photo), $user->photo_url);

        $this->get(route('users.show', $user))
            ->assertInertia(fn (Assert $page) => $page->where('user.photo_url', $user->photo_url));
    }

    public function test_criar_usuario_com_email_repetido_volta_com_mensagem_de_erro(): void
    {
        $this->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Outro Admin',
                'email' => 'admin@admin.com',
                'role_id' => 1,
                'password' => 'segredo',
            ])
            ->assertRedirect(route('users.create'))
            ->assertSessionHas('error', 'Oops ! Houve um problema ao tentar criar usuário');

        $this->assertDatabaseCount('users', 2);
    }

    public function test_atualizar_usuario_avisa_o_sucesso_e_volta_para_a_edicao(): void
    {
        $user = $this->client();

        $this->put(route('users.update', $user), ['name' => 'Cliente Novo', 'email' => 'novo@client.com', 'role_id' => 1])
            ->assertRedirect(route('users.edit', $user))
            ->assertSessionHas('success', 'Usuário atualizado com sucesso !');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Cliente Novo', 'email' => 'novo@client.com', 'role_id' => 1]);
    }

    public function test_atualizar_sem_senha_mantem_a_senha_atual(): void
    {
        $user = $this->client();

        $this->put(route('users.update', $user), ['name' => 'Cliente', 'email' => 'client@client.com', 'role_id' => 2, 'password' => null]);
        $this->assertTrue(Hash::check('client', $user->fresh()->password));

        $this->put(route('users.update', $user), ['name' => 'Cliente', 'email' => 'client@client.com', 'role_id' => 2, 'password' => '']);
        $this->assertTrue(Hash::check('client', $user->fresh()->password));
    }

    public function test_atualizar_com_senha_troca_a_senha(): void
    {
        $user = $this->client();

        $this->put(route('users.update', $user), ['name' => 'Cliente', 'email' => 'client@client.com', 'role_id' => 2, 'password' => 'nova-senha']);

        $this->assertTrue(Hash::check('nova-senha', $user->fresh()->password));
    }

    public function test_atualizar_com_foto_nova_troca_o_arquivo_e_apaga_o_antigo(): void
    {
        Storage::fake('public');
        $user = $this->client();

        $this->put(route('users.update', $user), ['photo' => UploadedFile::fake()->create('primeira.png', 10, 'image/png')])
            ->assertSessionHas('success');
        $first = $user->fresh()->photo;
        Storage::disk('public')->assertExists($first);

        $this->put(route('users.update', $user), ['photo' => UploadedFile::fake()->create('segunda.png', 10, 'image/png')]);
        $second = $user->fresh()->photo;

        $this->assertNotSame($first, $second);
        $this->assertStringStartsWith("files/user/{$user->id}/", $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
        // Enviar só a foto (modal "Atualizar Foto de Perfil") não mexe nos outros dados
        $this->assertSame('Usuário Cliente', $user->fresh()->name);
    }

    public function test_atualizar_sem_enviar_foto_mantem_a_foto_atual(): void
    {
        Storage::fake('public');
        $user = $this->client();

        $this->put(route('users.update', $user), ['photo' => UploadedFile::fake()->create('foto.png', 10, 'image/png')]);
        $photo = $user->fresh()->photo;

        // A tela de edição manda photo vazio quando nenhuma foto nova é escolhida
        $this->put(route('users.update', $user), ['name' => 'Outro Nome', 'email' => 'client@client.com', 'role_id' => 2, 'photo' => null])
            ->assertSessionHas('success');

        $this->assertSame($photo, $user->fresh()->photo);
        $this->assertSame('Outro Nome', $user->fresh()->name);
        Storage::disk('public')->assertExists($photo);
    }

    public function test_deletar_usuario_apaga_a_foto_e_avisa_o_sucesso(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->put(route('users.update', $user), ['photo' => UploadedFile::fake()->create('foto.png', 10, 'image/png')]);
        $photo = $user->fresh()->photo;

        $this->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'Usuário deletado com sucesso !');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        Storage::disk('public')->assertMissing($photo);
    }

    public function test_ninguem_deleta_o_proprio_usuario_nem_por_requisicao_direta(): void
    {
        $eu = User::findOrFail(auth()->id());

        $this->from(route('users.index'))
            ->delete(route('users.destroy', $eu))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error', 'Você não pode deletar o próprio usuário.')
            ->assertSessionMissing('success');

        $this->assertDatabaseHas('users', ['id' => $eu->id]);
        $this->assertAuthenticatedAs($eu);
    }

    public function test_lista_filtra_por_nome_e_mantem_o_filtro_na_paginacao(): void
    {
        User::factory()->create(['name' => 'Fulano de Tal']);

        $this->get(route('users.index', ['name' => 'Fulano']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.name', 'Fulano de Tal')
                ->where('users.total', 1)
            );

        $this->get(route('users.index', ['name' => 'Usuário', 'items_per_page' => 1]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.per_page', 1)
                ->where('users.total', 2)
                ->where('users.next_page_url', fn (string $url) => str_contains($url, 'name=Usu') && str_contains($url, 'items_per_page=1') && str_contains($url, 'page=2'))
            );
    }

    public function test_lista_tem_20_itens_por_pagina_por_padrao(): void
    {
        User::factory()->count(21)->create();

        $this->get(route('users.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 20)
                ->where('users.per_page', 20)
                ->where('users.total', 23)
                ->where('users.last_page', 2)
            );
    }

    public function test_lista_sem_paginacao_devolve_todos_os_usuarios(): void
    {
        User::factory()->count(21)->create();

        $this->get(route('users.index', ['pagination' => 0]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('users', 23)
                ->where('users.0.role.name', 'admin')
            );
    }

    public function test_usuario_que_nao_existe_volta_com_mensagem_de_erro(): void
    {
        $this->from(route('users.index'))
            ->get('/users/999')
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error', 'Houve um erro inesperado');
    }

    public function test_atualizar_sem_senha_salva_os_outros_dados(): void
    {
        $user = $this->client();

        $this->put(route('users.update', $user), ['name' => 'Outro Nome', 'email' => 'client@client.com', 'role_id' => 2, 'password' => ''])
            ->assertSessionHas('success');

        $this->assertSame('Outro Nome', $user->fresh()->name);
    }
}
