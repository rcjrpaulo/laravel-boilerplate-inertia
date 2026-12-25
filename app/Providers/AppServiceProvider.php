<?php

namespace App\Providers;

use App\Models\Permission;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Gera erro ao acessar relacionamento sem eager loading (fora de produção)
        Model::preventLazyLoading(! $this->app->isProduction());

        Paginator::useBootstrap();

        // Tradução de data Carbon - Está obtendo direto de config/app.php
        Carbon::setLocale($this->app->getLocale());

        $this->registerPermissionGates();
    }

    /**
     * Cria um Gate para cada permissão da tabela permissions
     * (usado por $this->authorize('nome_da_permissao') e @can).
     */
    public function registerPermissionGates(): void
    {
        try {
            if (! Schema::hasTable('permissions')) {
                return;
            }

            $permissions = Permission::get(['name'])->pluck('name')->toArray();
        } catch (Throwable) {
            // Banco ainda não configurado/acessível (ex.: composer install antes do .env)
            return;
        }

        foreach ($permissions as $permission) {
            Gate::define($permission, function (User $user) use ($permission) {
                // Usuário sem papel (ex.: papel deletado) não tem nenhuma permissão
                $userPermissions = $user->role?->permissions->pluck('name')->toArray() ?? [];

                return in_array($permission, $userPermissions);
            });
        }
    }
}
