<?php

namespace App\Website\Ddf\Services;

use DateTimeInterface;
use Exception;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DdfApiClient
{
    public function __construct(
        protected DdfAuthenticationService $authService,
        protected ?DdfConfigService $configService = null
    ) {
        $this->configService = $configService ?? app(DdfConfigService::class);
    }

    /**
     * Send an authenticated GET request to CREA DDF OData API.
     *
     * @throws Exception
     */
    public function get(string $endpoint, array $queryParams = []): array
    {
        $enabled = $this->configService->isEnabled();
        if (!$enabled && !app()->runningUnitTests()) {
            throw new Exception('CREA DDF® integration is disabled. API requests are blocked.');
        }

        $baseUrl = rtrim($this->configService->getApiBaseUrl(), '/') . '/';
        $url = $baseUrl . ltrim($endpoint, '/');

        $timeout = (int) Config::get('ddf.request_timeout_seconds', 30);
        $connectTimeout = (int) Config::get('ddf.connect_timeout_seconds', 10);
        $maxRetries = (int) Config::get('ddf.max_retries', 3);

        $attempt = 0;
        $lastException = null;

        while ($attempt < $maxRetries) {
            $attempt++;
            try {
                $token = $this->authService->getAccessToken();

                $response = Http::withToken($token)
                    ->connectTimeout($connectTimeout)
                    ->timeout($timeout)
                    ->withHeaders([
                        'Accept' => 'application/json',
                        'User-Agent' => 'Housing365-DDF-Client/1.0',
                    ])
                    ->get($url, $queryParams);

                // Rate limiting (429) handling
                if ($response->status() === 429) {
                    $retryAfter = (int) ($response->header('Retry-After') ?? 2);
                    Log::warning('CREA DDF API rate limit encountered (429). Retrying after delay.', [
                        'endpoint' => $endpoint,
                        'retry_after' => $retryAfter,
                        'attempt' => $attempt,
                    ]);

                    if ($attempt < $maxRetries) {
                        sleep(min(10, max(1, $retryAfter)));
                        continue;
                    }

                    throw new Exception("CREA DDF API rate limit exceeded (HTTP 429). Retry after {$retryAfter}s.");
                }

                // Handle token expiration mid-session (401)
                if ($response->status() === 401 && $attempt < $maxRetries) {
                    Log::info('CREA DDF token expired or unauthorized. Refreshing token and retrying.');
                    $this->authService->clearToken();
                    continue;
                }

                // Handle server errors (500, 502, 503, 504)
                if ($response->serverError()) {
                    Log::warning('CREA DDF API server error encountered.', [
                        'status' => $response->status(),
                        'endpoint' => $endpoint,
                        'attempt' => $attempt,
                    ]);

                    if ($attempt < $maxRetries) {
                        usleep(500000 * $attempt); // Exponential backoff (0.5s, 1.0s, 1.5s)
                        continue;
                    }

                    throw new Exception("CREA DDF API server error (HTTP {$response->status()})");
                }

                if (!$response->successful()) {
                    $this->handleApiErrorResponse($response, $endpoint);
                }

                return $this->parseResponse($response);
            } catch (Exception $e) {
                $lastException = $e;
                if ($attempt >= $maxRetries || str_contains($e->getMessage(), 'disabled')) {
                    break;
                }
            }
        }

        throw $lastException ?? new Exception("CREA DDF API request failed after {$maxRetries} attempts.");
    }

    /**
     * Query listings with standard OData v4 parameters.
     *
     * @param array $params Includes $top, $skip, $filter, $select, $expand
     */
    public function getProperties(array $params = []): array
    {
        // Default to including Media expansion where available
        if (!isset($params['$expand'])) {
            $params['$expand'] = 'Media';
        }

        return $this->get('Property', $params);
    }

    /**
     * Retrieve a single listing by its unique ListingKey.
     */
    public function getProperty(string $listingKey): ?array
    {
        try {
            $cleanKey = urlencode(str_replace("'", "''", $listingKey));
            $result = $this->get("Property('{$cleanKey}')", [
                '$expand' => 'Media',
            ]);

            return $result['value'] ?? $result;
        } catch (Exception $e) {
            if (str_contains($e->getMessage(), '404')) {
                return null;
            }
            throw $e;
        }
    }

    /**
     * Replicate listings modified since a given timestamp or continuation token.
     */
    public function replicateProperties(
        ?DateTimeInterface $since = null,
        ?string $continuationToken = null,
        int $limit = 50
    ): array {
        $params = [
            '$top' => $limit,
            '$expand' => 'Media',
            '$orderby' => 'ModificationTimestamp asc',
        ];

        if ($continuationToken) {
            $params['$skipToken'] = $continuationToken;
        } elseif ($since) {
            $isoDate = $since->format('Y-m-d\TH:i:s\Z');
            $params['$filter'] = "ModificationTimestamp gt {$isoDate}";
        }

        return $this->get('Property', $params);
    }

    /**
     * Retrieve a lightweight list of active listing keys for reconciliation.
     */
    public function getMasterListingKeys(int $top = 1000, int $skip = 0): array
    {
        $params = [
            '$select' => 'ListingKey,StandardStatus,ModificationTimestamp',
            '$top' => $top,
            '$skip' => $skip,
        ];

        return $this->get('Property', $params);
    }

    /**
     * Parse and validate RESO OData JSON response.
     *
     * @throws Exception
     */
    protected function parseResponse(Response $response): array
    {
        $data = $response->json();

        if ($data === null) {
            throw new Exception('CREA DDF API returned invalid or empty JSON.');
        }

        return $data;
    }

    /**
     * Handle non-200 responses with sanitized logging.
     *
     * @throws Exception
     */
    protected function handleApiErrorResponse(Response $response, string $endpoint): void
    {
        $status = $response->status();
        $body = $response->json();
        $message = $body['error']['message'] ?? $body['message'] ?? 'Unknown API error';

        Log::error('CREA DDF API request error', [
            'status' => $status,
            'endpoint' => $endpoint,
            'error_message' => $message,
        ]);

        throw new Exception("CREA DDF API error (HTTP {$status}): {$message}");
    }
}
