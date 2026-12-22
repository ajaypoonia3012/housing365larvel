<?php

namespace App\Website\Ddf\Services;

use App\Website\Ddf\Models\DdfAnalyticsEvent;
use Exception;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DdfAnalyticsService
{
    public function __construct(
        protected DdfAuthenticationService $authService,
        protected ?DdfConfigService $configService = null
    ) {
        $this->configService = $configService ?? app(DdfConfigService::class);
    }

    /**
     * Record a property view event.
     */
    public function recordListingView(string $listingKey, array $context = []): DdfAnalyticsEvent
    {
        return $this->captureEvent($listingKey, 'view', [
            'referrer' => $context['referrer'] ?? null,
            'user_agent' => substr((string) ($context['user_agent'] ?? ''), 0, 255),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Record an outbound click event (e.g. to REALTOR.ca or listing brokerage).
     */
    public function recordOutboundClick(string $listingKey, string $targetUrl): DdfAnalyticsEvent
    {
        return $this->captureEvent($listingKey, 'outbound_click', [
            'destination_url' => $targetUrl,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Record a lead generation event.
     */
    public function recordLeadEvent(string $listingKey): DdfAnalyticsEvent
    {
        return $this->captureEvent($listingKey, 'lead', [
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Capture and store analytics event. Dispatches externally only when analytics is enabled.
     */
    protected function captureEvent(string $listingKey, string $eventType, array $payload): DdfAnalyticsEvent
    {
        $analyticsEnabled = $this->configService->isEnabled() && $this->configService->isAnalyticsEnabled();

        if (!$analyticsEnabled) {
            // Pre-approval mode: safely record event with 'disabled' status
            return DdfAnalyticsEvent::create([
                'listing_key' => $listingKey,
                'event_type' => $eventType,
                'status' => 'disabled',
                'payload' => $payload,
            ]);
        }

        // Live submission if analytics is authorized
        $status = 'pending';
        try {
            $token = $this->authService->getAccessToken();
            $analyticsEndpoint = rtrim((string) Config::get('ddf.api_base_url'), '/') . '/Analytics';

            $response = Http::withToken($token)
                ->timeout(5)
                ->post($analyticsEndpoint, [
                    'ListingKey' => $listingKey,
                    'EventType' => $eventType,
                    'EventData' => $payload,
                ]);

            $status = $response->successful() ? 'sent' : 'failed';
        } catch (Exception $e) {
            Log::warning('DDF analytics outbound submission failed', [
                'listing_key' => $listingKey,
                'error' => $e->getMessage(),
            ]);
            $status = 'failed';
        }

        return DdfAnalyticsEvent::create([
            'listing_key' => $listingKey,
            'event_type' => $eventType,
            'status' => $status,
            'payload' => $payload,
        ]);
    }
}
