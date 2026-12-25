<?php

namespace Tests\Unit\Providers;

use App\Models\Permission;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class AppServiceProviderTest extends TestCase
{
    private function provider(): AppServiceProvider
    {
        return $this->app->getProvider(AppServiceProvider::class);
    }

    public function test_cria_um_gate_para_cada_permissao_do_banco(): void
    {
        foreach (Permission::pluck('name') as $permission) {
            $this->assertTrue(Gate::has($permission), $permission);
        }

        $this->assertFalse(Gate::has('permissao_que_nao_existe'));
    }

    public function test_permissao_nova_vira_gate_quando_os_gates_sao_registrados(): void
    {
        $permission = Permission::factory()->create(['name' => 'export_users']);
        $this->assertFalse(Gate::has('export_users'));

        $this->provider()->registerPermissionGates();

        $this->assertTrue(Gate::has('export_users'));
        $this->assertFalse(Gate::forUser($this->admin())->allows('export_users'));

        $this->admin()->role->permissions()->attach($permission);

        $this->assertTrue(Gate::forUser($this->admin())->allows('export_users'));
        $this->assertFalse(Gate::forUser($this->client())->allows('export_users'));
    }

    public function test_sem_a_tabela_de_permissoes_o_boot_nao_cria_gates_nem_quebra(): void
    {
        Permission::factory()->create(['name' => 'export_users']);
        Schema::shouldReceive('hasTable')->once()->with('permissions')->andReturn(false);

        $this->provider()->registerPermissionGates();

        $this->assertFalse(Gate::has('export_users'));
    }

    public function test_banco_fora_do_ar_nao_impede_o_boot(): void
    {
        Permission::factory()->create(['name' => 'export_users']);
        Schema::shouldReceive('hasTable')->once()->andThrow(new RuntimeException('sem conexão'));

        $this->provider()->registerPermissionGates();

        $this->assertFalse(Gate::has('export_users'));
    }

    public function test_boot_configura_lazy_loading_paginacao_e_idioma_das_datas(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());
        $this->assertSame('pagination::bootstrap-4', Paginator::$defaultView);
        $this->assertSame('pt_BR', Carbon::getLocale());
        $this->assertSame('pt_BR', $this->app->getLocale());
    }
}
