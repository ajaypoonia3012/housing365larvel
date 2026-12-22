<?php

namespace App\Website\Ddf\Services;

use App\Core\Models\Setting;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DdfAuthenticationService
{
    protected const CACHE_KEY = 'crea_ddf_access_token';

    public function __construct(
        protected ?DdfConfigService $configService = null
    ) {
        $this->configService = $configService ?? app(DdfConfigService::class);
    }

    /**
     * Get a valid OAuth 2.0 Bearer token for CREA DDF API.
     * Caches token until 5 minutes before expiry.
     *
     * @throws Exception
     */
    public function getAccessToken(bool $forceRefresh = false): string
    {
        if (!$forceRefresh && Cache::has(self::CACHE_KEY)) {
            $cached = Cache::get(self::CACHE_KEY);
            if (!empty($cached)) {
                return $cached;
            }
        }

        $tokenData = $this->fetchTokenFromIdentityServer();
        $token = $tokenData['access_token'];
        $expiresIn = (int) ($tokenData['expires_in'] ?? 3600);
        $ttl = max(60, $expiresIn - 300);

        Cache::put(self::CACHE_KEY, $token, $ttl);

        return $token;
    }

    /**
     * Request a new token from CREA Identity Server using client credentials.
     *
     * @throws Exception
     */
    public function fetchTokenFromIdentityServer(?string $env = null, bool $isTest = false): array
    {
        $enabled = $this->configService->isEnabled();
        $clientId = $this->configService->getClientId($env);
        $clientSecret = $this->configService->getClientSecret($env);
        $identityUrl = $this->configService->getIdentityUrl();
        $scope = $this->configService->getScope();

        if (!$isTest && !$enabled) {
            throw new Exception('CREA DDF® module is disabled. Outbound authentication requests are blocked.');
        }

        if (empty($clientId) || empty($clientSecret)) {
            throw new Exception('CREA DDF® credentials (client_id / client_secret) are not configured.');
        }

        $connectTimeout = (int) Config::get('ddf.connect_timeout_seconds', 10);
        $timeout = (int) Config::get('ddf.request_timeout_seconds', 30);

        try {
            $response = Http::asForm()
                ->connectTimeout($connectTimeout)
                ->timeout($timeout)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'User-Agent' => 'Housing365-DDF-Integration/1.0',
                ])
                ->post($identityUrl, [
                    'grant_type' => 'client_credentials',
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'scope' => $scope,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                if (!isset($data['access_token'])) {
                    throw new Exception('CREA Identity Server returned 200 OK but response is missing access_token.');
                }
                return $data;
            }

            $statusCode = $response->status();
            $errorBody = $response->json('error_description') ?? $response->json('error') ?? 'HTTP ' . $statusCode;

            // Log sanitized failure
            Log::error('CREA DDF authentication failure', [
                'status_code' => $statusCode,
                'error' => $errorBody,
                'client_id_suffix' => substr($clientId, -4),
            ]);

            throw new Exception("CREA DDF authentication failed (HTTP {$statusCode}): {$errorBody}");
        } catch (Exception $e) {
            if (!str_contains($e->getMessage(), 'CREA DDF authentication failed')) {
                Log::error('CREA DDF authentication connection error', [
                    'message' => $e->getMessage(),
                ]);
            }
            throw $e;
        }
    }

    /**
     * Safely test the configured credentials without publishing, importing, or storing secrets in browser state.
     */
    public function testAuthentication(?string $env = null): array
    {
        $env = $env ?? $this->configService->getEnvironment();

        try {
            // Force fetch fresh token directly from official CREA Identity endpoint (isTest = true)
            $tokenData = $this->fetchTokenFromIdentityServer(env: $env, isTest: true);

            Setting::set('ddf_last_auth_test_status', 'passed', 'ddf', 'text', 'Last DDF Auth Test Status');
            Setting::set('ddf_last_auth_test_time', now()->toIso8601String(), 'ddf', 'text', 'Last DDF Auth Test Time');

            $this->configService->logAdminAction('auth_test_passed', [
                'environment' => $env,
                'status' => 'passed',
                'expires_in' => $tokenData['expires_in'] ?? 3600,
            ]);

            return [
                'success' => true,
                'message' => "OAuth 2.0 handshake succeeded against official CREA Identity server for [{$env}] environment.",
                'tested_at' => now()->toIso8601String(),
            ];
        } catch (Exception $e) {
            Setting::set('ddf_last_auth_test_status', 'failed', 'ddf', 'text', 'Last DDF Auth Test Status');
            Setting::set('ddf_last_auth_test_time', now()->toIso8601String(), 'ddf', 'text', 'Last DDF Auth Test Time');

            $this->configService->logAdminAction('auth_test_failed', [
                'environment' => $env,
                'status' => 'failed',
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'tested_at' => now()->toIso8601String(),
            ];
        }
    }

    /**
     * Clear cached token.
     */
    public function clearToken(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
