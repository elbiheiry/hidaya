<?php

namespace Tests\Unit;

use App\Lib\PushNotification;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Pushok\ApnsResponseInterface;
use RuntimeException;

class PushNotificationTest extends TestCase
{
    private $previousContainer;
    private $previousFacadeApplication;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousContainer = Container::getInstance();
        $this->previousFacadeApplication = Facade::getFacadeApplication();
        $container = new Container;
        Container::setInstance($container);
        Facade::setFacadeApplication($container);
        Facade::clearResolvedInstances();
        $container->instance('config', new Repository([
            'services' => ['firebase' => ['project_id' => 'test-project']],
        ]));
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Log::swap(new NullLogger);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->previousFacadeApplication);
        Container::setInstance($this->previousContainer);
        parent::tearDown();
    }

    public function testMultipleDevicesReceiveSeparateDataOnlyNotifications(): void
    {
        Http::fake(['*' => Http::response(['name' => 'accepted'])]);

        TestPushNotification::sendAndroidNotification(
            ['device-one', 'device-two', 'device-one'],
            ['title' => 'Approval', 'description' => 'Your reel was approved'],
            ['reel_id' => 12],
            'REEL_APPROVED'
        );

        Http::assertSentCount(2);
        foreach (['device-one', 'device-two'] as $token) {
            Http::assertSent(function (Request $request) use ($token) {
                $message = $request['message'];
                return $request->url() === 'https://fcm.googleapis.com/v1/projects/test-project/messages:send'
                    && $request->hasHeader('Authorization', 'Bearer test-access-token')
                    && $message['token'] === $token
                    && !array_key_exists('notification', $message)
                    && $message['data'] === [
                        'title' => 'Approval',
                        'body' => 'Your reel was approved',
                        'type' => 'REEL_APPROVED',
                        'custom_data' => '{"reel_id":12}',
                        'content_available' => '1',
                        'force-start' => '1',
                        'click_action' => 'FCM_PLUGIN_ACTIVITY',
                        'sound' => 'default',
                    ]
                    && $message['android'] === ['priority' => 'high']
                    && count(array_filter($message['data'], 'is_string')) === count($message['data']);
            });
        }
    }

    public function testSingleTokenAndTopicRemainSupported(): void
    {
        Http::fake(['*' => Http::response(['name' => 'accepted'])]);
        $message = ['title' => 'Title', 'description' => 'Body'];
        TestPushNotification::sendAndroidNotification('one-device', $message);
        TestPushNotification::sendAndroidNotification('users', $message, '', '', true);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => ($request['message']['token'] ?? null) === 'one-device');
        Http::assertSent(fn (Request $request) => ($request['message']['topic'] ?? null) === 'users');
        foreach (Http::recorded() as [$request]) {
            $this->assertArrayNotHasKey('notification', $request['message']);
            $this->assertSame(['priority' => 'high'], $request['message']['android']);
        }
    }

    public function testProviderRejectionDoesNotReportSuccessAndOtherDevicesAreAttempted(): void
    {
        Http::fakeSequence()
            ->push(['error' => ['status' => 'INVALID_ARGUMENT']], 400)
            ->push(['name' => 'accepted']);
        try {
            TestPushNotification::sendAndroidNotification(
                ['bad-device', 'good-device'],
                ['title' => 'Title', 'description' => 'Body']
            );
            $this->fail('FCM rejection must throw.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('not accepted by FCM', $exception->getMessage());
        }
        Http::assertSentCount(2);
    }

    public function testEmptyTargetListIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TestPushNotification::sendAndroidNotification([], ['title' => 'Title', 'description' => 'Body']);
    }

    public function testPermissionDeniedLogsProviderMessageAndTargetProject(): void
    {
        $providerMessage = 'Permission cloudmessaging.messages.create denied on resource.';
        Http::fake(['*' => Http::response([
            'error' => [
                'status' => 'PERMISSION_DENIED',
                'message' => $providerMessage,
            ],
        ], 403)]);
        $logger = $this->createMock(\Psr\Log\LoggerInterface::class);
        $logger->expects($this->once())->method('error')->with(
            'FCM rejected notification.',
            [
                'status' => 403,
                'reason' => 'PERMISSION_DENIED',
                'message' => $providerMessage,
                'project_id' => 'test-project',
                'code' => null,
            ]
        );
        Log::swap($logger);

        $this->expectException(RuntimeException::class);
        TestPushNotification::sendAndroidNotification(
            'one-device',
            ['title' => 'Title', 'description' => 'Body']
        );
    }

    public function testAppleSuccessIsAccepted(): void
    {
        $response = $this->createStub(ApnsResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        TestPushNotification::checkApple([$response], 1);
        $this->addToAssertionCount(1);
    }

    public function testAppleRejectionIsNotReportedAsSuccess(): void
    {
        $response = $this->createStub(ApnsResponseInterface::class);
        $response->method('getStatusCode')->willReturn(400);
        $response->method('getErrorReason')->willReturn('BadDeviceToken');
        $this->expectException(RuntimeException::class);
        TestPushNotification::checkApple([$response], 1);
    }

    public function testMissingAppleResponsesAreNotReportedAsSuccess(): void
    {
        $this->expectException(RuntimeException::class);
        TestPushNotification::checkApple([], 1);
    }

    public function testAndroidFailureDoesNotPreventAppleDelivery(): void
    {
        TestDeviceDispatch::$appleTokens = [];
        TestDeviceDispatch::$androidIsTopic = null;
        try {
            TestDeviceDispatch::dispatchDevices(collect([
                (object) ['device_id' => 'android-token', 'device_type' => 'ANDROID'],
                (object) ['device_id' => 'apple-token', 'device_type' => 'IOS'],
                (object) ['device_id' => 'apple-token', 'device_type' => 'IOS'],
            ]));
            $this->fail('Delivery failure must be surfaced.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Some push notifications failed', $exception->getMessage());
        }
        $this->assertSame(['apple-token'], TestDeviceDispatch::$appleTokens);
        $this->assertFalse(TestDeviceDispatch::$androidIsTopic);
    }

    public function testNoEligibleDevicesDoesNotReportSuccess(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No registered devices');
        TestDeviceDispatch::dispatchDevices(collect());
    }

    public function testConnectionFailureDoesNotSkipRemainingAndroidDevices(): void
    {
        $calls = 0;
        Http::fake(function () use (&$calls) {
            if (++$calls === 1) {
                throw new \Illuminate\Http\Client\ConnectionException('Test network failure');
            }
            return Http::response(['name' => 'accepted']);
        });
        try {
            TestPushNotification::sendAndroidNotification(
                ['first-device', 'second-device'],
                ['title' => 'Title', 'description' => 'Body']
            );
            $this->fail('Connection failure must be surfaced.');
        } catch (RuntimeException $exception) {
            $this->assertSame(2, $calls);
        }
    }
}

class TestDeviceDispatch extends PushNotification
{
    public static array $appleTokens = [];
    public static ?bool $androidIsTopic = null;

    public static function sendAndroidNotification($target, $message, $data = '', $type = "", $isTopic = false)
    {
        self::$androidIsTopic = $isTopic;
        throw new RuntimeException('Test FCM failure');
    }

    public static function sendAlertMsg($device_tokens, $message, $dictionary = '', $type = '', $sound = '', $silent = 0)
    {
        self::$appleTokens = $device_tokens;
        return true;
    }

    public static function dispatchDevices(Collection $devices): void
    {
        parent::notifyDevices($devices, ['title' => 'Title', 'description' => 'Body'], '', 'TEST');
    }
}

class TestPushNotification extends PushNotification
{
    public static function getAccessToken()
    {
        return 'test-access-token';
    }

    public static function checkApple(array $responses, int $expected): void
    {
        parent::validateApnsResponses($responses, $expected);
    }
}
