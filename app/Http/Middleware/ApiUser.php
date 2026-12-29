<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\ApiLogs;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ApiUser
{
    public function __construct()
    {
        if (request('lang'))
            App::setLocale(request('lang'));
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (! in_array($request->route()->uri(), ['api/api-log', 'api/cron-push-notify'])) {
            try {
                ApiLogs::create([
                    'user_id' => Auth::id() ?? '0',
                    'uri' => $request->route()->uri(),
                    'request' => $request->except([
                        'password', 'password_confirmation', 'current_password',
                        'old_password', 'new_password', 'token', 'access_token',
                        'refresh_token', 'otp',
                    ]),
                ]);
            } catch (QueryException $exception) {
                // Do not include the exception: its SQL bindings contain request data.
                Log::warning('API request database logging failed.', [
                    'uri' => $request->route()->uri(),
                    'sqlstate' => $exception->errorInfo[0] ?? null,
                    'driver_code' => $exception->errorInfo[1] ?? null,
                ]);
            }
        }

        return $next($request);
    }
}
