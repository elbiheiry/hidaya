<?php

namespace App\Lib;

use Pushok\Client;
use Pushok\Payload;
use Pushok\AuthProvider;
use Pushok\Notification;
use Pushok\Payload\Alert;
use App\Models\UserDevices;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Google_Client;
use RuntimeException;

class PushNotification
{

    public $live = false;

    public static  function sendAlertMsg($device_tokens, $message, $dictionary = '', $type = '', $sound = '', $silent = 0)
    {
        // dd($device_tokens);
        $options = [
            'key_id' => config('services.apns.key_id'),
            'team_id' => config('services.apns.team_id'),
            'app_bundle_id' => config('services.apns.bundle_id'),
            'private_key_path' => config('services.apns.private_key_path'),
            'private_key_secret' => null // Private key secret
        ];

        $authProvider = AuthProvider\Token::create($options);

        $alert = Alert::create()->setTitle($message['title']);
        $alert = $alert->setBody($message['description']);

        $body = array(
            'alert' => $message['description'],
            'dictionary' => $dictionary,
            'type' => $type,
            'sound' => "default",
            'badge' => 1,
            "content-available" => 1
        );

        $payloadd = json_encode($body);

        $payload = Payload::create()->setAlert($alert);

        //set notification sound to default
        $payload->setSound('default');
        // $payload->setContentAvailability(true);

        //add custom value to your notification, needs to be customized

        $payload->setCustomValue('data', $payloadd);

        $notifications = [];
        foreach ($device_tokens as $deviceToken) {
            $notifications[] = new Notification($payload, $deviceToken);
        }

        $client = new Client($authProvider, config('services.apns.production'));
        $client->addNotifications($notifications);

        $responses = $client->push(); // returns an array of ApnsResponseInterface (one Response per Notification)
        self::validateApnsResponses($responses, count($notifications));
        return true;
    }

    protected static function validateApnsResponses(array $responses, int $expected): void
    {
        $failed = count($responses) !== $expected;
        foreach ($responses as $response) {
            if ($response->getStatusCode() !== 200) {
                $failed = true;
                Log::error('APNs rejected notification.', [
                    'status' => $response->getStatusCode(),
                    'reason' => $response->getErrorReason(),
                ]);
            }
        }
        if ($failed) {
            throw new RuntimeException('Some iOS notifications were not accepted by APNs. Check the application log.');
        }
    }

