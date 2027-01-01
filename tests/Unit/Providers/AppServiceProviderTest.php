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

    public function test_creates_a_gate_for_each_permission_in_the_database(): void
    {
        foreach (Permission::pluck('name') as $permission) {
            $this->assertTrue(Gate::has($permission), $permission);
        }

        $this->assertFalse(Gate::has('permissao_que_nao_existe'));
    }

    public function test_a_new_permission_becomes_a_gate_when_the_gates_are_registered(): void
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

    public function test_without_the_permissions_table_the_boot_creates_no_gates_and_does_not_break(): void
    {
        Permission::factory()->create(['name' => 'export_users']);
        Schema::shouldReceive('hasTable')->once()->with('permissions')->andReturn(false);

        $this->provider()->registerPermissionGates();

        $this->assertFalse(Gate::has('export_users'));
    }

    public function test_a_database_that_is_down_does_not_prevent_the_boot(): void
    {
        Permission::factory()->create(['name' => 'export_users']);
        Schema::shouldReceive('hasTable')->once()->andThrow(new RuntimeException('no connection'));

        $this->provider()->registerPermissionGates();

        $this->assertFalse(Gate::has('export_users'));
    }

    public function test_boot_sets_lazy_loading_pagination_and_date_language(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());
        $this->assertSame('pagination::tailwind', Paginator::$defaultView);
        $this->assertSame('pt_BR', Carbon::getLocale());
        $this->assertSame('pt_BR', $this->app->getLocale());
    }
}
