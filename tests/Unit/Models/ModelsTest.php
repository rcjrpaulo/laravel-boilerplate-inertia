<?php

namespace Tests\Unit\Models;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    public function test_default_role_is_client(): void
    {
        $this->assertSame('client', Role::DEFAULT_NAME);
        $this->assertSame(Role::where('name', 'client')->value('id'), Role::defaultId());
    }

    public function test_without_the_client_role_in_the_database_the_default_role_is_null(): void
    {
        Role::where('name', 'client')->update(['name' => 'customer']);

        $this->assertNull(Role::defaultId());
    }

    public function test_filter_roles_by_name_and_by_label(): void
    {
        $this->assertSame(['admin'], Role::filterByName('adm')->pluck('name')->all());
        $this->assertSame(['client'], Role::filterByLabel('lient')->pluck('name')->all());
        $this->assertSame([], Role::filterByName('does-not-exist')->pluck('name')->all());

        // An empty filter filters nothing
        $this->assertCount(2, Role::filterByName(null)->get());
        $this->assertCount(2, Role::filterByLabel('')->get());
    }

    public function test_filter_users_by_name(): void
    {
        $this->assertSame(['client@client.com'], User::filterByName('Cliente')->pluck('email')->all());
        $this->assertCount(2, User::filterByName('Usuário')->get());
        $this->assertCount(2, User::filterByName(null)->get());
    }

    public function test_relations_between_user_role_and_permission(): void
    {
        $admin = $this->admin();
        $role = $admin->role;

        $this->assertSame('admin', $role->name);
        $this->assertTrue($role->users->contains($admin));
        $this->assertCount(8, $role->permissions);
        $this->assertCount(0, $this->client()->role->permissions);

        $permission = Permission::where('name', 'read_users')->firstOrFail();
        $this->assertSame(['admin'], $permission->roles->pluck('name')->all());
    }

    public function test_user_does_not_expose_the_password_or_the_remember_token(): void
    {
        $data = $this->admin()->toArray();

        $this->assertArrayNotHasKey('password', $data);
        $this->assertArrayNotHasKey('remember_token', $data);
        $this->assertArrayHasKey('created_at_label', $data);
        $this->assertArrayHasKey('photo_url', $data);
    }

    public function test_photo_address_points_to_the_public_disk(): void
    {
        Storage::fake('public');

        $user = new User(['photo' => 'files/user/7/photo.png']);

        $this->assertSame(Storage::disk('public')->url('files/user/7/photo.png'), $user->photo_url);
        $this->assertStringEndsWith('/storage/files/user/7/photo.png', (new User(['photo' => 'files/user/7/photo.png']))->photo_url);
        $this->assertNull((new User)->photo_url);
        $this->assertNull((new User(['photo' => '']))->photo_url);
    }
}
