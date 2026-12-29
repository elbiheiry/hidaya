<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use App\Models\User;
use App\Services\DigiMatrix;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CheckoutController extends ApiController
{
    public $digiMatrix;

    public function __construct(DigiMatrix $digiMatrix)
    {
        $this->digiMatrix = $digiMatrix;
    }

    public function authLogin(Request $request)
    {
        try {
            $response = $this->digiMatrix->authLogin();

            $this->status = "true";
            $this->message = "Logged in successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = trans('api_user.login.error');
            $this->data = [];
        }

        $this->response();
    }

    public function protectedScript(Request $request)
    {
        try {
            $response = $this->digiMatrix->protectedScript();

            $this->status = "true";
            $this->message = "script retrieved successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = trans('api_user.login.error');
            $this->data = [];
        }

        $this->response();
    }

    public function login(Request $request)
    {
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);
        }
        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12'
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required'
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }
        try {
            $response = $this->digiMatrix->login($request);

            $this->status = "true";
            $this->message = "OTP sent to your mobile successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = trans('api_user.login.error');
            $this->data = [];
        }

        $this->response();
    }

    public function loginConfirm(Request $request)
    {
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);
        }
        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12',
            "otp" => 'required',
            // "uuid" => 'required'
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required',
            'otp.required' => 'OTP is required',
            // 'uuid.required' => 'Package ID is required'
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        try {
            $response = $this->digiMatrix->loginConfirm($request);

            $this->status = "true";
            $this->message = "Data confirmed successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = trans('api_user.forgot.invalid_otp');
            $this->data = [];
        }

        $this->response();
    }

    public function subscriberDetails(Request $request)
    {
        $is_user = false;
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);

            $user = User::where('phone_number', str_replace('218', '', $phone))->first();

            if ($user) {
                $is_user = true;
                $user->is_deleted = 0;
                $user->status = 1;

                $user->save();
            }
        }
        try {
            $response = $this->digiMatrix->subscriberDetails($request);

            $this->status = "true";
            $this->message = "Data retrieved successfully";
            $this->data = $response;
            $this->data['is_user'] = $is_user;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = '';
            $this->data = [];
        }

        $this->response();
    }

    public function unsubscribe(Request $request)
    {
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);
        }
        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12'
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required'
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        try {
            $response = $this->digiMatrix->unsubscribe($request);

            $this->status = "true";
            $this->message = "An OTP sent to your mobile successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = '';
            $this->data = [];
        }

        $this->response();
    }

    public function unsubscribeConfirm(Request $request)
    {
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);
        }
        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12',
            "otp" => 'required',
            "platform" => 'required'
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required',
            'otp.required' => 'OTP is required',
            'platform.required' => 'Device type is required'
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        try {
            $response = $this->digiMatrix->unsubscribeConfirm($request);

            $this->status = "true";
            $this->message = "Data confirmed successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = '';
            $this->data = [];
        }

        $this->response();
    }

    public function upgrade(Request $request)
    {
        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12',
            "uuid" => 'required'
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required',
            'uuid.required' => 'Package ID is required'
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        try {
            $response = $this->digiMatrix->upgrade($request);

            $this->status = "true";
            $this->message = "An OTP sent to your mobile successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = '';
            $this->data = [];
        }

        $this->response();
    }

    public function upgradeConfirm($request)
    {
        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12',
            "otp" => 'required',
            "device_type" => 'required',
            "uuid" => 'required'
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required',
            'otp.required' => 'OTP is required',
            'device_type.required' => 'Device type is required',
            'uuid.required' => 'Package ID is required'
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        try {
            $response = $this->digiMatrix->upgradeConfirm($request);

            $this->status = "true";
            $this->message = "Data confirmed successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = '';
            $this->data = [];
        }

        $this->response();
    }

    public function logoutUserOnUnsubscribe(Request $request)
    {
        try {
            $phone = str_replace("218", "", $request->phone);
            $user = User::where('phone_number', $phone)->first();

            // $deleteAllToken = $user->token()->id;
            $user->AauthAcessToken()->delete();

            $this->status = "true";
            $this->message = "User logged out successfully";
            $this->data = [];
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = '';
            $this->data = [];
        }

        $this->response();
    }

    public function sendSMSTemplate(Request $request)
    {
        if ($request->has('msisdn')) {
            $phone = str_replace("2180", "218", $request->msisdn);
            $request->merge(['msisdn' => $phone]);
        }
        try {
            $user_phone = str_replace("218", "", $request->msisdn);
            $user = User::where('phone_number', $user_phone)->first();
            if (!$user) {
                $user = new User();
                $user->phone_number = $user_phone;
                $user->phone_code = "218";
                $password = rand(10000000, 99999999);
                // $password = '123456789';
                $user->password = bcrypt($password);
                $user->role_id = 2;
                $user->save();
            } else {
                $password = rand(10000000, 99999999);
                // $password = '123456789';
                $user->password = bcrypt($password);
                $user->is_deleted = 0;
                $user->status = 1;

                $user->save();
            }

            $data = [
                'phone' => '218' . $user->phone_number,
                'password' => $password,
                'type' => 'account'
            ];

            $response = $this->digiMatrix->sendSMS($data);

            $this->status = "true";
            $this->message = "SMS sent successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = trans('api_user.login.error');
            $this->data = [];
        }

        $this->response();
    }

    public function sendSMSTemplateToAllUsers(Request $request)
    {
        ini_set('max_execution_time', 3000);
        try {
            $excludeDates = [
                '2025-07-10',
                Carbon::today()->toDateString(),
                Carbon::yesterday()->toDateString()
            ];
            User::whereNotIn('id', [1, 2, 351])
                ->whereNotIn(DB::raw('DATE(updated_at)'), $excludeDates)
                ->chunk(200, function ($users) {
                    foreach ($users as $user) {
                        $password = Str::random(10);
                        $user->password = bcrypt($password);
                        $user->is_deleted = 0;
                        $user->status = 1;
                        $user->save();

                        $data = [
                            'phone' => '218' . $user->phone_number,
                            'password' => $password,
                            'type' => 'account'
                        ];
                        $this->digiMatrix->sendSMS($data);
                    }
                });

            $this->status = "true";
            $this->message = "SMS sent successfully";
            $this->data = [];
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = trans('api_user.login.error');
            $this->data = [];
        }

        return $this->response();
    }

    public function subscriptionActivation(Request $request)
    {
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);
        }

        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12',
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required',
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        try {
            $response = $this->digiMatrix->subscriptionActivation($request);

            $this->status = "true";
            $this->message = "Subscription activated successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = trans('api_user.login.error');
            $this->data = [];
        }

        return $this->response();
    }

    public function subscriptionActivationConfirm(Request $request)
    {
        if ($request->has('phone')) {
            $phone = str_replace("2180", "218", $request->phone);
            $request->merge(['phone' => $phone]);
        }

        $validation = Validator::make($request->all(), [
            "phone" => 'required|digits:12',
            "otp" => 'required',
            "platform" => 'required',
        ], [
            'phone.digits' => 'Phone number shall be 12 digits',
            'phone.required' => 'Phone number is required',
            'otp.required' => 'OTP is required',
            'platform.required' => 'Device type is required',
        ]);

        if ($validation->fails()) {
            $this->status = "false";
            $this->message = $validation->errors()->first();
            $this->data = [];
            $this->response();
        }

        try {
            $response = $this->digiMatrix->subscriptionActivationConfirm($request);

            $this->status = "true";
            $this->message = "Subscription activated successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = trans('api_user.login.error');
            $this->data = [];
        }

        return $this->response();
    }
}
