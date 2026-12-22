<?php

namespace App\Website\Ddf\Services;

use App\Website\Ddf\Models\DdfLead;
use App\Website\Ddf\Models\DdfProperty;
use Exception;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DdfLeadService
{
    public function __construct(
        protected DdfAuthenticationService $authService,
        protected ?DdfConfigService $configService = null
    ) {
        $this->configService = $configService ?? app(DdfConfigService::class);
    }

    /**
     * Submit or record an inquiry for a DDF listing.
     * In pre-approval mode, requests are safely captured without outbound transmission.
     *
     * @param array $data Input fields: listing_key, name, email, phone, message, consent (bool)
     * @return DdfLead
     * @throws Exception
     */
    public function submitLead(array $data): DdfLead
    {
        $listingKey = $data['listing_key'] ?? null;
        if (!$listingKey) {
            throw new Exception('ListingKey is required to submit a DDF listing inquiry.');
        }

        $property = DdfProperty::where('listing_key', $listingKey)->first();
        if (!$property) {
            throw new Exception("DDF Property with key '{$listingKey}' not found.");
        }

        // Validate mandatory consent
        $consentGiven = (bool) ($data['consent'] ?? false);
        if (!$consentGiven) {
            throw new Exception('Explicit consent is required to transmit inquiries to the listing brokerage.');
        }

        $leadsEnabled = $this->configService->isEnabled() && $this->configService->isLeadsEnabled();
        $brokerageName = $property->list_office_name ?? Config::get('ddf.brokerage_name', 'Listing Brokerage');

        // Pre-approval / Disabled mode safeguard
        if (!$leadsEnabled) {
            Log::info('DDF Lead received in disabled/pre-approval mode. Storing sanitized audit record without transmission.', [
                'listing_key' => $listingKey,
                'brokerage' => $brokerageName,
            ]);

            return DdfLead::create([
                'listing_key' => $listingKey,
                'status' => 'disabled',
                'brokerage_name' => $brokerageName,
                'consent_given' => true,
                'consent_version' => 'v1.0-preapproval',
                'response_metadata' => [
                    'mode' => 'pre_approval_disabled',
                    'timestamp' => now()->toIso8601String(),
                ],
            ]);
        }

        // If leads are authorized in the future, send to CREA Leads API
        try {
            $token = $this->authService->getAccessToken();
            $leadsEndpoint = rtrim((string) Config::get('ddf.api_base_url'), '/') . '/Lead';

            $payload = [
                'ListingKey' => $listingKey,
                'AgentKey' => $property->list_agent_key,
                'OfficeKey' => $property->list_office_key,
                'ContactName' => $data['name'] ?? 'Inquirer',
                'ContactEmail' => $data['email'] ?? '',
                'ContactPhone' => $data['phone'] ?? '',
                'Message' => $data['message'] ?? '',
                'ConsentVersion' => 'v1.0',
            ];

            $response = Http::withToken($token)
                ->timeout(15)
                ->post($leadsEndpoint, $payload);

            $status = $response->successful() ? 'sent' : 'failed';

            return DdfLead::create([
                'listing_key' => $listingKey,
                'status' => $status,
                'brokerage_name' => $brokerageName,
                'consent_given' => true,
                'consent_version' => 'v1.0',
                'response_metadata' => [
                    'http_status' => $response->status(),
                    'response_body' => $response->json(),
                ],
                'error_message' => $response->successful() ? null : $response->body(),
            ]);
        } catch (Exception $e) {
            Log::error('DDF live lead submission failed', [
                'listing_key' => $listingKey,
                'error' => $e->getMessage(),
            ]);

            return DdfLead::create([
                'listing_key' => $listingKey,
                'status' => 'failed',
                'brokerage_name' => $brokerageName,
                'consent_given' => true,
                'consent_version' => 'v1.0',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
