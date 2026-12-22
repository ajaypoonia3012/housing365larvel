<?php

namespace Tests\Feature\Ddf;

use App\Website\Ddf\Services\DdfApiClient;
use App\Website\Ddf\Services\DdfAuthenticationService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DdfApiClientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_auth_service_blocks_requests_when_ddf_disabled(): void
    {
        Config::set('ddf.enabled', false);

        /** @var DdfAuthenticationService $authService */
        $authService = app(DdfAuthenticationService::class);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('CREA DDF® module is disabled');

        $authService->getAccessToken();
    }

    public function test_auth_service_acquires_and_caches_token_with_mocked_crea_identity(): void
    {
        Config::set('ddf.enabled', true);
        Config::set('ddf.client_id', 'test-client-id');
        Config::set('ddf.client_secret', 'test-client-secret');

        Http::fake([
            'https://identity.crea.ca/connect/token' => Http::response([
                'access_token' => 'mocked-jwt-bearer-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
        ]);

        /** @var DdfAuthenticationService $authService */
        $authService = app(DdfAuthenticationService::class);

        // First call fetches from identity server
        $token = $authService->getAccessToken();
        $this->assertEquals('mocked-jwt-bearer-token', $token);

        // Second call should return cached token without invoking HTTP
        Http::fake([
            'https://identity.crea.ca/connect/token' => Http::response([], 500),
        ]);

        $tokenCached = $authService->getAccessToken();
        $this->assertEquals('mocked-jwt-bearer-token', $tokenCached);
    }

    public function test_api_client_handles_pagination_parameters(): void
    {
        Config::set('ddf.enabled', true);
        Config::set('ddf.client_id', 'test-client-id');
        Config::set('ddf.client_secret', 'test-client-secret');

        Http::fake([
            'https://identity.crea.ca/connect/token' => Http::response([
                'access_token' => 'valid-token',
                'expires_in' => 3600,
            ], 200),
            'https://ddfapi.realtor.ca/odata/v1/Property*' => Http::response([
                '@odata.count' => 2,
                'value' => [
                    ['ListingKey' => 'KEY-1', 'City' => 'Toronto'],
                    ['ListingKey' => 'KEY-2', 'City' => 'Vancouver'],
                ],
            ], 200),
        ]);

        /** @var DdfApiClient $client */
        $client = app(DdfApiClient::class);
        $response = $client->getProperties(['$top' => 2, '$skip' => 0]);

        $this->assertCount(2, $response['value']);
        $this->assertEquals('KEY-1', $response['value'][0]['ListingKey']);
    }

    public function test_api_client_retries_on_rate_limiting_429(): void
    {
        Config::set('ddf.enabled', true);
        Config::set('ddf.client_id', 'test-client-id');
        Config::set('ddf.client_secret', 'test-client-secret');

        Http::fake([
            'https://identity.crea.ca/connect/token' => Http::response([
                'access_token' => 'valid-token',
                'expires_in' => 3600,
            ], 200),
            'https://ddfapi.realtor.ca/odata/v1/Property*' => Http::sequence()
                ->push(['error' => 'Rate limit exceeded'], 429, ['Retry-After' => '1'])
                ->push(['value' => [['ListingKey' => 'RETRY-SUCCESS']]], 200),
        ]);

        /** @var DdfApiClient $client */
        $client = app(DdfApiClient::class);
        $response = $client->getProperties();

        $this->assertEquals('RETRY-SUCCESS', $response['value'][0]['ListingKey']);
    }

    public function test_api_client_handles_malformed_response_safely(): void
    {
        Config::set('ddf.enabled', true);
        Config::set('ddf.client_id', 'test-client-id');
        Config::set('ddf.client_secret', 'test-client-secret');

        Http::fake([
            'https://identity.crea.ca/connect/token' => Http::response([
                'access_token' => 'valid-token',
                'expires_in' => 3600,
            ], 200),
            'https://ddfapi.realtor.ca/odata/v1/Property*' => Http::response('NOT_VALID_JSON', 200),
        ]);

        /** @var DdfApiClient $client */
        $client = app(DdfApiClient::class);

        $this->expectException(Exception::class);
        $client->getProperties();
    }
}