    public static function sendIOSAuthNotification($reg_id, $message, $data = '', $type = "")
    {
        $authKey = base_path("public/AuthKey_SU235MQ2VM.p8");
        $teamId = 'P3MD5K99ZZ';
        $tokenId = 'SU235MQ2VM';
        $bundleId = 'com.hidaya.iosapp.libya2';
        $devToken = 'YOUR_APNS_DEVICE_TOKEN';

        $notification_payload = [
            'alert' => [
                'title' => "Hello local",
                'body' => "Hello from  local Hidaya"
            ]
        ];
        $production = false;
        $token_key = file_get_contents($authKey);

        $jwt_header = [
            'alg' => 'ES256',
            'kid' => $tokenId
        ];

        $jwt_payload = [
            'iss' => $teamId,
            'iat' => time()
        ];

        $raw_token_data = PushNotification::b64($jwt_header, true) . "." . PushNotification::b64($jwt_payload, true);
        $signature = '';
        openssl_sign($raw_token_data, $signature, $token_key, 'SHA256');
        $jwt = $raw_token_data . "." . PushNotification::b64($signature);

        $request_body = json_encode($notification_payload);
        $endpoint = $production ? 'https://api.push.apple.com/3/device' : 'https://api.development.push.apple.com/3/device';
        foreach ($reg_id as $devToken) {
            $url = "$endpoint/$devToken";
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POSTFIELDS => $request_body,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2_0,
                CURLOPT_HTTPHEADER => [
                    "content-type: application/json",
                    "authorization: bearer $jwt",
                    "apns-topic: $bundleId"
                ]
            ]);
            $response = curl_exec($ch);
            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
        }
        header('Content-Type: text/plain');

        echo "-----";
        echo "HTTP Code: $httpcode\n";
        echo "cURL Error: " . var_export($err, true) . "\n";
        echo "Response: \n$response\n";
    }
    public static function b64($raw, $json = false)
    {
        if ($json) $raw = json_encode($raw);
        return str_replace('=', '', strtr(base64_encode($raw), '+/', '-_'));
    }
    public static function sendIOSNotification($device_tokens, $message, $data = '')
    {

        $passphrase = 'kweeke123';
        $pem = base_path("public/push.pem");
        //$apns_url = 'gateway.push.apple.com';
        $apns_url = 'gateway.sandbox.push.apple.com';

        $ctx = stream_context_create();
        stream_context_set_option($ctx, 'ssl', 'local_cert', $pem);
        stream_context_set_option($ctx, 'ssl', 'passphrase', $passphrase);
        //stream_context_set_option($ctx, 'ssl', 'local_cert', APPPATH.'services/YachtMe_APN_Dis_Certificates.pem');

        $fp = stream_socket_client('ssl://' . $apns_url . ':2195', $err, $errstr, 60, STREAM_CLIENT_CONNECT | STREAM_CLIENT_PERSISTENT, $ctx);
        if (!$fp) {
            exit("Failed to connect: $err $errstr" . PHP_EOL);
        }
        $body['aps'] = array(
            'alert' => array(
                'title' => $message['title'],
                'body' => $message['description'],
            ),
            'data' => $data,
            'sound' => 'default',
            'badge' => 1
        );
        // Encode the payload as JSON
        $payload = json_encode($body);
        foreach ($device_tokens as $device_token) {
            // Build the binary notification
            $msg = chr(0) . pack('n', 32) . pack('H*', $device_token) . pack('n', strlen($payload)) . $payload;
            // Send it to the server
            $result = fwrite($fp, $msg, strlen($msg));
        }
        // Close the connection to the server
        fclose($fp);
    }

    public static function sendAndroidNotification($target, $message, $data = '', $type = "", $isTopic = false)
    {
        $targets = is_array($target) ? array_values(array_unique($target)) : [$target];
        if ($targets === []) {
            throw new \InvalidArgumentException('At least one Android notification target is required.');
        }
        $accessToken = static::getAccessToken();
        $targetKey = $isTopic ? 'topic' : 'token';

        $notificationData = [
            "message" => [
                // $targetKey => $target,
                "data" => [
                    "title" => $message['title'],
                    "body" => $message['description'],
                    "type" => (string) $type,
                    "custom_data" => is_string($data) ? $data : json_encode($data, JSON_THROW_ON_ERROR),
                    "content_available" => "1",
                    "force-start" => "1",
                    "click_action" => "FCM_PLUGIN_ACTIVITY",
                    "sound" => "default"
                ],
                "android" => [
                    "priority" => "high",
                ]
            ]
        ];

        $failed = false;
        $result = '';
        foreach ($targets as $recipient) {
            if (!is_string($recipient) || trim($recipient) === '') {
                throw new \InvalidArgumentException('Android notification targets must be non-empty strings.');
            }
            $notificationData['message'][$targetKey] = $recipient;
            try {
                $response = Http::withToken($accessToken)->timeout(30)->post(
                    'https://fcm.googleapis.com/v1/projects/' . config('services.firebase.project_id') . '/messages:send',
                    $notificationData
                );
            } catch (ConnectionException $exception) {
                $failed = true;
                Log::error('FCM connection failed.');
                continue;
            }
            $result = $response->body();
            if (!$response->successful()) {
                $failed = true;
                Log::error('FCM rejected notification.', [
                    'status' => $response->status(),
                    'reason' => $response->json('error.status'),
                    'message' => $response->json('error.message'),
                    'project_id' => config('services.firebase.project_id'),
                    'code' => $response->json('error.details.0.errorCode'),
                ]);
            }
        }
        if ($failed) {
            throw new RuntimeException('Some Android notifications were not accepted by FCM. Check the application log.');
        }
        return $result;
    }

    public static function getAccessToken()
    {
        // Path to the service account key file (the JSON file you downloaded)
        $serviceAccountPath = config('services.firebase.credentials');

        // Create a new Google client instance
        $client = new Google_Client();
        $client->setAuthConfig($serviceAccountPath);

        // Set the required scopes for Firebase Cloud Messaging
        $client->addScope('https://www.googleapis.com/auth/cloud-platform');

        // Generate and return the OAuth 2.0 access token
        if ($client->isAccessTokenExpired()) {
            $client->fetchAccessTokenWithAssertion();
        }

        $token = $client->getAccessToken();
        if (empty($token['access_token'])) {
            Log::error('FCM authentication failed to produce an access token.');
            throw new RuntimeException('Firebase authentication failed. Check the service account configuration.');
        }
        return $token['access_token'];
    }

    public static function subscribeToTopic(array $tokens, $topic)
    {
        $url = "https://iid.googleapis.com/iid/v1:batchAdd";

        $headers = [
            'Authorization: Bearer ' . self::getAccessToken(),
            'Content-Type: application/json',
            'access_token_auth: true'
        ];

        $data = [
            'to' => "/topics/" . $topic,
            'registration_tokens' => $tokens // array, ["fsa...", "fffd..."]
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

        $result = curl_exec($ch);
        curl_close($ch);
        return json_decode($result, true);
    }

    public static function NotifyAll($users, $message = [], $data = "", $type = "")
    {
        $users = is_array($users) ? $users : explode(',', $users);
        self::notifyDevices(self::eligibleDevices()->whereIn('user_id', $users)->get(), $message, $data, $type);
    }

    public static function adminNotifyAll($message = [], $data = "", $type = "")
    {
        self::notifyDevices(self::eligibleDevices()->get(), $message, $data, $type);
    }

    private static function eligibleDevices(): Builder
    {
        return UserDevices::query()
            ->join('users', 'users.id', '=', 'user_id')
            ->whereIn('device_type', ['ANDROID', 'IOS'])
            ->whereNotNull('device_id')
            ->where('device_id', '!=', '')
            ->where('device_id', '!=', 'simulator')
            ->where('users.notification_permissions', 1)
            ->select('user_devices.device_id', 'user_devices.device_type');
    }

    protected static function notifyDevices(Collection $devices, $message, $data, $type): void
    {
        if ($devices->isEmpty()) {
            Log::warning('No eligible devices found for push notification.', ['type' => $type]);
            throw new RuntimeException('No registered devices with notification permission were found.');
        }
        $failed = false;
        foreach (['ANDROID', 'IOS'] as $platform) {
            $tokens = $devices->where('device_type', $platform)->pluck('device_id')->unique()->values()->all();
            if ($tokens === []) {
                continue;
            }
            try {
                if ($platform === 'ANDROID') {
                    static::sendAndroidNotification($tokens, $message, $data, $type, false);
                } else {
                    static::sendAlertMsg($tokens, $message, $data, $type);
                }
            } catch (RuntimeException | ConnectionException $exception) {
                $failed = true;
                Log::error('Push notification delivery failed.', [
                    'platform' => $platform,
                    'exception' => get_class($exception),
                ]);
            }
        }
        if ($failed) {
            throw new RuntimeException('Some push notifications failed. Check the application log for provider errors.');
        }
    }
}
