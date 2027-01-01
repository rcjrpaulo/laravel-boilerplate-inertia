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
    public function test_creation_date_is_formatted_in_the_brazilian_format(string $model): void
    {
        $instance = new $model;
        $instance->created_at = Carbon::create(2026, 12, 24, 18, 5, 9);

        $this->assertSame('24/12/2026 18:05', $instance->created_at_label);
        $this->assertSame('24/12/2026 18:05', $instance->toArray()['created_at_label']);
    }

    #[DataProvider('models')]
    public function test_without_a_creation_date_the_label_is_empty(string $model): void
    {
        $this->assertSame('', (new $model)->created_at_label);
    }
}
