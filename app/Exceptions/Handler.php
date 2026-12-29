<?php

namespace App\Exceptions;

use Throwable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Facades\Log;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that should not be reported.
     *
     * @var array
     */
    protected $dontReport = [
        \Illuminate\Auth\AuthenticationException::class,
        \Illuminate\Auth\Access\AuthorizationException::class,
        \Symfony\Component\HttpKernel\Exception\HttpException::class,
        \Illuminate\Database\Eloquent\ModelNotFoundException::class,
        \Illuminate\Session\TokenMismatchException::class,
        \Illuminate\Validation\ValidationException::class,
    ];

    /**
     * Report or log an exception.
     *
     * This is a great spot to send exceptions to Sentry, Bugsnag, etc.
     *
     * @param  \Exception  $exception
     * @return void
     */
    public function report(Throwable $exception)
    {
        if ($this->isConnectionLimitException($exception)) {
            Log::error('Database connection limit reached.', [
                'connection' => $exception->getConnectionName(),
                'driver_code' => $exception->errorInfo[1],
            ]);

            return;
        }

        parent::report($exception);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Exception  $exception
     * @return \Illuminate\Http\Response
     */
    public function render($request, Throwable $exception)
    {
        if (($request->is('api/*') || $request->expectsJson()) && $this->isConnectionLimitException($exception)) {
            return response()->json([
                'status' => 'false',
                'message' => trans('api_common.service_unavailable'),
                'error' => 503,
            ], 503);
        }

        return parent::render($request, $exception);
    }

    private function isConnectionLimitException(Throwable $exception): bool
    {
        return $exception instanceof QueryException
            && in_array((int) ($exception->errorInfo[1] ?? 0), [1040, 1203], true);
    }

    /**
     * Convert an authentication exception into an unauthenticated response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Illuminate\Auth\AuthenticationException  $exception
     * @return \Illuminate\Http\Response
     */
    protected function unauthenticated($request, AuthenticationException $exception)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => trans('api_common.session_expired'),'status'=>'unauthenticated','error'=>401], 401);
        }

        return redirect()->guest(route('login'));
    }
}
