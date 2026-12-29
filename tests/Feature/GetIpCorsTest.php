<?php

namespace Tests\Feature;

use App\Http\Middleware\ApiUser;
use App\Services\MobiMind;
use Mockery;
use Tests\TestCase;

class GetIpCorsTest extends TestCase
{
    public function test_get_ip_allows_cross_origin_requests()
    {
        $response = $this->withoutMiddleware(ApiUser::class)
            ->getJson('/api/get-ip', ['Origin' => 'https://ksa.hidaya.me']);

        $response->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJsonStructure(['ip']);
    }

    public function test_mobimind_routes_allow_cross_origin_preflight()
    {
        foreach ([
            'anti-fraud' => 'POST',
            'pin-request' => 'POST',
            'pin-approve' => 'POST',
            'sync-user' => 'POST',
            'callback' => 'GET',
            'unsubscribe-url' => 'POST',
            'send-sms' => 'POST',
            'send-sms-test' => 'POST',
            'get-ip' => 'GET',
        ] as $path => $method) {
            $response = $this->call('OPTIONS', '/api/' . $path, [], [], [], [
                'HTTP_ORIGIN' => 'https://ksa.hidaya.me',
                'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => $method,
                'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type',
            ]);

            $response->assertNoContent()
                ->assertHeader('Access-Control-Allow-Origin', '*')
                ->assertHeader('Access-Control-Allow-Methods', 'GET, POST')
                ->assertHeader('Access-Control-Allow-Headers', 'authorization,content-type');
        }
    }

    public function test_mobimind_response_includes_cors_headers()
    {
        $service = Mockery::mock(MobiMind::class);
        $service->shouldReceive('pinRequest')->once()->andReturn(['result' => 'test']);
        $this->app->instance(MobiMind::class, $service);

        $response = $this->withoutMiddleware(ApiUser::class)
            ->postJson('/api/pin-request', [], ['Origin' => 'https://ksa.hidaya.me']);

        $response->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJson([
                'status' => 'true',
                'message' => 'Request sent successfully',
                'data' => ['result' => 'test'],
            ]);
    }

    public function test_mobimind_error_response_includes_cors_headers()
    {
        $service = Mockery::mock(MobiMind::class);
        $service->shouldReceive('pinRequest')->once()->andThrow(new \RuntimeException('failure'));
        $this->app->instance(MobiMind::class, $service);

        $response = $this->withoutMiddleware(ApiUser::class)
            ->postJson('/api/pin-request', [], ['Origin' => 'https://ksa.hidaya.me']);

        $response->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJson(['status' => 'false']);
    }
}
