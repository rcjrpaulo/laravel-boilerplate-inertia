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

        // Test-only routes that throw each type of error handled by the Handler
        Route::middleware('api')->prefix('api/_test')->group(function () {
            Route::get('notify', fn () => throw new ApiResponseNotifyClientException('Saldo insuficiente', 409));
            Route::get('error', fn () => throw new RuntimeException('internal detail'));
            Route::get('error-with-code/{code}', fn (int $code) => throw new RuntimeException('internal detail', $code));
            Route::get('error-with-message', function () {
                request()->merge(['unexpected_error_message' => 'Oops ! Mensagem do serviço']);

                throw new RuntimeException('internal detail');
            });
        });

        Route::middleware('web')->prefix('_test')->group(function () {
            Route::get('notify', fn () => throw new WebResponseNotifyClientException('Não foi possível concluir'));
            Route::get('error', fn () => throw new RuntimeException('internal detail'));
        });
    }

    private function enableBootbox(): void
    {
        config(['services.bootbox.url' => 'http://bootbox.test/api', 'services.bootbox.token' => 'token-bootbox']);
    }

    public function test_api_returns_the_message_and_the_status_of_a_business_error(): void
    {
        $this->getJson('/api/_test/notify')
            ->assertStatus(409)
            ->assertExactJson(['error' => 'Saldo insuficiente']);
    }

    public function test_api_hides_the_detail_of_unexpected_errors(): void
    {
        $this->getJson('/api/_test/error')
            ->assertStatus(500)
            ->assertExactJson(['error' => 'Houve um erro inesperado']);
    }

    public function test_api_uses_the_friendly_message_set_by_the_service(): void
    {
        $this->getJson('/api/_test/error-with-message')
            ->assertStatus(500)
            ->assertExactJson(['error' => 'Oops ! Mensagem do serviço']);
    }

    public function test_api_uses_the_exception_code_only_when_it_is_a_valid_error_status(): void
    {
        $this->getJson('/api/_test/error-with-code/400')->assertStatus(400);
        $this->getJson('/api/_test/error-with-code/422')->assertStatus(422);
        $this->getJson('/api/_test/error-with-code/500')->assertStatus(500);

        // Codes that are not an HTTP error status become 500 (before, they generated an invalid response)
        foreach ([1, 42, 200, 302, 399, 501, 1045] as $code) {
            $this->getJson('/api/_test/error-with-code/'.$code)
                ->assertStatus(500)
                ->assertExactJson(['error' => 'Houve um erro inesperado']);
        }
    }

    public function test_api_keeps_the_status_of_framework_http_errors(): void
    {
        $this->getJson('/api/auth/login')
            ->assertStatus(405)
            ->assertHeader('Allow', 'POST')
            ->assertExactJson(['error' => 'Method Not Allowed']);

        Route::middleware(['api', 'throttle:1,1,limited'])->get('api/_test/limited', fn () => 'ok');

        $this->getJson('/api/_test/limited')->assertOk();
        $this->getJson('/api/_test/limited')
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertExactJson(['error' => 'Too Many Requests']);
    }

    public function test_api_shows_the_error_detail_in_the_local_environment(): void
    {
        $this->app['env'] = 'local';

        $this->getJson('/api/_test/error-with-code/404')
            ->assertStatus(500)
            ->assertExactJson(['error' => 'internal detail']);
    }

    public function test_web_shows_the_business_notice_and_goes_back_to_the_previous_screen(): void
    {
        $this->from('/dashboard')
            ->get('/_test/notify')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error', 'Não foi possível concluir');
    }

    public function test_web_hides_the_detail_of_unexpected_errors(): void
    {
        $this->from('/dashboard')
            ->get('/_test/error')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error', 'Houve um erro inesperado');
    }

    public function test_web_shows_the_error_detail_in_the_local_environment(): void
    {
        $this->app['env'] = 'local';

        $this->from('/dashboard')
            ->get('/_test/error')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error', 'internal detail');
    }

    public function test_a_page_that_does_not_exist_goes_back_with_an_error_message(): void
    {
        $this->from('/')
            ->get('/does-not-exist')
            ->assertRedirect('/')
            ->assertSessionHas('error', 'Houve um erro inesperado');
    }

    public function test_error_message_reaches_the_screen_through_the_inertia_flash(): void
    {
        $this->actingAs($this->admin())->from('/dashboard')->get('/_test/notify');

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('flash.error', 'Não foi possível concluir')
            ->where('flash.success', null)
        );
    }

    public function test_an_unexpected_error_is_sent_to_bootbox_with_the_user_data(): void
    {
        $this->enableBootbox();
        Http::fake(['bootbox.test/*' => Http::response(['ok' => true])]);

        $this->actingAs($this->admin())->from('/dashboard')->get('/_test/error?filter=abc')
            ->assertRedirect('/dashboard');

        Http::assertSent(function (HttpRequest $request) {
            return $request->url() === 'http://bootbox.test/api/exceptions'
                && $request->method() === 'POST'
                && $request->hasHeader('accessToken', 'token-bootbox')
                && $request['sistema'] === 'frances_checkout'
                && $request['logged_user_id'] === 1
                && $request['logged_user_email'] === 'admin@admin.com'
                && $request['error_message'] === 'internal detail'
                && $request['request'] === '{"filter":"abc"}'
                && str_ends_with($request['url'], '/_test/error')
                && str_ends_with($request['error_file'], 'ErrorHandlingTest.php')
                && is_int($request['error_line'])
                && is_string($request['trace']);
        });
    }

    public function test_expected_api_errors_do_not_go_to_bootbox(): void
    {
        $this->enableBootbox();
        Http::fake();

        $this->getJson('/api/_test/notify')->assertStatus(409);
        $this->getJson('/api/does-not-exist')->assertStatus(404);
        $this->getJson('/api/auth/user')->assertStatus(401);
        $this->postJson('/api/auth/login', [])->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_validation_and_login_errors_on_the_web_go_to_bootbox(): void
    {
        $this->enableBootbox();
        Http::fake();

        $this->post('/login', [])->assertSessionHasErrors(['email']);
        Http::assertSentCount(1);

        $this->get('/dashboard')->assertRedirect('/login');
        Http::assertSentCount(2);
    }

    public function test_without_the_bootbox_configuration_nothing_is_sent(): void
    {
        Http::fake();

        $this->from('/dashboard')->get('/_test/error')->assertSessionHas('error');

        Http::assertNothingSent();
    }

    public function test_bootbox_being_down_does_not_prevent_the_error_response(): void
    {
        $this->enableBootbox();
        Http::fake(fn () => throw new ConnectionException('bootbox is down'));

        $this->from('/dashboard')
            ->get('/_test/error')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error', 'Houve um erro inesperado');

        $this->getJson('/api/_test/error')->assertStatus(500)->assertExactJson(['error' => 'Houve um erro inesperado']);
    }

    public function test_errors_reported_in_console_commands_go_to_bootbox(): void
    {
        $this->enableBootbox();
        Http::fake();

        report(new RuntimeException('command failure'));

        Http::assertSent(fn (HttpRequest $request) => $request['error_message'] === 'command failure'
            && $request['logged_user_id'] === null);
    }
}
