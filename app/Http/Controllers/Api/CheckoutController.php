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

    public function subscribe(Request $request)
    {
        $this->normalizeMsisdn($request);

        $validation = Validator::make($request->all(), [
            'msisdn' => 'required|digits:12',
        ], [
            'msisdn.required' => 'Phone number is required',
            'msisdn.digits' => 'Phone number shall be 12 digits',
        ]);

        if ($validation->fails()) {
            return response()->json([
                'messageCode' => '96',
                'message' => $validation->errors()->first(),
            ]);
        }

        try {
            $user_phone = str_replace("218", "", $request->msisdn);
            $user = User::where('phone_number', $user_phone)->first();

            if (!$user) {
                $user = new User();
                $user->phone_number = $user_phone;
                $user->phone_code = "218";
                $password = rand(10000000, 99999999);
                $user->password = bcrypt($password);
                $user->role_id = 2;
                $user->save();
            } else {
                $password = rand(10000000, 99999999);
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

            $this->digiMatrix->sendSMS($data);

            return response()->json([
                'messageCode' => '00',
                'message' => 'successfull subscribe',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'messageCode' => '96',
                'message' => 'failed subscribe',
            ]);
        }
    }

    public function unsubscribeNotification(Request $request)
    {
        $this->normalizeMsisdn($request);

        $validation = Validator::make($request->all(), [
            'msisdn' => 'required|digits:12',
            'cancel_date' => 'required',
            'cancel_by' => 'required',
            'service_name' => 'required',
        ], [
            'msisdn.required' => 'Phone number is required',
            'msisdn.digits' => 'Phone number shall be 12 digits',
            'cancel_date.required' => 'Cancel date is required',
            'cancel_by.required' => 'Cancel by is required',
            'service_name.required' => 'Service name is required',
        ]);

        if ($validation->fails()) {
            return response()->json([
                'messageCode' => '96',
                'message' => $validation->errors()->first(),
            ]);
        }

        try {
            $user = $this->findUserByMsisdn($request->msisdn);

            if ($user) {
                $user->is_deleted = 1;
                $user->status = 2;
                $user->save();
                $user->AauthAcessToken()->delete();
            }

            return response()->json([
                'messageCode' => '00',
                'message' => 'successfull unsubscribe',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'messageCode' => '96',
                'message' => 'failed unsubscribe',
            ]);
        }
    }

    public function reactivate(Request $request)
    {
        $this->normalizeMsisdn($request);

        $validation = Validator::make($request->all(), [
            'msisdn' => 'required|digits:12',
            'reactivate_date' => 'required',
            'reactivate_by' => 'required',
            'service_name' => 'required',
        ], [
            'msisdn.required' => 'Phone number is required',
            'msisdn.digits' => 'Phone number shall be 12 digits',
            'reactivate_date.required' => 'Reactivate date is required',
            'reactivate_by.required' => 'Reactivate by is required',
            'service_name.required' => 'Service name is required',
        ]);

        if ($validation->fails()) {
            return response()->json([
                'messageCode' => '96',
                'message' => $validation->errors()->first(),
            ]);
        }

        try {
            $user = $this->findUserByMsisdn($request->msisdn);

            if ($user) {
                $user->is_deleted = 0;
                $user->status = 1;
                $user->save();
            }

            return response()->json([
                'messageCode' => '00',
                'message' => 'successfull reactivate',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'messageCode' => '96',
                'message' => 'failed reactivate',
            ]);
        }
    }

    public function renewal(Request $request)
    {
        $this->normalizeMsisdn($request);

        $validation = Validator::make($request->all(), [
            'msisdn' => 'required|digits:12',
            'debit_date' => 'required',
            'expiration_date' => 'required',
            'transaction_id' => 'required',
            'conversation_id' => 'required',
            'amount' => 'required',
            'service_name' => 'required',
        ], [
            'msisdn.required' => 'Phone number is required',
            'msisdn.digits' => 'Phone number shall be 12 digits',
            'debit_date.required' => 'Debit date is required',
            'expiration_date.required' => 'Expiration date is required',
            'transaction_id.required' => 'Transaction ID is required',
            'conversation_id.required' => 'Conversation ID is required',
            'amount.required' => 'Amount is required',
            'service_name.required' => 'Service name is required',
        ]);

        if ($validation->fails()) {
            return response()->json([
                'messageCode' => '96',
                'message' => $validation->errors()->first(),
            ]);
        }

        try {
            $user = $this->findUserByMsisdn($request->msisdn);

            if ($user) {
                $user->is_deleted = 0;
                $user->status = 1;
                $user->save();
            }

            return response()->json([
                'messageCode' => '00',
                'message' => 'successfull renewal',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'messageCode' => '96',
                'message' => 'failed renewal',
            ]);
        }
    }

    private function normalizeMsisdn(Request $request): void
    {
        if ($request->has('msisdn')) {
            $phone = str_replace('2180', '218', $request->msisdn);
            $request->merge(['msisdn' => $phone]);
        }
    }

    private function findUserByMsisdn(string $msisdn): ?User
    {
        $userPhone = str_replace('218', '', $msisdn);

        return User::where('phone_number', $userPhone)->first();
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
