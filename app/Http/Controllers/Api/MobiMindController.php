<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use App\Models\User;
use App\Services\MobiMind as MobiMindService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MobiMindController extends ApiController
{
    private $mobi;
    public function __construct(MobiMindService $mobi)
    {
        $this->mobi = $mobi;
    }

    public function antiFraud(Request $request)
    {
        try {
            $response = $this->mobi->antiFraud($request);

            $this->status = "true";
            $this->message = "Script loaded successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = '';
            $this->data = [];
        }

        return response($this->responseCopy(), 200, ['Content-Type' => 'application/json']);
    }

    public function pinRequest(Request $request)
    {
        try {
            $response = $this->mobi->pinRequest($request);

            $this->status = "true";
            $this->message = "Request sent successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = '';
            $this->data = [];
        }

        return response($this->responseCopy(), 200, ['Content-Type' => 'application/json']);
    }

    public function pinApprove(Request $request)
    {
        try {
            $response = $this->mobi->pinApprove($request);

            $this->status = "true";
            $this->message = "Request sent successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = '';
            $this->data = [];
        }

        return response($this->responseCopy(), 200, ['Content-Type' => 'application/json']);
    }

    public function syncUser(Request $request)
    {
        try {
            $response = $this->mobi->SyncUser($request);

            $this->status = "true";
            $this->message = "Request sent successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = '';
            $this->data = $th->getMessage();
        }

        return response($this->responseCopy(), 200, ['Content-Type' => 'application/json']);
    }
    public function callBack(Request $request)
    {
        try {
            $response = $this->mobi->callback($request);

            $this->status = "true";
            $this->message = "request was pushed successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = '';
            $this->data = [];
        }

        return response($this->responseCopy(), 200, ['Content-Type' => 'application/json']);
    }

    public function unsubscribe(Request $request)
    {
        try {
            $response = $this->mobi->unsubscribeUrl($request);

            $this->status = "true";
            $this->message = "Request sent successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = '';
            $this->data = [];
        }
        return response($this->responseCopy(), 200, ['Content-Type' => 'application/json']);
    }

    public function sendSMS(Request $request)
    {
        try {
            $phone = Str::replace('966', '', $request->input('phone'));
            $user = User::where('phone_number', $phone)->first();
            $password = rand(10000000, 99999999);
            $user->password = bcrypt($password);
            $user->save();

            $request['message'] = $request->input('locale') == 'ar' ? 'شكرا لاستخدامك هدايا، يرجى استخدام كلمة المرور التالية لدخول الحساب:' : 'Thank you for Subscribing to Hidaya, please use the following password to enter your account: ';
            $request['password'] = $password;
            $request['username'] = strlen($user->phone_number) > 9 ? $user->phone_number : $user->phone_code . $user->phone_number;
            $request['dynamic'] = 1;
            $request['channelID'] = $request->channelID ?? $user->transactions()->latest()->first()->channel_id;

            $response = $this->mobi->sendSMS($request);

            $this->status = "true";
            $this->message = "Request sent successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = $th->getMessage();
            $this->data = [];
        }
        return response($this->responseCopy(), 200, ['Content-Type' => 'application/json']);
    }

    public function sendSMSTest(Request $request)
    {
        try {
            $request['phone'] = 1001260479815363;
            $user = User::where('phone_number', $request['phone'])->first();
            $password = rand(10000000, 99999999);
            $user->password = bcrypt($password);
            $user->save();

            $request['message'] = $request->input('locale') == 'ar' ? 'شكرا لاستخدامك هدايا، يرجى استخدام كلمة المرور التالية لدخول الحساب:' : 'Thank you for Subscribing to Hidaya, please use the following password to enter your account: ';
            $request['password'] = $password;
            $request['username'] = strlen($user->phone_number) > 9 ? $user->phone_number : $user->phone_code . $user->phone_number;
            $request['dynamic'] = 1;
            $request['channelID'] = $request->channelID ?? $user->transactions()->latest()->first()->channel_id;

            $response = $this->mobi->sendSMS($request);

            $this->status = "true";
            $this->message = "Request sent successfully";
            $this->data = $response;
        } catch (\Throwable $th) {
            $this->status = "false";
            $this->message = $th->getMessage();
            $this->data = [];
        }
        return response($this->responseCopy(), 200, ['Content-Type' => 'application/json']);
    }

    public function getIp(Request $request)
    {
        $forwarded = $request->header('X-Forwarded-For');
        $ip = $forwarded ? trim(explode(',', $forwarded)[0]) : $request->ip();

        return response()->json(['ip' => $ip]);
    }
}
