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
     * Roda o DatabaseSeeder (papéis, permissões e usuários admin/client) após as migrations.
     */
    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Os Gates de permissão são criados no boot da aplicação a partir da tabela
        // "permissions". Nos testes o banco só existe depois das migrations/seeds,
        // por isso registramos novamente aqui (mesma regra usada em produção).
        $this->app->getProvider(AppServiceProvider::class)->registerPermissionGates();
    }

    /**
     * Usuário com o papel "admin" (possui todas as permissões).
     */
    protected function admin(): User
    {
        return User::where('email', 'admin@admin.com')->firstOrFail();
    }

    /**
     * Usuário com o papel "client" (não possui nenhuma permissão).
     */
    protected function client(): User
    {
        return User::where('email', 'client@client.com')->firstOrFail();
    }
}
