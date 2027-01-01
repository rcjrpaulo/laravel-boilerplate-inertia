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

    public function test_create_user(): void
    {
        $this->assertDatabaseCount('users', 2);

        $data = [
            'name' => 'test',
            'email' => 'test@test.com',
            'role_id' => Role::first()->id,
            'photo' => null,
            'password' => 'test',
        ];

        $this->post(route('users.store'), $data)
            ->assertStatus(302);

        $this->assertDatabaseHas('users', ['name' => 'test']);
        $this->assertDatabaseCount('users', 3);
    }

    /*
     * READ - List
     * */

    public function test_list_users(): void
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

    public function test_show_user(): void
    {
        $user = User::factory()->create();

        $this->get(route('users.show', $user))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Show')
                ->where('user.id', $user->id)
                ->where('user.role.id', $user->role_id)
            );
    }

    /*
     * UPDATE
     * */

    public function test_update_user(): void
    {
        $user = User::factory()->create(['name' => 'old name']);

        $this->assertDatabaseHas('users', ['name' => 'old name']);

        $data = [
            'name' => 'new name',
            'email' => 'mail@mail.com',
            'role_id' => '1',
            'photo' => null,
        ];

        $this->put(route('users.update', $user), $data)
            ->assertStatus(302);

        $this->assertDatabaseHas('users', ['name' => 'new name']);
        $this->assertDatabaseMissing('users', ['name' => 'old name']);
    }

    /*
     * DELETE
     * */

    public function test_delete_user(): void
    {
        $user = User::factory()->create();

        $this->assertDatabaseHas('users', ['name' => $user->name]);

        $this->delete(route('users.destroy', $user))
            ->assertStatus(302);

        $this->assertDatabaseMissing('users', ['name' => $user->name]);
    }

    /*
     * Business rules and validations
     * */

    public function test_create_user_screen_lists_the_roles(): void
    {
        $this->get(route('users.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Create')
                ->has('roles', 2)
                ->where('roles.0', ['id' => 1, 'label' => 'Administrador', 'created_at_label' => ''])
            );
    }

    public function test_edit_user_screen_brings_user_and_roles(): void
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

    public function test_creating_a_user_stores_the_hashed_password_and_notifies_success(): void
    {
        $response = $this->post(route('users.store'), [
            'name' => 'Maria',
            'email' => 'maria@test.com',
            'role_id' => 2,
            'password' => 'secret',
        ]);

        $user = User::where('email', 'maria@test.com')->firstOrFail();

        $response->assertRedirect(route('users.show', $user))
            ->assertSessionHas('success', 'Usuário criado com sucesso !');

        $this->assertSame(2, $user->role_id);
        $this->assertNull($user->photo);
        $this->assertNotSame('secret', $user->password);
        $this->assertTrue(Hash::check('secret', $user->password));
    }

    public function test_creating_a_user_requires_name_email_role_and_password(): void
    {
        $this->post(route('users.store'), [])
            ->assertSessionHasErrors(['name', 'email', 'role_id', 'password'])
            ->assertSessionDoesntHaveErrors(['photo']);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_creating_a_user_only_accepts_a_file_as_photo(): void
    {
        $this->post(route('users.store'), [
            'name' => 'Maria',
            'email' => 'maria@test.com',
            'role_id' => 2,
            'password' => 'secret',
            'photo' => 'isto-nao-e-um-arquivo',
        ])->assertSessionHasErrors(['photo']);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_creating_a_user_with_a_photo_saves_the_file_in_the_user_folder(): void
    {
        Storage::fake('public');

        $this->post(route('users.store'), [
            'name' => 'Maria',
            'email' => 'maria@test.com',
            'role_id' => 2,
            'password' => 'secret',
            'photo' => UploadedFile::fake()->create('photo.png', 10, 'image/png'),
        ])->assertSessionHas('success');

        $user = User::where('email', 'maria@test.com')->firstOrFail();

        $this->assertStringStartsWith("files/user/{$user->id}/", $user->photo);
        Storage::disk('public')->assertExists($user->photo);
        $this->assertSame(Storage::disk('public')->url($user->photo), $user->photo_url);

        $this->get(route('users.show', $user))
            ->assertInertia(fn (Assert $page) => $page->where('user.photo_url', $user->photo_url));
    }

    public function test_creating_a_user_with_a_repeated_email_goes_back_with_an_error_message(): void
    {
        $this->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Outro Admin',
                'email' => 'admin@admin.com',
                'role_id' => 1,
                'password' => 'secret',
            ])
            ->assertRedirect(route('users.create'))
            ->assertSessionHas('error', 'Oops ! Houve um problema ao tentar criar usuário');

        $this->assertDatabaseCount('users', 2);
    }

    public function test_updating_a_user_notifies_success_and_goes_back_to_the_edit_screen(): void
    {
        $user = $this->client();

        $this->put(route('users.update', $user), ['name' => 'New Client', 'email' => 'new@client.com', 'role_id' => 1])
            ->assertRedirect(route('users.edit', $user))
            ->assertSessionHas('success', 'Usuário atualizado com sucesso !');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'New Client', 'email' => 'new@client.com', 'role_id' => 1]);
    }

    public function test_updating_without_a_password_keeps_the_current_password(): void
    {
        $user = $this->client();

        $this->put(route('users.update', $user), ['name' => 'Cliente', 'email' => 'client@client.com', 'role_id' => 2, 'password' => null]);
        $this->assertTrue(Hash::check('client', $user->fresh()->password));

        $this->put(route('users.update', $user), ['name' => 'Cliente', 'email' => 'client@client.com', 'role_id' => 2, 'password' => '']);
        $this->assertTrue(Hash::check('client', $user->fresh()->password));
    }

    public function test_updating_with_a_password_changes_the_password(): void
    {
        $user = $this->client();

        $this->put(route('users.update', $user), ['name' => 'Cliente', 'email' => 'client@client.com', 'role_id' => 2, 'password' => 'new-password']);

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_updating_with_a_new_photo_replaces_the_file_and_deletes_the_old_one(): void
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
        // Sending only the photo (modal "Atualizar Foto de Perfil") does not touch the other data
        $this->assertSame('Usuário Cliente', $user->fresh()->name);
    }

    public function test_updating_without_sending_a_photo_keeps_the_current_photo(): void
    {
        Storage::fake('public');
        $user = $this->client();

        $this->put(route('users.update', $user), ['photo' => UploadedFile::fake()->create('photo.png', 10, 'image/png')]);
        $photo = $user->fresh()->photo;

        // The edit screen sends an empty photo when no new photo is chosen
        $this->put(route('users.update', $user), ['name' => 'Other Name', 'email' => 'client@client.com', 'role_id' => 2, 'photo' => null])
            ->assertSessionHas('success');

        $this->assertSame($photo, $user->fresh()->photo);
        $this->assertSame('Other Name', $user->fresh()->name);
        Storage::disk('public')->assertExists($photo);
    }

    public function test_deleting_a_user_deletes_the_photo_and_notifies_success(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->put(route('users.update', $user), ['photo' => UploadedFile::fake()->create('photo.png', 10, 'image/png')]);
        $photo = $user->fresh()->photo;

        $this->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'Usuário deletado com sucesso !');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        Storage::disk('public')->assertMissing($photo);
    }

    public function test_nobody_deletes_their_own_user_even_through_a_direct_request(): void
    {
        $me = User::findOrFail(auth()->id());

        $this->from(route('users.index'))
            ->delete(route('users.destroy', $me))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error', 'Você não pode deletar o próprio usuário.')
            ->assertSessionMissing('success');

        $this->assertDatabaseHas('users', ['id' => $me->id]);
        $this->assertAuthenticatedAs($me);
    }

    public function test_list_filters_by_name_and_keeps_the_filter_in_the_pagination(): void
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

    public function test_list_has_20_items_per_page_by_default(): void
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

    public function test_list_without_pagination_returns_every_user(): void
    {
        User::factory()->count(21)->create();

        $this->get(route('users.index', ['pagination' => 0]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('users', 23)
                ->where('users.0.role.name', 'admin')
            );
    }

    public function test_a_user_that_does_not_exist_goes_back_with_an_error_message(): void
    {
        $this->from(route('users.index'))
            ->get('/users/999')
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error', 'Houve um erro inesperado');
    }

    public function test_updating_without_a_password_saves_the_other_data(): void
    {
        $user = $this->client();

        $this->put(route('users.update', $user), ['name' => 'Other Name', 'email' => 'client@client.com', 'role_id' => 2, 'password' => ''])
            ->assertSessionHas('success');

        $this->assertSame('Other Name', $user->fresh()->name);
    }
}
