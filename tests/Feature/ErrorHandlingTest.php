<?php

namespace Tests\Feature;

use App\Exceptions\ApiResponseNotifyClientException;
use App\Exceptions\WebResponseNotifyClientException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorHandlingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Rotas só de teste que estouram cada tipo de erro tratado pelo Handler
        Route::middleware('api')->prefix('api/_teste')->group(function () {
            Route::get('avisar', fn () => throw new ApiResponseNotifyClientException('Saldo insuficiente', 409));
            Route::get('erro', fn () => throw new RuntimeException('detalhe interno'));
            Route::get('erro-com-codigo/{code}', fn (int $code) => throw new RuntimeException('detalhe interno', $code));
            Route::get('erro-com-mensagem', function () {
                request()->merge(['unexpected_error_message' => 'Oops ! Mensagem do serviço']);

                throw new RuntimeException('detalhe interno');
            });
        });

        Route::middleware('web')->prefix('_teste')->group(function () {
            Route::get('avisar', fn () => throw new WebResponseNotifyClientException('Não foi possível concluir'));
            Route::get('erro', fn () => throw new RuntimeException('detalhe interno'));
        });
    }

    private function enableBootbox(): void
    {
        config(['services.bootbox.url' => 'http://bootbox.test/api', 'services.bootbox.token' => 'token-bootbox']);
    }

    public function test_api_devolve_a_mensagem_e_o_status_do_erro_de_negocio(): void
    {
        $this->getJson('/api/_teste/avisar')
            ->assertStatus(409)
            ->assertExactJson(['error' => 'Saldo insuficiente']);
    }

    public function test_api_esconde_o_detalhe_de_erros_inesperados(): void
    {
        $this->getJson('/api/_teste/erro')
            ->assertStatus(500)
            ->assertExactJson(['error' => 'Houve um erro inesperado']);
    }

    public function test_api_usa_a_mensagem_amigavel_definida_pelo_servico(): void
    {
        $this->getJson('/api/_teste/erro-com-mensagem')
            ->assertStatus(500)
            ->assertExactJson(['error' => 'Oops ! Mensagem do serviço']);
    }

    public function test_api_usa_o_codigo_da_excecao_so_quando_e_um_status_de_erro_valido(): void
    {
        $this->getJson('/api/_teste/erro-com-codigo/400')->assertStatus(400);
        $this->getJson('/api/_teste/erro-com-codigo/422')->assertStatus(422);
        $this->getJson('/api/_teste/erro-com-codigo/500')->assertStatus(500);

        // Códigos que não são status HTTP de erro viram 500 (antes geravam resposta inválida)
        foreach ([1, 42, 200, 302, 399, 501, 1045] as $code) {
            $this->getJson('/api/_teste/erro-com-codigo/'.$code)
                ->assertStatus(500)
                ->assertExactJson(['error' => 'Houve um erro inesperado']);
        }
    }

    public function test_api_mantem_o_status_dos_erros_de_http_do_framework(): void
    {
        $this->getJson('/api/auth/login')
            ->assertStatus(405)
            ->assertHeader('Allow', 'POST')
            ->assertExactJson(['error' => 'Method Not Allowed']);

        Route::middleware(['api', 'throttle:1,1,limitada'])->get('api/_teste/limitada', fn () => 'ok');

        $this->getJson('/api/_teste/limitada')->assertOk();
        $this->getJson('/api/_teste/limitada')
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertExactJson(['error' => 'Too Many Requests']);
    }

    public function test_api_mostra_o_detalhe_do_erro_no_ambiente_local(): void
    {
        $this->app['env'] = 'local';

        $this->getJson('/api/_teste/erro-com-codigo/404')
            ->assertStatus(500)
            ->assertExactJson(['error' => 'detalhe interno']);
    }

    public function test_web_mostra_o_aviso_de_negocio_e_volta_para_a_tela_anterior(): void
    {
        $this->from('/dashboard')
            ->get('/_teste/avisar')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error', 'Não foi possível concluir');
    }

    public function test_web_esconde_o_detalhe_de_erros_inesperados(): void
    {
        $this->from('/dashboard')
            ->get('/_teste/erro')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error', 'Houve um erro inesperado');
    }

    public function test_web_mostra_o_detalhe_do_erro_no_ambiente_local(): void
    {
        $this->app['env'] = 'local';

        $this->from('/dashboard')
            ->get('/_teste/erro')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error', 'detalhe interno');
    }

    public function test_pagina_que_nao_existe_volta_com_mensagem_de_erro(): void
    {
        $this->from('/')
            ->get('/nao-existe')
            ->assertRedirect('/')
            ->assertSessionHas('error', 'Houve um erro inesperado');
    }

    public function test_mensagem_de_erro_chega_na_tela_pelo_flash_do_inertia(): void
    {
        $this->actingAs($this->admin())->from('/dashboard')->get('/_teste/avisar');

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('flash.error', 'Não foi possível concluir')
            ->where('flash.success', null)
        );
    }

    public function test_erro_inesperado_e_enviado_ao_bootbox_com_os_dados_do_usuario(): void
    {
        $this->enableBootbox();
        Http::fake(['bootbox.test/*' => Http::response(['ok' => true])]);

        $this->actingAs($this->admin())->from('/dashboard')->get('/_teste/erro?filtro=abc')
            ->assertRedirect('/dashboard');

        Http::assertSent(function (HttpRequest $request) {
            return $request->url() === 'http://bootbox.test/api/exceptions'
                && $request->method() === 'POST'
                && $request->hasHeader('accessToken', 'token-bootbox')
                && $request['sistema'] === 'frances_checkout'
                && $request['logged_user_id'] === 1
                && $request['logged_user_email'] === 'admin@admin.com'
                && $request['error_message'] === 'detalhe interno'
                && $request['request'] === '{"filtro":"abc"}'
                && str_ends_with($request['url'], '/_teste/erro')
                && str_ends_with($request['error_file'], 'ErrorHandlingTest.php')
                && is_int($request['error_line'])
                && is_string($request['trace']);
        });
    }

    public function test_erros_esperados_da_api_nao_vao_para_o_bootbox(): void
    {
        $this->enableBootbox();
        Http::fake();

        $this->getJson('/api/_teste/avisar')->assertStatus(409);
        $this->getJson('/api/nao-existe')->assertStatus(404);
        $this->getJson('/api/auth/user')->assertStatus(401);
        $this->postJson('/api/auth/login', [])->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_erros_de_validacao_e_de_login_na_web_vao_para_o_bootbox(): void
    {
        $this->enableBootbox();
        Http::fake();

        $this->post('/login', [])->assertSessionHasErrors(['email']);
        Http::assertSentCount(1);

        $this->get('/dashboard')->assertRedirect('/login');
        Http::assertSentCount(2);
    }

    public function test_sem_configuracao_do_bootbox_nada_e_enviado(): void
    {
        Http::fake();

        $this->from('/dashboard')->get('/_teste/erro')->assertSessionHas('error');

        Http::assertNothingSent();
    }

    public function test_bootbox_fora_do_ar_nao_impede_a_resposta_de_erro(): void
    {
        $this->enableBootbox();
        Http::fake(fn () => throw new ConnectionException('bootbox fora do ar'));

        $this->from('/dashboard')
            ->get('/_teste/erro')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error', 'Houve um erro inesperado');

        $this->getJson('/api/_teste/erro')->assertStatus(500)->assertExactJson(['error' => 'Houve um erro inesperado']);
    }

    public function test_erros_reportados_em_comandos_de_console_vao_para_o_bootbox(): void
    {
        $this->enableBootbox();
        Http::fake();

        report(new RuntimeException('falha no comando'));

        Http::assertSent(fn (HttpRequest $request) => $request['error_message'] === 'falha no comando'
            && $request['logged_user_id'] === null);
    }
}
