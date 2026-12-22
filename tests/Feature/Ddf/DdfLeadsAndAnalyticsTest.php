<?php

namespace Tests\Feature\Ddf;

use App\Website\Ddf\Models\DdfAnalyticsEvent;
use App\Website\Ddf\Models\DdfLead;
use App\Website\Ddf\Models\DdfProperty;
use App\Website\Ddf\Services\DdfAnalyticsService;
use App\Website\Ddf\Services\DdfLeadService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DdfLeadsAndAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_lead_service_records_disabled_status_without_network_request_in_pre_approval(): void
    {
        Config::set('ddf.leads_enabled', false);

        // Spy on HTTP calls to verify zero outbound requests
        Http::fake();

        DdfProperty::create([
            'listing_key' => 'LEAD-TEST-KEY',
            'city' => 'Toronto',
            'list_office_name' => 'Century 21 Leading Edge',
            'standard_status' => 'Active',
            'is_published' => false,
        ]);

        /** @var DdfLeadService $leadService */
        $leadService = app(DdfLeadService::class);

        $lead = $leadService->submitLead([
            'listing_key' => 'LEAD-TEST-KEY',
            'name' => 'Jane Renter',
            'email' => 'jane@example.com',
            'message' => 'Interested in seeing this home.',
            'consent' => true,
        ]);

        $this->assertEquals('disabled', $lead->status);
        $this->assertEquals('Century 21 Leading Edge', $lead->brokerage_name);
        $this->assertTrue($lead->consent_given);
        $this->assertEquals(1, DdfLead::count());

        // Verify zero external network calls occurred
        Http::assertNothingSent();
    }

    public function test_lead_service_rejects_submission_without_consent(): void
    {
        DdfProperty::create([
            'listing_key' => 'NOCONSENT-KEY',
            'city' => 'Toronto',
            'standard_status' => 'Active',
        ]);

        /** @var DdfLeadService $leadService */
        $leadService = app(DdfLeadService::class);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Explicit consent is required');

        $leadService->submitLead([
            'listing_key' => 'NOCONSENT-KEY',
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'message' => 'No consent check',
            'consent' => false,
        ]);
    }

    public function test_analytics_service_records_disabled_status_without_network_calls(): void
    {
        Config::set('ddf.analytics_enabled', false);
        Http::fake();

        /** @var DdfAnalyticsService $analyticsService */
        $analyticsService = app(DdfAnalyticsService::class);

        $event = $analyticsService->recordListingView('VIEW-KEY-1', ['referrer' => 'https://google.ca']);

        $this->assertEquals('disabled', $event->status);
        $this->assertEquals('view', $event->event_type);
        $this->assertEquals(1, DdfAnalyticsEvent::count());

        Http::assertNothingSent();
    }

    public function test_analytics_outbound_click_and_lead_events(): void
    {
        Config::set('ddf.analytics_enabled', false);

        /** @var DdfAnalyticsService $analyticsService */
        $analyticsService = app(DdfAnalyticsService::class);

        $clickEvent = $analyticsService->recordOutboundClick('CLICK-KEY-1', 'https://realtor.ca/listing/123');
        $this->assertEquals('outbound_click', $clickEvent->event_type);
        $this->assertEquals('disabled', $clickEvent->status);

        $leadEvent = $analyticsService->recordLeadEvent('LEAD-KEY-1');
        $this->assertEquals('lead', $leadEvent->event_type);
        $this->assertEquals('disabled', $leadEvent->status);
    }
}
