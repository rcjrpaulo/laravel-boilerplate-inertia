<?php

namespace Tests;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * Runs the DatabaseSeeder (roles, permissions and admin/client users) after the migrations.
     */
    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // The permission Gates are created in the application boot from the
        // "permissions" table. In the tests the database only exists after the migrations/seeds,
        // so they are registered again here (same rule used in production).
        $this->app->getProvider(AppServiceProvider::class)->registerPermissionGates();
    }

    /**
     * User with the "admin" role (has every permission).
     */
    protected function admin(): User
    {
        return User::where('email', 'admin@admin.com')->firstOrFail();
    }

    /**
     * User with the "client" role (has no permission).
     */
    protected function client(): User
    {
        return User::where('email', 'client@client.com')->firstOrFail();
    }
}
