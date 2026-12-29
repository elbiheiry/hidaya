<?php

namespace App\Models;

use Auth;
use Illuminate\Database\Eloquent\Model;
use ReceiptValidator\iTunes\Validator as iTunesValidator;

class PlanPurchase extends Model
{
    public function getModel($limit=null, $offset=null, $search=null, $orderby=null, $order=null) {
        $q = self::where('id','>', 0);

        $orderby = $orderby ? $orderby : 'plan_purchases.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function($query) use ($search) {
                $query->where('plan_purchases.en_title', 'LIKE', '%' . $search . '%')
                ->orWhere('plan_purchases.ar_title', 'LIKE', '%' . $search . '%')
                ->orWhere('plan_purchases.en_description', 'LIKE', '%' . $search . '%')
                ->orWhere('plan_purchases.ar_description', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }
    
    public function planInfo(){
        return $this->belongsTo('\App\Models\Plan','plan_id');
    }
    
    public static function isPlanPurchase($user_id){
        $user = User::select('created_at')->find($user_id);
        if(strtotime($user->created_at)>strtotime('-30 days')){
            return 1;
        }else{
            $plan = PlanPurchase::where('user_id',$user_id)->orderBy('id','desc')->first();
            if(empty($plan)){
                return 0;
            }elseif(strtotime($plan->end_date)>=strtotime(date('Y-m-d'))){
                return 1;
            }else{
                if($plan->device_type=='IOS'){
                    PlanPurchase::iOsReceiptValidator($plan->receipt,1,$user_id);
                }else{
                    PlanPurchase::AndroidReceiptValidator($plan->receipt,1,$user_id);
                }
            }
            $count =  PlanPurchase::where('user_id',$user_id)->where('start_date','<=',date('Y-m-d'))->where('end_date','>=',date('Y-m-d'))->where('payment_status','SUCCESS')->count();
            return $count>0?1:0;
        }
    }

    public static function iOsReceiptValidator($receipt,$update=0,$user_id) {
        try{
            //$receipt = str_replace("%2B","+",$request->receipt);
            //$receiptBase64Data = $receipt;
            // ENDPOINT_SANDBOX ENDPOINT_PRODUCTION
            $validator = new iTunesValidator(iTunesValidator::ENDPOINT_PRODUCTION);
            $sharedSecret = config('app.ios_shared_secret');
            $response = $validator->setSharedSecret($sharedSecret)->setReceiptData($receipt)->validate();
            if ($response->isValid()) {
                $payment_status = 1;
                //echo 'Receipt is valid.' . PHP_EOL;
                //echo 'Receipt data = ' . print_r($response->getReceipt()) . PHP_EOL;
              
                foreach ($response->getLatestReceiptInfo() as $purchase) {
                    //echo 'getProductId: ' . $purchase->getProductId() . PHP_EOL;
                    //echo 'getTransactionId: ' . $purchase->getTransactionId() . PHP_EOL;

                    if ($purchase->getExpiresDate() != null) {
                        $expiryTimeMillis = $purchase->getExpiresDate()->toIso8601String();
                        $expiryTimeMillis = strtotime($expiryTimeMillis);
                        $expire_date = date('Y-m-d',$expiryTimeMillis);
                        $milliseconds = time();
                        if($expiryTimeMillis > $milliseconds) {
                            if($update==1){
                                PlanPurchase::userSubscriptionDateUpdate($user_id,$expire_date,$expiryTimeMillis);
                            }
                        }
                    }
                }
            } else {
                $payment_status = 0;
                /*echo 'Receipt is not valid.' . PHP_EOL;
                echo 'Receipt result code = ' . $response->getResultCode() . PHP_EOL;*/
            }
            return $payment_status;

            /*$response = $validator->setReceiptData($receiptBase64Data)->validate();
            $sharedSecret = env('IOS_SHARED_SECRET');

            $buildObj = $this->buildJSONReceiptObject($receipt,$sharedSecret);

            //Sandbox: https://sandbox.itunes.apple.com/verifyReceipt
            //Production: https://buy.itunes.apple.com/verifyReceipt
            $result_check = $this->makeRequest($userId, 'https://sandbox.itunes.apple.com/verifyReceipt', $buildObj);
            if($result_check['status'] == '21007'){
                $this->status = "false";
                $this->message = 'This receipt is from the test environment, but it was sent to the production environment for verification. Send it to the test environment instead.';
                $this->data = [];
                $this->response();
            }else if($result_check['status'] == '21008'){
                $this->status = "false";
                $this->message = 'This receipt is from the production environment, but it was sent to the test environment for verification. Send it to the production environment instead.';
                $this->data = [];
                $this->response();
            }

            $response = $validator->setSharedSecret($sharedSecret)
                ->setReceiptData($receiptBase64Data)
                ->validate(); // use setSharedSecret() if for recurring subscriptions

            if (!$response->isValid()) {
                //$response2['error_code'] = $response->getResultCode();
                $this->status = "false";
                $this->message = 'Payment failed due to receipt is not valid.';
                $this->data = [];
                $this->response();
            }*/
        } catch (\Exception $e){
            return 0;
        }
    }
    public static function AndroidReceiptValidator($receipt_data,$update=0,$user_id) {
        $receipt_data = json_decode($receipt_data);
        $google_secret = '{"type": "service_account", "project_id": "YOUR_PROJECT_ID","private_key_id": "YOUR_PRIVATE_KEY_ID","private_key": "YOUR_PRIVATE_KEY","client_email": "your-service-account@your-project.iam.gserviceaccount.com","client_id": "YOUR_CLIENT_ID","auth_uri": "https://accounts.google.com/o/oauth2/auth","token_uri": "https://oauth2.googleapis.com/token","auth_provider_x509_cert_url": "https://www.googleapis.com/oauth2/v1/certs","client_x509_cert_url": "YOUR_CERT_URL","universe_domain":"googleapis.com"}';

        $client = new \Google\Client();
        $client->setApplicationName('Hidaya');
        // $client->setAuthConfig(json_decode(env('GOOGLE_SECRET'),true));
        $client->setAuthConfig(json_decode($google_secret,true));

        $client->setScopes([\Google_Service_AndroidPublisher::ANDROIDPUBLISHER]);
        // For Auth2
        // $validator = new PlayValidator(new \Google_Service_AndroidPublisher($client));
        // For Service Account

        $googleAndroidPublisher = new \Google_Service_AndroidPublisher($client);
        $validator = new \ReceiptValidator\GooglePlay\Validator($googleAndroidPublisher);

        try {
            $response = $validator->setPackageName($receipt_data->packageName ?? "app.hidaya")
            ->setProductId($receipt_data->productId ?? "year")
            ->setPurchaseToken($receipt_data->purchaseToken)
            ->validateSubscription();
            $response = (array)$response;

            if(!is_null($response)) {
                foreach($response as $k=>$v){
                    $response = $v;
                }
                $expiryTimeMillis = $response->expiryTimeMillis;
                $expire_date = date('Y-m-d',$expiryTimeMillis/1000);
                $milliseconds = round(microtime(true) * 1000);

                if($expiryTimeMillis > $milliseconds) {
                    if($update==1){
                        PlanPurchase::userSubscriptionDateUpdate($user_id,$expire_date,$expiryTimeMillis);
                    }
                    return 1;
                }else {
                    return 0;
                }
            }else {
                return 0;
            }
        } catch (\Exception $e){
            return 0;
        }
    }

    public static function userSubscriptionDateUpdate($user_id,$date,$expiryTimeMillis) {
        $plan = PlanPurchase::where('user_id',$user_id)->orderBy('id','desc')->first();
        if(empty($plan)){
            $plan = new PlanPurchase;
            $plan->start_date = date('Y-m-d');
            $plan->payment_status = 'SUCCESS';
        }
        $plan->end_date = $date;
        $plan->save();
    }
}
