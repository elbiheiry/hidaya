<?php

namespace App\Http\Middleware;

use Closure;
use Auth;
use App\Models\ApiLogs;

class ApiUser {

    public function __construct() {
        if (request('lang'))
            \App::setLocale(request('lang'));
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next) {
         if ($request->route()->uri() != 'api/api-log' && $request->route()->uri() != 'api/cron-push-notify')
            ApiLogs::create(['uri' => $request->route()->uri(), 'request' => json_encode($request->all()),'user_id'=>isset(Auth::user()->id)?Auth::user()->id:'0']);
        /*if ($request->user_id && $request->user_id!=0) {
            $userdata = \App\Models\User::where(['id' => $request->user_id])->first();
            if (!$userdata) {
                   header('Content-Type: application/json');
                $user_res = [];
                $user_res['status'] = 'true';
                $user_res['message'] = trans('api_user.check_user_status.user_not_match');
                $user_res['user_status'] = 'false';
                $user_res['data'] = (object) [];
                echo json_encode($user_res);
                die;
            } else {
                   header('Content-Type: application/json');
                if ($userdata->status != 1) {
                    $user_res = [];
                    $user_res['status'] = 'true';
                    $user_res['message'] = trans('api_user.check_user_status.inactive_block');
                    $user_res['user_status'] = 'false';
                    $user_res['data'] = (object) [];
                    echo json_encode($user_res);
                    die;
                }
            }
        }*/
        return $next($request);
    }

}
