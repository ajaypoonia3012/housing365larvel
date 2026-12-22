<?php

namespace Tests\Feature\Ddf;

use App\Website\Ddf\Models\DdfMedia;
use App\Website\Ddf\Models\DdfProperty;
use App\Website\Ddf\Models\DdfSyncState;
use App\Website\Ddf\Services\DdfPropertySyncService;
use App\Website\Ddf\Services\DdfReconciliationService;
use App\Website\Ddf\Services\DdfReplicationService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DdfSyncAndReconciliationTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_is_idempotent_and_updates_without_duplicates(): void
    {
        /** @var DdfPropertySyncService $syncService */
        $syncService = app(DdfPropertySyncService::class);

        $payload = [
            'ListingKey' => 'CREA-100',
            'ListingId' => 'MLS100',
            'StandardStatus' => 'Active',
            'ListPrice' => 699000.00,
            'City' => 'Calgary',
            'Media' => [
                ['MediaKey' => 'M-1', 'MediaURL' => 'https://example.com/photo1.jpg', 'PreferredPhotoYN' => true],
            ],
        ];

        // First sync: creates record
        $syncService->syncBatch([$payload]);
        $this->assertEquals(1, DdfProperty::count());
        $this->assertEquals(699000.00, DdfProperty::first()->price);
        $this->assertEquals(1, DdfMedia::count());

        // Second sync: updates price without creating duplicate record
        $payload['ListPrice'] = 675000.00;
        $syncService->syncBatch([$payload]);

        $this->assertEquals(1, DdfProperty::count(), 'Idempotent upsert must not create duplicates');
        $this->assertEquals(675000.00, DdfProperty::first()->price);
        $this->assertEquals(1, DdfMedia::count(), 'Media must be cleanly refreshed without duplicates');
    }

    public function test_reconciliation_marks_missing_listings_as_withdrawn(): void
    {
        Config::set('ddf.enabled', true);
        Config::set('ddf.sync_enabled', true);
        Config::set('ddf.client_id', 'test-id');
        Config::set('ddf.client_secret', 'test-secret');

        // Create 2 local listings
        DdfProperty::create([
            'listing_key' => 'RETAIN-KEY',
            'standard_status' => 'Active',
            'is_published' => false,
            'city' => 'Ottawa',
        ]);
        DdfProperty::create([
            'listing_key' => 'WITHDRAW-KEY',
            'standard_status' => 'Active',
            'is_published' => false,
            'city' => 'Ottawa',
        ]);

        $this->assertEquals(2, DdfProperty::where('standard_status', 'Active')->count());

        // Fake API returning ONLY RETAIN-KEY
        Http::fake([
            'https://identity.crea.ca/connect/token' => Http::response(['access_token' => 'token'], 200),
            'https://ddfapi.realtor.ca/odata/v1/Property*' => Http::response([
                'value' => [
                    ['ListingKey' => 'RETAIN-KEY', 'StandardStatus' => 'Active'],
                ],
            ], 200),
        ]);

        /** @var DdfReconciliationService $reconcileService */
        $reconcileService = app(DdfReconciliationService::class);
        $run = $reconcileService->reconcile();

        $this->assertEquals('completed', $run->status);
        $this->assertEquals(1, $run->records_removed);

        $retained = DdfProperty::where('listing_key', 'RETAIN-KEY')->first();
        $withdrawn = DdfProperty::where('listing_key', 'WITHDRAW-KEY')->first();

        $this->assertEquals('Active', $retained->standard_status);
        $this->assertEquals('Withdrawn', $withdrawn->standard_status);
        $this->assertFalse($withdrawn->is_published);
    }

    public function test_reconciliation_aborts_safely_on_empty_master_response(): void
    {
        Config::set('ddf.enabled', true);
        Config::set('ddf.sync_enabled', true);
        Config::set('ddf.client_id', 'test-id');
        Config::set('ddf.client_secret', 'test-secret');

        // Local active listing exists
        DdfProperty::create([
            'listing_key' => 'SAFEGUARD-KEY',
            'standard_status' => 'Active',
            'is_published' => false,
            'city' => 'Montreal',
        ]);

        // Fake empty response from API (e.g. temporary outage or empty feed)
        Http::fake([
            'https://identity.crea.ca/connect/token' => Http::response(['access_token' => 'token'], 200),
            'https://ddfapi.realtor.ca/odata/v1/Property*' => Http::response([
                'value' => [],
            ], 200),
        ]);

        /** @var DdfReconciliationService $reconcileService */
        $reconcileService = app(DdfReconciliationService::class);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Reconciliation aborted: Received empty master key set');

        $reconcileService->reconcile();

        // Listing must NOT have been marked Withdrawn!
        $this->assertEquals('Active', DdfProperty::first()->standard_status);
    }

    public function test_reconciliation_aborts_on_unexpectedly_small_master_set(): void
    {
        Config::set('ddf.enabled', true);
        Config::set('ddf.sync_enabled', true);
        Config::set('ddf.client_id', 'test-id');
        Config::set('ddf.client_secret', 'test-secret');

        // Create 12 local active listings (exceeds min_records_for_anomaly_check = 10)
        for ($i = 1; $i <= 12; $i++) {
            DdfProperty::create([
                'listing_key' => "ANOMALY-KEY-{$i}",
                'standard_status' => 'Active',
                'is_published' => false,
                'city' => 'Toronto',
            ]);
        }

        $this->assertEquals(12, DdfProperty::where('standard_status', 'Active')->count());

        // Fake API returning only 2 listings (suspicious drop of 83%)
        Http::fake([
            'https://identity.crea.ca/connect/token' => Http::response(['access_token' => 'token'], 200),
            'https://ddfapi.realtor.ca/odata/v1/Property*' => Http::response([
                'value' => [
                    ['ListingKey' => 'ANOMALY-KEY-1', 'StandardStatus' => 'Active'],
                    ['ListingKey' => 'ANOMALY-KEY-2', 'StandardStatus' => 'Active'],
                ],
            ], 200),
        ]);

        /** @var DdfReconciliationService $reconcileService */
        $reconcileService = app(DdfReconciliationService::class);

        try {
            $reconcileService->reconcile(force: false);
            $this->fail('Expected reconciliation anomaly exception was not thrown');
        } catch (Exception $e) {
            $this->assertStringContainsString('Reconciliation aborted: Master active set dropped suspiciously', $e->getMessage());
        }

        // CONFIRM SAFEGUARD: All 12 listings remain unchanged and Active
        $this->assertEquals(12, DdfProperty::where('standard_status', 'Active')->count());
        $this->assertEquals(0, DdfProperty::where('standard_status', 'Withdrawn')->count());
    }

    public function test_reconciliation_force_override_bypasses_anomaly_threshold(): void
    {
        Config::set('ddf.enabled', true);
        Config::set('ddf.sync_enabled', true);
        Config::set('ddf.client_id', 'test-id');
        Config::set('ddf.client_secret', 'test-secret');

        // Create 12 local active listings
        for ($i = 1; $i <= 12; $i++) {
            DdfProperty::create([
                'listing_key' => "FORCE-KEY-{$i}",
                'standard_status' => 'Active',
                'is_published' => false,
                'city' => 'Toronto',
            ]);
        }

        // Fake API returning only 2 listings
        Http::fake([
            'https://identity.crea.ca/connect/token' => Http::response(['access_token' => 'token'], 200),
            'https://ddfapi.realtor.ca/odata/v1/Property*' => Http::response([
                'value' => [
                    ['ListingKey' => 'FORCE-KEY-1', 'StandardStatus' => 'Active'],
                    ['ListingKey' => 'FORCE-KEY-2', 'StandardStatus' => 'Active'],
                ],
            ], 200),
        ]);

        /** @var DdfReconciliationService $reconcileService */
        $reconcileService = app(DdfReconciliationService::class);

        // Explicit force override supplied by operator
        $run = $reconcileService->reconcile(force: true);

        $this->assertEquals('completed', $run->status);
        $this->assertEquals(10, $run->records_removed);
        $this->assertEquals(2, DdfProperty::where('standard_status', 'Active')->count());
        $this->assertEquals(10, DdfProperty::where('standard_status', 'Withdrawn')->count());
    }

    public function test_reconciliation_aborts_on_upstream_failure_leaving_listings_unchanged(): void
    {
        Config::set('ddf.enabled', true);
        Config::set('ddf.sync_enabled', true);
        Config::set('ddf.client_id', 'test-id');
        Config::set('ddf.client_secret', 'test-secret');

        for ($i = 1; $i <= 5; $i++) {
            DdfProperty::create([
                'listing_key' => "FAIL-KEY-{$i}",
                'standard_status' => 'Active',
                'is_published' => false,
                'city' => 'Toronto',
            ]);
        }

        // Upstream server error 500
        Http::fake([
            'https://identity.crea.ca/connect/token' => Http::response(['access_token' => 'token'], 200),
            'https://ddfapi.realtor.ca/odata/v1/Property*' => Http::response(['error' => 'Internal CREA Server Error'], 500),
        ]);

        /** @var DdfReconciliationService $reconcileService */
        $reconcileService = app(DdfReconciliationService::class);

        try {
            $reconcileService->reconcile();
            $this->fail('Expected exception was not thrown');
        } catch (Exception $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // CONFIRM: All 5 listings remain active and untouched
        $this->assertEquals(5, DdfProperty::where('standard_status', 'Active')->count());
    }
}
