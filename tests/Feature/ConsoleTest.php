<?php

namespace Tests\Feature;

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ConsoleTest extends TestCase
{
    public function test_inspire_command_shows_a_quote(): void
    {
        $this->assertSame(0, Artisan::call('inspire'));

        $output = trim(Artisan::output());

        $this->assertNotSame('', $output);
        $this->assertTrue(
            Inspiring::quotes()->contains(fn (string $quote) => str_contains($output, explode(' - ', $quote)[0])),
            'A frase exibida deve vir da lista do framework: '.$output
        );
    }
}
