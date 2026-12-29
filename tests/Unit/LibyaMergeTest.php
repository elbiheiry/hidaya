<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\PagesController;
use App\Jobs\UploadPlaylistAudioFile;
use App\Models\GuestLogin;
use App\Models\Playlist;
use App\Models\User;
use App\Models\Verse;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class LibyaMergeTest extends TestCase
{
    protected function setUp(): void
    {
        // User constructs DigiMatrix directly; isolate its alias from all other tests.
        class_alias(LibyaDigiMatrixStub::class, 'App\Services\DigiMatrix');

        parent::setUp();

        config([
            'database.default' => 'libya_merge_test',
            'database.connections.libya_merge_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
            'cache.default' => 'array',
        ]);
        Carbon::setTestNow(Carbon::parse('2026-10-20 12:00:00'));
        LibyaDigiMatrixStub::$details = [
            'success' => ['details' => [
                'status' => 'active',
                'expiration_date' => now()->addDays(3)->toDateTimeString(),
            ]],
        ];

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable();
            $table->string('phone_code')->default('218');
            $table->string('phone_number')->nullable();
            $table->string('password')->nullable();
            $table->integer('role_id')->default(2);
            $table->integer('is_deleted')->default(0);
            $table->integer('status')->default(1);
            $table->timestamps();
        });
        Schema::create('guest_logins', function (Blueprint $table) {
            $table->id();
            $table->string('device_unique_id');
            $table->boolean('is_skipped')->default(false);
            $table->timestamps();
        });
        Schema::create('oauth_access_tokens', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id');
        });
        $this->app->instance('request', Request::create('/', 'GET', [
            'device_unique_id' => 'libya-test-device',
        ]));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::disconnect('libya_merge_test');

        parent::tearDown();
    }

    public function testCarrierAccessStillUsesLibyanPhoneAndExpiry(): void
    {
        $user = $this->user();

        $this->assertSame(1, $user->isPlanPurchase());
        $this->assertSame(['218912345678'], LibyaDigiMatrixStub::$phones);

        LibyaDigiMatrixStub::$details['success']['details']['status'] = 'cancel';
        $this->assertSame(1, $user->isPlanPurchase());

        LibyaDigiMatrixStub::$details['success']['details']['expiration_date'] = now()->subSecond()->toDateTimeString();
        $this->assertSame(0, $user->isPlanPurchase());
    }

    public function testFailedCarrierResponsesDoNotGrantAccess(): void
    {
        $user = $this->user();

        foreach (['error', 'failed'] as $key) {
            LibyaDigiMatrixStub::$details = [$key => 'Not subscribed'];
            $this->assertSame(0, $user->isPlanPurchase());
            $this->assertFalse($user->expiration_date());
        }
    }

    public function testTokenExpiryStillFollowsDigiMatrix(): void
    {
        $user = $this->user();
        $user->setTokenExpiration();

        $this->assertTrue(now()->add(Passport::personalAccessTokensExpireIn())->equalTo(now()->addDays(3)));
    }

    public function testProfileUsesCarrierAccessNotAppStorePurchases(): void
    {
        Auth::setUser($this->user());
        $controller = $this->controller();
        $controller->getProfile(request());

        $this->assertSame('true', $controller->status);
        $this->assertSame(1, $controller->data->is_plan_purchase);
        $this->assertSame(['218912345678'], LibyaDigiMatrixStub::$phones);
    }

    public function testLoginStillRequiresPhoneAndEightCharacterPassword(): void
    {
        $controller = $this->controller();
        $controller->login(Request::create('/api/login', 'POST', [
            'email' => 'libya-test@example.test',
            'password' => 'password',
            'device_type' => 'ANDROID',
            'device_id' => 'libya-test-device',
        ]));
        $this->assertSame('false', $controller->status);
        $this->assertStringContainsString('phone', $controller->message);

        $controller->login(Request::create('/api/login', 'POST', [
            'phone_number' => '912345678',
            'password' => 'short',
            'device_type' => 'ANDROID',
            'device_id' => 'libya-test-device',
        ]));
        $this->assertSame('false', $controller->status);
        $this->assertStringContainsString('password', $controller->message);
        $this->assertSame([], LibyaDigiMatrixStub::$phones);
    }

    public function testHomeKeepsCarrierAccessAndThirtyDayGuestExpiry(): void
    {
        $this->createHomeTables();
        $user = $this->user();
        Auth::setUser($user);
        $this->app->setLocale('en');
        Cache::put("home_{$user->id}_en", ['iOSAppVersionString' => '9.5'], 60);
        $guest = GuestLogin::create([
            'device_unique_id' => 'libya-test-device',
            'created_at' => Carbon::now()->subDays(10),
        ]);
        $controller = $this->controller();
        $data = $controller->userHomeData(request())->getData(true)['data'];

        $this->assertSame(1, $data['is_plan_purchase']);
        $this->assertArrayNotHasKey('is_subscribed_before', $data);
        $this->assertSame(url('/book_k.pdf'), $data['quranPdfUrl']);
        $this->assertSame('9.5', $data['iOSAppVersionString']);
        $this->assertSame('false', $data['guest_expire']);
        $this->assertSame(9.5, config('constants.force_update_ios'));
        $this->assertSame(9.5, config('constants.force_update_android'));

        $guest->update(['created_at' => Carbon::now()->subDays(31)]);
        $data = $controller->userHomeData(request())->getData(true)['data'];
        $this->assertSame('true', $data['guest_expire']);
    }

    public function testConnexCallbacksPreservePhoneNormalizationAndAccountLifecycle(): void
    {
        $user = $this->user();
        $controller = new CheckoutController(new LibyaDigiMatrixStub);
        $phone = '2180912345678';
        $response = $controller->subscribe(Request::create('/', 'POST', ['msisdn' => $phone]));

        $this->assertSame('00', $response->getData(true)['messageCode']);
        $this->assertSame('218912345678', LibyaDigiMatrixStub::$sms[0]['phone']);
        $this->assertTrue(Hash::check(LibyaDigiMatrixStub::$sms[0]['password'], $user->fresh()->password));

        DB::table('oauth_access_tokens')->insert(['id' => 'test-token', 'user_id' => $user->id]);
        foreach ([
            'unsubscribeNotification' => ['cancel_date' => '2026-10-20', 'cancel_by' => 'test'],
            'reactivate' => ['reactivate_date' => '2026-10-20', 'reactivate_by' => 'test'],
            'renewal' => [
                'debit_date' => '2026-10-20', 'expiration_date' => '2026-10-23',
                'transaction_id' => 'test', 'conversation_id' => 'test', 'amount' => 1,
            ],
        ] as $method => $fields) {
            $response = $controller->$method(Request::create('/', 'POST', $fields + [
                'msisdn' => $phone, 'service_name' => 'test',
            ]));
            $this->assertSame('00', $response->getData(true)['messageCode']);
            $this->assertEquals($method === 'unsubscribeNotification' ? 2 : 1, $user->fresh()->status);
            $this->assertEquals($method === 'unsubscribeNotification' ? 1 : 0, $user->fresh()->is_deleted);
        }
        $this->assertSame(0, DB::table('oauth_access_tokens')->count());
    }

    public function testCheckoutAndExistingLibyaAppAssociationsRemainAvailable(): void
    {
        $routes = Route::getRoutes();
        foreach ([
            'auth-login' => 'authLogin', 'protectedScript' => 'protectedScript',
            'login' => 'login', 'confirm-login' => 'loginConfirm',
            'unsubscribe' => 'unsubscribe', 'unsubscribe-confirm' => 'unsubscribeConfirm',
            'send-sms-template' => 'sendSMSTemplate',
            'subscription-activation' => 'subscriptionActivation',
            'subscription-activation-confirm' => 'subscriptionActivationConfirm',
            'notification/subscribe' => 'subscribe',
            'notification/unsubscribe' => 'unsubscribeNotification',
            'notification/reactivate' => 'reactivate', 'notification/renewal' => 'renewal',
        ] as $path => $method) {
            $route = $routes->match(Request::create('/api/checkout/' . $path, 'POST'));
            $this->assertStringEndsWith('CheckoutController@' . $method, $route->getActionName());
        }
        $apple = $routes->match(Request::create('/api/apple-app-site-association'))->run();
        $android = $routes->match(Request::create('/api/asset-links'))->run();
        $this->assertSame('K3R975VS5B.com.hidaya.iosapp.libya', $apple['applinks']['details'][0]['appID']);
        $this->assertSame('app.hidayalibya', $android[0]['target']['package_name']);
    }

    public function testNewDeepLinksUseMastersMainAppAsChosen(): void
    {
        $routes = Route::getRoutes();
        $this->assertTrue($routes->hasNamedRoute('deeplink'));
        $this->assertTrue($routes->hasNamedRoute('deeplink.content'));
        $apple = $routes->match(Request::create('/.well-known/apple-app-site-association'))->run();
        $this->assertSame('K3R975VS5B.com.hidaya.iosapp', $apple->getData(true)['applinks']['details'][0]['appID']);

        $request = Request::create('/app/reel/7?source=test');
        $request->headers->set('User-Agent', 'Android');
        $view = (new PagesController)->deepLink($request, 'reel', '7');
        $this->assertSame('hidaya://reel/7?source=test', $view->getData()['appDeepLink']);
        $this->assertSame('https://play.google.com/store/apps/details?id=app.hidaya', $view->getData()['storeUrl']);
    }

    public function testIncomingVerseObserverPopulatesSearchFields(): void
    {
        Schema::create('verses', function (Blueprint $table) {
            $table->id();
            $table->text('ar_title');
            $table->text('search_title')->nullable();
            $table->text('search_title_no_tashkeel')->nullable();
            $table->text('search_title_ngrams')->nullable();
            $table->timestamps();
        });
        $verse = Verse::create(['ar_title' => "\u{0627}\u{0644}\u{0652}\u{062D}\u{064E}\u{0645}\u{0652}\u{062F}"])->fresh();

        $this->assertNotEmpty($verse->search_title);
        $this->assertSame(normalizedArabic($verse->ar_title), $verse->search_title);
        $this->assertSame(removeTashkeel($verse->search_title), $verse->search_title_no_tashkeel);
        $this->assertSame(generateNGrams($verse->search_title), $verse->search_title_ngrams);
    }

    public function testLargeRadioUploadPreservesBytesAndPlaylistStation(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            '*/station/42/files' => Http::response(['id' => 99]),
            '*/station/42/file/99' => Http::response([]),
        ]);
        $playlist = new Playlist(['station_id' => 42, 'playlist_id' => 7]);
        $payload = str_repeat('libya-audio-', 700001);
        $file = tempnam(sys_get_temp_dir(), 'libya-merge-');
        $this->assertNotFalse($file);

        try {
            file_put_contents($file, $payload);
            (new UploadPlaylistAudioFile($playlist, $file))->handle();

            Http::assertSent(fn (ClientRequest $request) =>
                $request->method() === 'POST'
                && str_ends_with($request->url(), '/station/42/files')
                && $request['file'] === base64_encode($payload)
            );
            Http::assertSent(fn (ClientRequest $request) =>
                $request->method() === 'PUT'
                && str_ends_with($request->url(), '/station/42/file/99')
                && $request['playlists'] === [7]
            );
            Http::assertSentCount(2);
        } finally {
            unlink($file);
        }
    }

    private function user(): User
    {
        return User::create([
            'email' => 'libya-test@example.test', 'phone_code' => '218', 'phone_number' => '912345678',
        ]);
    }

    private function controller(): UserController
    {
        return new class extends UserController
        {
            public function __construct() {}

            public function response() {}
        };
    }

    private function createHomeTables(): void
    {
        Schema::create('reciters', function (Blueprint $table) {
            $table->id();
            $table->string('en_title');
            $table->string('en_description');
            $table->string('image')->nullable();
            $table->boolean('is_favourite');
            $table->boolean('status');
        });
        Schema::create('reels', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->boolean('status');
        });
        foreach (['reel_reports', 'reel_likes', 'reel_views', 'reel_comments'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('reel_id');
                $table->unsignedBigInteger('user_id');
                $table->string('type')->nullable();
            });
        }
        Schema::create('streams', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
        });
    }
}

class LibyaDigiMatrixStub
{
    public static array $details = [];
    public static array $phones = [];
    public static array $sms = [];

    public function subscriberDetails($request): array
    {
        self::$phones[] = $request->phone;

        return self::$details;
    }

    public function sendSMS($request): array
    {
        self::$sms[] = $request;

        return ['success' => true];
    }
}
