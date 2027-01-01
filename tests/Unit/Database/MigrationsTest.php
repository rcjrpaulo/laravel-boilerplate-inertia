<?php

namespace Tests\Unit\Database;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationsTest extends TestCase
{
    public function test_rolling_back_the_migrations_removes_every_created_table(): void
    {
        config(['database.connections.rollback' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);

        Artisan::call('migrate', ['--database' => 'rollback', '--force' => true]);

        $tables = Schema::connection('rollback')->getTableListing(schemaQualified: false);
        foreach (['users', 'roles', 'permissions', 'permission_role', 'password_resets', 'failed_jobs', 'personal_access_tokens'] as $table) {
            $this->assertContains($table, $tables);
        }
        $this->assertTrue(Schema::connection('rollback')->hasColumn('personal_access_tokens', 'expires_at'));

        Artisan::call('migrate:rollback', ['--database' => 'rollback', '--force' => true]);

        $this->assertSame(['migrations'], Schema::connection('rollback')->getTableListing(schemaQualified: false));
    }
}
