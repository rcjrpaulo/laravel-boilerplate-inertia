<?php

namespace App\Exceptions;

use App\Services\Exceptions\StoreExceptionsService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Central error handling of the application.
 *
 * It is registered in bootstrap/app.php (withExceptions) and gathers the rules
 * of how each error is returned to the API (JSON) and to the web (flash + go back).
 */
class Handler
{
    /**
     * "Expected" exceptions: they are not sent to Bootbox when rendered.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected array $dontReport = [
        ValidationException::class,
        AuthorizationException::class,
        NotFoundHttpException::class,
        HttpException::class,
        AuthenticationException::class,
        TokenMismatchException::class,
        ModelNotFoundException::class,
        MethodNotAllowedHttpException::class,
        ApiResponseNotifyClientException::class,
    ];

    /**
     * Registers the report/render callbacks in the framework handler.
     */
    public function __invoke(Exceptions $exceptions): void
    {
        $exceptions->dontReport(ApiResponseNotifyClientException::class);

        $exceptions->report(function (Throwable $e): void {
            if (app()->runningInConsole()) {
                $this->storeExceptionInBootbox($e);
            }
        });

        $exceptions->render(fn (Throwable $e, Request $request) => $this->render($e, $request));
    }

    /**
     * Turns the exception into a response. Returning null lets the framework handle it
     * (validation and authentication on the web).
     */
    public function render(Throwable $e, Request $request): ?Response
    {
        $isApi = $request->is('api/*');
        $handledByFramework = $e instanceof ValidationException || $e instanceof AuthenticationException;

        if (! in_array(get_class($e), $this->dontReport, true) || (! $isApi && $handledByFramework)) {
            $this->storeExceptionInBootbox($e);
        }

        if ($isApi) {
            return $this->renderForApi($e, $request);
        }

        if ($handledByFramework) {
            return null;
        }

        return $this->renderForWeb($e, $request);
    }

    protected function renderForApi(Throwable $e, Request $request): Response
    {
        if ($e instanceof AuthenticationException) {
            return response()->json(['error' => $e->getMessage()], 401);
        }

        if ($e instanceof ValidationException) {
            return response()->json(['error' => $e->errors()], $e->status);
        }

        if ($e instanceof NotFoundHttpException) {
            return response()->json(['error' => 'Not found'], 404);
        }

        // HTTP error from the framework (method not allowed, rate limit...): keeps the status and the headers
        if ($e instanceof HttpExceptionInterface) {
            $statusCode = $e->getStatusCode();

            return response()->json(
                ['error' => Response::$statusTexts[$statusCode] ?? 'Houve um erro inesperado'],
                $statusCode,
                $e->getHeaders()
            );
        }

        if ($e instanceof ApiResponseNotifyClientException) {
            return response()->json(['error' => $e->getMessage()], $e->getCode());
        }

        if (app()->environment() == 'local') {
            return response()->json(['error' => $e->getMessage()], 500);
        }

        // The exception code only becomes the HTTP status when it is a valid error code (400 to 500)
        $code = $e->getCode();
        $statusCode = is_int($code) && $code >= 400 && $code <= 500 ? $code : 500;

        return response()->json([
            'error' => $request->get('unexpected_error_message', 'Houve um erro inesperado'),
        ], $statusCode);
    }

    protected function renderForWeb(Throwable $e, Request $request): Response
    {
        if ($e instanceof WebResponseNotifyClientException) {
            session()->flash('error', $e->getMessage());

            return back();
        }

        $unexpectedErrorMessage = app()->environment() == 'local' ? $e->getMessage() : 'Houve um erro inesperado';

        session()->flash('error', $request->get('unexpected_error_message', $unexpectedErrorMessage));

        return back();
    }

    public function storeExceptionInBootbox(Throwable $e): void
    {
        $systemsErrorsData = [
            'sistema' => 'frances_checkout',
            'logged_user_id' => auth()->user()->id ?? null,
            'logged_user_email' => auth()->user()->email ?? null,
            'request' => json_encode(request()->all()),
            'url' => request()->url(),
            'error_message' => $e->getMessage(),
            'error_file' => $e->getFile(),
            'error_line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ];

        (new StoreExceptionsService)->run($systemsErrorsData);
    }
}
