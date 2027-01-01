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
        // Raises an error when a relation is accessed without eager loading (outside production)
        Model::preventLazyLoading(! $this->app->isProduction());

        Paginator::useTailwind();

        // Carbon date translation: the locale comes straight from config/app.php
        Carbon::setLocale($this->app->getLocale());

        $this->registerPermissionGates();
    }

    /**
     * Creates a Gate for each permission in the permissions table
     * (used by $this->authorize('permission_name') and @can).
     */
    public function registerPermissionGates(): void
    {
        try {
            if (! Schema::hasTable('permissions')) {
                return;
            }

            $permissions = Permission::pluck('name')->all();
        } catch (Throwable) {
            // Database not configured/reachable yet (e.g. composer install before the .env)
            return;
        }

        foreach ($permissions as $permission) {
            Gate::define($permission, function (User $user) use ($permission) {
                // A user without a role (e.g. deleted role) has no permission at all
                $userPermissions = $user->role?->permissions->pluck('name')->toArray() ?? [];

                return in_array($permission, $userPermissions);
            });
        }
    }
}
