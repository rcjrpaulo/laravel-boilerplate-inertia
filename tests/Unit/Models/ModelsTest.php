<?php

namespace Tests\Unit\Models;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    public function test_papel_padrao_e_o_cliente(): void
    {
        $this->assertSame('client', Role::DEFAULT_NAME);
        $this->assertSame(Role::where('name', 'client')->value('id'), Role::defaultId());
    }

    public function test_sem_o_papel_cliente_no_banco_o_papel_padrao_e_nulo(): void
    {
        Role::where('name', 'client')->update(['name' => 'customer']);

        $this->assertNull(Role::defaultId());
    }

    public function test_filtros_de_papel_por_nome_e_por_label(): void
    {
        $this->assertSame(['admin'], Role::filterByName('adm')->pluck('name')->all());
        $this->assertSame(['client'], Role::filterByLabel('lient')->pluck('name')->all());
        $this->assertSame([], Role::filterByName('nao-existe')->pluck('name')->all());

        // Filtro vazio não filtra nada
        $this->assertCount(2, Role::filterByName(null)->get());
        $this->assertCount(2, Role::filterByLabel('')->get());
    }

    public function test_filtro_de_usuario_por_nome(): void
    {
        $this->assertSame(['client@client.com'], User::filterByName('Cliente')->pluck('email')->all());
        $this->assertCount(2, User::filterByName('Usuário')->get());
        $this->assertCount(2, User::filterByName(null)->get());
    }

    public function test_relacionamentos_entre_usuario_papel_e_permissao(): void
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

    public function test_usuario_nao_expoe_senha_nem_token_de_lembranca(): void
    {
        $data = $this->admin()->toArray();

        $this->assertArrayNotHasKey('password', $data);
        $this->assertArrayNotHasKey('remember_token', $data);
        $this->assertArrayHasKey('created_at_label', $data);
        $this->assertArrayHasKey('photo_url', $data);
    }

    public function test_endereco_da_foto_aponta_para_o_disco_publico(): void
    {
        Storage::fake('public');

        $user = new User(['photo' => 'files/user/7/foto.png']);

        $this->assertSame(Storage::disk('public')->url('files/user/7/foto.png'), $user->photo_url);
        $this->assertStringEndsWith('/storage/files/user/7/foto.png', (new User(['photo' => 'files/user/7/foto.png']))->photo_url);
        $this->assertNull((new User)->photo_url);
        $this->assertNull((new User(['photo' => '']))->photo_url);
    }
}
