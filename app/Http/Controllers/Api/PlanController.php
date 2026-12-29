<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Auth;
use ReceiptValidator\iTunes\Validator as iTunesValidator;
use App\Models\Plan;
use App\Models\PlanPurchase;

class PlanController extends ApiController {

    public function __construct() {
        if (isset(getallheaders()['lang']))
            \App::setLocale(getallheaders()['lang']);
        elseif(isset(getallheaders()['Lang']))
            \App::setLocale(getallheaders()['Lang']);
    }

    public function getPlanList(Request $request) {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            // 'plan_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = \App::getLocale();
                $select_field = "id,".$locale."_title as title,".$locale."_description as description,gcc_amount,egypt_amount,other_amount,discount,validity";
                $data = Plan::selectRaw($select_field)->with('purchase')
                    ->where(['status'=>1])->orderBy('validity','asc')
                    ->get();
                if (isset($data[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.plan.success');
                    $this->data = $data;
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.plan.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage().$ex->getLine();
            }
        }
        $this->response();
    }

    public function purchasePlan(Request $request) {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'plan_id' => 'required',
            'transaction_id' => 'required',
            'receipt' => 'required',
            'device_type' => 'required',
            'currency' => 'required',
            'device_id' => 'required',
            'payment_amount' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $receipt = json_decode($request->receipt);
                $plan_info = Plan::find($request->plan_id);
                $payment_status = "SUCCESS";
                $receipt = $request->receipt;
                if($request->device_type == 'ios' || $request->device_type == 'IOS'){
                    $resp = PlanPurchase::iOsReceiptValidator($request->receipt);
                        //pr($resp,1);
                        if($resp==0){
                            $payment_status = "FAILED";
                        }else{
                            $payment_status = "SUCCESS";
                        }
                }else{
                    if(!empty($receipt)) {
                        $resp = PlanPurchase::AndroidReceiptValidator($request->receipt);
                        //pr($resp,1);
                        if($resp==0){
                            $payment_status = "FAILED";
                        }else{
                            $payment_status = "SUCCESS";
                        }
                    }
                }

                $purchase = new PlanPurchase;
                $purchase->user_id = Auth::user()->id;
                $purchase->plan_id = $request->plan_id;
                $purchase->start_date = date('Y-m-d');
                $purchase->end_date = $plan_info->validity>0 ? date('Y-m-d',strtotime('+'.$plan_info->validity.' month')):NULL;
                $purchase->transaction_id = isset($request->transaction_id)?$request->transaction_id:'';
                $purchase->payment_time = date("Y-m-d H:i:s");
                $purchase->device_type = $request->device_type;
                $purchase->device_id = $request->device_id;
                $purchase->receipt = $receipt;
                $purchase->payment_status = $payment_status;
                $purchase->payment_amount = $request->payment_amount;
                $purchase->currency = $request->currency;
                $purchase->save();
                $this->status = "true";
                if($payment_status=="SUCCESS"){
                    $this->message = trans('api_common.plan.purchase');
                }else{
                    $this->message = 'Payment failed due to receipt is not valid.';
                }
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage().$ex->getLine();
            }
        }
        $this->response();
    }

    /*public function purchasePlan(Request $request) {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'plan_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $plan_info = Plan::find($request->plan_id);
                $purchase = new PlanPurchase;
                $purchase->user_id = Auth::user()->id;
                $purchase->plan_id = $request->plan_id;
                $purchase->start_date = date('Y-m-d');
                $purchase->end_date = $plan_info->validity>0 ? date('Y-m-d',strtotime('+'.$plan_info->validity.' month')):NULL;
                $purchase->transaction_id = isset($request->transaction_id)?$request->transaction_id:'';
                $purchase->save();
                $this->status = "true";
                $this->message = trans('api_common.plan.purchase');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage().$ex->getLine();
            }
        }
        $this->response();
    }*/

    public function planHistory(Request $request) {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            // 'plan_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = \App::getLocale();
                $select_field = "id,".$locale."_title as title,".$locale."_description as description,gcc_amount,egypt_amount,other_amount,discount,validity";
                $plans = PlanPurchase::with([
                            'planInfo' => function($query) use ($select_field) {
                                $query->selectRaw($select_field);
                            }
                        ])->where('user_id',Auth::user()->id)->orderBy('id','desc')->paginate(10);
                if (isset($plans[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.plan.history_success');
                    $this->data = $plans;
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.plan.history_not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage().$ex->getLine();
            }
        }
        $this->response();
    }

    public function planStop(Request $request) {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'plan_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $plan_info = Plan::find($request->plan_id);
                $purchase = PlanPurchase::where('plan_id',$request->plan_id)->where('user_id',Auth::user()->id)->where('end_date','>=',date('Y-m-d'))->first();
                if(!empty($purchase)){
                    $purchase->is_stop=1;
                    $purchase->save();
                    $this->status = "true";
                    $this->message = trans('api_common.plan.stop');
                    $this->data = [];
                }else{
                    $this->status = "false";
                    $this->message = trans('api_common.plan.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage().$ex->getLine();
            }
        }
        $this->response();
    }

}
