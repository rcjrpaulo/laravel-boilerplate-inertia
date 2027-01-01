<?php

namespace Tests\Unit\Services;

use App\Services\Exceptions\StoreExceptionsService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StoreExceptionsServiceTest extends TestCase
{
    /**
     * @return array<string, array{?string, ?string}>
     */
    public static function incompleteConfig(): array
    {
        return [
            'sem url e sem token' => [null, null],
            'sem token' => ['http://bootbox.test/api', ''],
            'sem url' => ['', 'token'],
        ];
    }

    #[DataProvider('incompleteConfig')]
    public function test_without_url_or_token_nothing_is_sent(?string $url, ?string $token): void
    {
        config(['services.bootbox.url' => $url, 'services.bootbox.token' => $token]);
        Http::fake();

        $this->assertNull((new StoreExceptionsService)->run(['error_message' => 'x']));

        Http::assertNothingSent();
    }

    public function test_sends_the_data_as_json_with_the_token_in_the_header(): void
    {
        config(['services.bootbox.url' => 'http://bootbox.test/api', 'services.bootbox.token' => 'my-token']);
        Http::fake(['*' => Http::response(['id' => 10], 201)]);

        $response = (new StoreExceptionsService)->run(['error_message' => 'failed', 'sistema' => 'frances_checkout']);

        $this->assertSame(201, $response->status());
        $this->assertSame(10, $response->json('id'));

        Http::assertSent(fn (Request $request) => $request->url() === 'http://bootbox.test/api/exceptions'
            && $request->method() === 'POST'
            && $request->isJson()
            && $request->hasHeader('accessToken', 'my-token')
            && $request->data() === ['error_message' => 'failed', 'sistema' => 'frances_checkout']);
    }

    public function test_a_connection_failure_returns_null_instead_of_throwing(): void
    {
        config(['services.bootbox.url' => 'http://bootbox.test/api', 'services.bootbox.token' => 'my-token']);
        Http::fake(fn () => throw new ConnectionException('fora do ar'));

        $this->assertNull((new StoreExceptionsService)->run(['error_message' => 'failed']));
    }
}
