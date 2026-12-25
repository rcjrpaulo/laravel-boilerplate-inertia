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
    public function test_sem_url_ou_token_nao_envia_nada(?string $url, ?string $token): void
    {
        config(['services.bootbox.url' => $url, 'services.bootbox.token' => $token]);
        Http::fake();

        $this->assertNull((new StoreExceptionsService)->run(['error_message' => 'x']));

        Http::assertNothingSent();
    }

    public function test_envia_os_dados_em_json_com_o_token_no_cabecalho(): void
    {
        config(['services.bootbox.url' => 'http://bootbox.test/api', 'services.bootbox.token' => 'meu-token']);
        Http::fake(['*' => Http::response(['id' => 10], 201)]);

        $response = (new StoreExceptionsService)->run(['error_message' => 'falhou', 'sistema' => 'frances_checkout']);

        $this->assertSame(201, $response->status());
        $this->assertSame(10, $response->json('id'));

        Http::assertSent(fn (Request $request) => $request->url() === 'http://bootbox.test/api/exceptions'
            && $request->method() === 'POST'
            && $request->isJson()
            && $request->hasHeader('accessToken', 'meu-token')
            && $request->data() === ['error_message' => 'falhou', 'sistema' => 'frances_checkout']);
    }

    public function test_falha_de_conexao_devolve_nulo_em_vez_de_estourar(): void
    {
        config(['services.bootbox.url' => 'http://bootbox.test/api', 'services.bootbox.token' => 'meu-token']);
        Http::fake(fn () => throw new ConnectionException('fora do ar'));

        $this->assertNull((new StoreExceptionsService)->run(['error_message' => 'falhou']));
    }
}
