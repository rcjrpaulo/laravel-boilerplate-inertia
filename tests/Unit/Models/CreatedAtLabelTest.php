<?php

namespace Tests\Unit\Models;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CreatedAtLabelTest extends TestCase
{
    /**
     * @return array<string, array{class-string}>
     */
    public static function models(): array
    {
        return [
            'User' => [User::class],
            'Role' => [Role::class],
        ];
    }

    #[DataProvider('models')]
    public function test_data_de_criacao_e_formatada_no_padrao_brasileiro(string $model): void
    {
        $instance = new $model;
        $instance->created_at = Carbon::create(2026, 12, 24, 18, 5, 9);

        $this->assertSame('24/12/2026 18:05', $instance->created_at_label);
        $this->assertSame('24/12/2026 18:05', $instance->toArray()['created_at_label']);
    }

    #[DataProvider('models')]
    public function test_sem_data_de_criacao_o_rotulo_fica_vazio(string $model): void
    {
        $this->assertSame('', (new $model)->created_at_label);
    }
}
