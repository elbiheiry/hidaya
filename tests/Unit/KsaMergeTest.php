<?php

namespace Tests\Unit;

use App\Enums\Subscriber;
use App\Http\Controllers\Api\UserController;
use App\Jobs\UploadPlaylistAudioFile;
use App\Models\GuestLogin;
use App\Models\Playlist;
use App\Models\User;
use App\Models\UserTransaction;
use App\Models\Verse;
use App\Services\MobiMind;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Passport;
use Tests\TestCase;

class KsaMergeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'ksa_merge_test',
            'database.connections.ksa_merge_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
            'cache.default' => 'array',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-19 12:00:00'));

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->string('phone_number')->nullable();
            $table->integer('role_id')->default(2);
            $table->integer('is_deleted')->default(0);
            $table->integer('status')->default(0);
            $table->timestamps();
        });

        Schema::create('guest_logins', function (Blueprint $table) {
            $table->id();
            $table->string('device_unique_id');
            $table->timestamps();
        });

        Schema::create('user_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('user_id');
            $table->string('status');
            $table->unsignedBigInteger('channel_id')->nullable();
            $table->dateTime('end_at')->nullable();
            $table->timestamps();
        });

        $this->app->instance('request', Request::create('/', 'GET', [
            'device_unique_id' => 'ksa-test-device',
        ]));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::disconnect('ksa_merge_test');

        parent::tearDown();
    }

    public function testCarrierSubscriptionStatusesAndChannelArePreserved(): void
    {
        $user = User::create(['email' => 'ksa-test@example.test']);

        foreach (['ACT-SB', 'FSC-BL', 'RSC-BL'] as $status) {
            $user->transactions()->delete();
            $user->transactions()->create([
                'status' => $status,
                'channel_id' => 99944043,
                'end_at' => now()->subDay(),
            ]);

            $this->assertSame(1, $user->isPlanPurchase());
            $this->assertSame(1, $user->isPlanPurchaseForLP());
            $this->assertEquals(99944043, $user->getChannelID());
        }
    }

    public function testSyncUserCreatesAnActiveTransactionForTheSpecialPhoneOnlyOnce(): void
    {
        User::create([
            'email' => 'special-phone@example.test',
            'phone_number' => '512345678',
        ]);
        $mobiMind = new MobiMind();
        $request = Request::create('/api/mobimind/sync-user', 'POST', [
            'phone' => '512345678',
        ]);

        $response = $mobiMind->SyncUser($request);

        $this->assertSame('active', $response['transaction']['status']);
        $this->assertSame(Subscriber::ACTIVE->value, UserTransaction::first()->status);
        $this->assertSame(1, $response['user']['is_plan_purchase']);
        $this->assertSame(1, UserTransaction::count());

        $mobiMind->SyncUser($request);

        $this->assertSame(1, UserTransaction::count());
    }

    public function testCancelledSubscriptionKeepsAccessOnlyUntilItsEndDate(): void
    {
        $user = User::create(['email' => 'ksa-test@example.test']);
        $transaction = $user->transactions()->create([
            'status' => 'DCT-SB',
            'channel_id' => 99944043,
            'end_at' => now()->addDay(),
        ]);

        $this->assertSame(1, $user->isPlanPurchase());
        $this->assertSame(0, $user->isPlanPurchaseForLP());
        $this->assertNull($user->getChannelID());

        $transaction->update(['end_at' => now()->subSecond()]);

        $this->assertSame(0, $user->isPlanPurchase());
        $this->assertTrue($user->transactions()->exists());
    }

    public function testGuestAccessStillExpiresAfterFiveDays(): void
    {
        $user = User::create(['email' => 'ksa-test@example.test']);
        $guest = GuestLogin::create([
            'device_unique_id' => 'ksa-test-device',
            'created_at' => now()->subDays(5),
        ]);

        $this->assertSame(1, $user->isPlanPurchase());

        $guest->update(['created_at' => now()->subDays(6)]);

        $this->assertSame(0, $user->isPlanPurchase());
    }

    public function testProfileUsesCarrierTransactionsWithoutAppStorePurchases(): void
    {
        $user = User::create(['email' => 'ksa-test@example.test']);
        $user->transactions()->create([
            'status' => 'ACT-SB',
            'channel_id' => 99944043,
            'end_at' => now()->addDay(),
        ]);
        Auth::setUser($user);

        $controller = $this->controller();
        $controller->getProfile(request());

        $this->assertSame('true', $controller->status);
        $this->assertSame(1, $controller->data->is_plan_purchase);
        $this->assertEquals(99944043, $controller->data->channel_id);
    }

    public function testTokenExpiryStillFollowsTheCarrierSubscription(): void
    {
        $user = User::create(['email' => 'ksa-test@example.test']);
        $expiresAt = now()->addDays(3);
        $user->transactions()->create([
            'status' => 'ACT-SB',
            'end_at' => $expiresAt,
        ]);
        $previousExpiry = Passport::$personalAccessTokensExpireIn;

        try {
            $user->setTokenExpiration();

            $this->assertTrue(now()->add(Passport::personalAccessTokensExpireIn())->equalTo($expiresAt));
        } finally {
            Passport::$personalAccessTokensExpireIn = $previousExpiry;
        }
    }

    public function testTokenExpiryUsesTheDefaultLifetimeWhenSubscriptionHasNoEndDate(): void
    {
        $user = User::create(['email' => 'ksa-test@example.test']);
        $user->transactions()->create([
            'status' => Subscriber::ACTIVE->value,
        ]);
        $previousExpiry = Passport::$personalAccessTokensExpireIn;
        $expectedExpiry = now()->add(Passport::tokensExpireIn());

        try {
            $user->setTokenExpiration();

            $this->assertTrue(
                now()->add(Passport::personalAccessTokensExpireIn())->equalTo($expectedExpiry)
            );
        } finally {
            Passport::$personalAccessTokensExpireIn = $previousExpiry;
        }
    }

    public function testTokenExpiryUsesTheDefaultLifetimeWhenSubscriptionAlreadyExpired(): void
    {
        $user = User::create(['email' => 'ksa-test@example.test']);
        $user->transactions()->create([
            'status' => Subscriber::ACTIVE->value,
            'end_at' => now()->subDays(3),
        ]);
        $previousExpiry = Passport::$personalAccessTokensExpireIn;
        $expectedExpiry = now()->add(Passport::tokensExpireIn());

        try {
            $user->setTokenExpiration();

            $this->assertTrue(
                now()->add(Passport::personalAccessTokensExpireIn())->equalTo($expectedExpiry)
            );
        } finally {
            Passport::$personalAccessTokensExpireIn = $previousExpiry;
        }
    }

    public function testHomeResponseAddsNewFieldsWithoutChangingKsaAccess(): void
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

        $user = User::create(['email' => 'ksa-test@example.test', 'status' => 0]);
        $user->transactions()->create([
            'status' => 'DCT-SB',
            'end_at' => now()->subDay(),
        ]);
        GuestLogin::create([
            'device_unique_id' => 'ksa-test-device',
            'created_at' => now()->subDays(6),
        ]);
        Auth::setUser($user);
        $this->app->setLocale('en');
        Cache::put("home_{$user->id}_en", [], 60);

        $controller = $this->controller();
        $data = $controller->userHomeData(request())->getData(true)['data'];

        $this->assertSame(0, $data['is_plan_purchase']);
        $this->assertTrue($data['is_subscribed_before']);
        $this->assertSame(url('/book_k.pdf'), $data['quranPdfUrl']);
        $this->assertSame('false', $data['guest_expire']);

        $user->transactions()->delete();
        $data = $controller->userHomeData(request())->getData(true)['data'];

        $this->assertFalse($data['is_subscribed_before']);
        $this->assertSame(0, $data['is_plan_purchase']);

        $guest = User::create(['email' => 'ksa-guest@example.test', 'status' => 0]);
        Auth::setUser($guest);
        Cache::put("home_{$guest->id}_en", [], 60);

        $data = $controller->userHomeData(request())->getData(true)['data'];

        $this->assertSame(2, $guest->id);
        $this->assertSame('true', $data['guest_expire']);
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

        $verse = Verse::create(['ar_title' => "\u{0627}\u{0644}\u{0652}\u{062D}\u{064E}\u{0645}\u{0652}\u{062F}"]);
        $verse->refresh();

        $this->assertNotEmpty($verse->search_title);
        $this->assertSame(normalizedArabic($verse->ar_title), $verse->search_title);
        $this->assertSame(removeTashkeel($verse->search_title), $verse->search_title_no_tashkeel);
        $this->assertSame(generateNGrams($verse->search_title), $verse->search_title_ngrams);
    }

    public function testLoginStillRequiresAPhoneNumberRatherThanEmail(): void
    {
        $controller = $this->controller();
        $controller->login(Request::create('/api/login', 'POST', [
            'email' => 'ksa-test@example.test',
            'password' => 'password',
            'device_type' => 'ANDROID',
            'device_id' => 'ksa-test-device',
        ]));

        $this->assertSame('false', $controller->status);
        $this->assertStringContainsString('phone', $controller->message);
    }

    public function testKsaRoutesRemainAndUnconfirmedDeepLinksAreDisabled(): void
    {
        $routes = Route::getRoutes();

        foreach ([
            'anti-fraud' => 'antiFraud',
            'pin-request' => 'pinRequest',
            'pin-approve' => 'pinApprove',
            'sync-user' => 'syncUser',
            'unsubscribe-url' => 'unsubscribe',
            'send-sms' => 'sendSMS',
        ] as $path => $method) {
            $route = $routes->match(Request::create('/api/' . $path, 'POST'));
            $this->assertStringEndsWith('MobiMindController@' . $method, $route->getActionName());
            $this->assertContains('Apis', $route->gatherMiddleware());
        }

        $callback = $routes->match(Request::create('/api/callback', 'GET'));
        $this->assertStringEndsWith('MobiMindController@callBack', $callback->getActionName());
        $this->assertFalse(config('constants.deep_links_enabled'));
        $this->assertFalse($routes->hasNamedRoute('deeplink'));
        $this->assertFalse($routes->hasNamedRoute('deeplink.content'));

        foreach ($routes as $route) {
            $this->assertNotSame('.well-known/apple-app-site-association', $route->uri());
        }
    }

    public function testLargeRadioUploadsKeepTheBytesAndKsaPlaylistStation(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            '*/station/42/files' => Http::response(['id' => 99]),
            '*/station/42/file/99' => Http::response([]),
        ]);

        $playlist = new Playlist(['station_id' => 42, 'playlist_id' => 7]);
        $payload = str_repeat('ksa-audio-', 700001);
        $file = tempnam(sys_get_temp_dir(), 'ksa-merge-');

        $this->assertNotFalse($file);

        try {
            file_put_contents($file, $payload);
            (new UploadPlaylistAudioFile($playlist, $file))->handle();

            Http::assertSent(function (ClientRequest $request) use ($payload) {
                return $request->method() === 'POST'
                    && str_ends_with($request->url(), '/station/42/files')
                    && $request['file'] === base64_encode($payload);
            });
            Http::assertSent(function (ClientRequest $request) {
                return $request->method() === 'PUT'
                    && str_ends_with($request->url(), '/station/42/file/99')
                    && $request['playlists'] === [7];
            });
            Http::assertSentCount(2);
        } finally {
            unlink($file);
        }
    }

    private function controller(): UserController
    {
        return new class extends UserController
        {
            public function __construct()
            {
            }

            public function response()
            {
            }
        };
    }
}
