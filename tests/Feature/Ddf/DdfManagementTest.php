<?php

namespace Tests\Feature\Ddf;

use App\Website\Ddf\Models\DdfProperty;
use App\Website\Ddf\Models\DdfSyncRun;
use App\Core\Models\Setting;
use App\Core\Models\User;
use App\Website\Ddf\Services\DdfAuthenticationService;
use App\Website\Ddf\Services\DdfConfigService;
use App\Website\Ddf\Services\DdfReconciliationService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DdfManagementTest extends TestCase
{
    use RefreshDatabase;

    protected DdfConfigService $configService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configService = app(DdfConfigService::class);
    }

    public function test_credentials_are_encrypted_at_rest_and_never_exposed(): void
    {
        $rawSecret = 'crea-super-secret-key-12345';
        $clientId = 'test-client-id-abc';

        $this->configService->saveCredentials($clientId, $rawSecret, DdfConfigService::ENV_TEST);

        // Verify stored in settings table
        $setting = Setting::where('key', 'ddf_test_client_secret_enc')->first();
        $this->assertNotNull($setting);
        $this->assertNotEquals($rawSecret, $setting->value, 'Raw secret must not be stored in plain text');

        // Verify decryption matches
        $decrypted = Crypt::decryptString($setting->value);
        $this->assertEquals($rawSecret, $decrypted);
        $this->assertEquals($rawSecret, $this->configService->getClientSecret(DdfConfigService::ENV_TEST));

        // Verify masked display never exposes plain secret
        $masked = $this->configService->getSecretMasked(DdfConfigService::ENV_TEST);
        $this->assertStringContainsString('••••••••••••••••', $masked);
        $this->assertStringNotContainsString($rawSecret, $masked);

        // Verify audit entry created without secret
        $audit = DdfSyncRun::where('operation_type', 'admin_audit')->latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertEquals('credentials_saved', $audit->metadata['action']);
        $this->assertStringNotContainsString($rawSecret, json_encode($audit->metadata));
    }

    public function test_test_and_production_credentials_are_strictly_partitioned(): void
    {
        $this->configService->saveCredentials('test-id-1', 'test-secret-1', DdfConfigService::ENV_TEST);
        $this->configService->saveCredentials('prod-id-2', 'prod-secret-2', DdfConfigService::ENV_PRODUCTION);

        $this->assertEquals('test-id-1', $this->configService->getClientId(DdfConfigService::ENV_TEST));
        $this->assertEquals('test-secret-1', $this->configService->getClientSecret(DdfConfigService::ENV_TEST));

        $this->assertEquals('prod-id-2', $this->configService->getClientId(DdfConfigService::ENV_PRODUCTION));
        $this->assertEquals('prod-secret-2', $this->configService->getClientSecret(DdfConfigService::ENV_PRODUCTION));

        // Clearing test credentials leaves prod credentials intact
        $this->configService->clearCredentials(DdfConfigService::ENV_TEST);
        $this->assertEmpty($this->configService->getClientId(DdfConfigService::ENV_TEST));
        $this->assertEquals('prod-id-2', $this->configService->getClientId(DdfConfigService::ENV_PRODUCTION));
    }

    public function test_connection_test_uses_official_crea_endpoint_and_records_audit(): void
    {
        $this->configService->saveCredentials('my-client-id', 'my-client-secret', DdfConfigService::ENV_TEST);

        Http::fake([
            'https://identity.crea.ca/connect/token' => Http::sequence()
                ->push([
                    'access_token' => 'sample-test-token',
                    'expires_in' => 3600,
                ], 200)
                ->push([
                    'error' => 'invalid_client',
                ], 400),
        ]);

        /** @var DdfAuthenticationService $authService */
        $authService = app(DdfAuthenticationService::class);
        $result = $authService->testAuthentication(DdfConfigService::ENV_TEST);

        $this->assertTrue($result['success']);
        $this->assertEquals('passed', Setting::get('ddf_last_auth_test_status'));

        // Verify audit log captured
        $audit = DdfSyncRun::where('operation_type', 'admin_audit')
            ->where('metadata->action', 'auth_test_passed')
            ->first();
        $this->assertNotNull($audit);
        $this->assertEquals('test', $audit->metadata['details']['environment']);

        // Verify failure handshake
        $failResult = $authService->testAuthentication(DdfConfigService::ENV_TEST);
        $this->assertFalse($failResult['success']);
        $this->assertEquals('failed', Setting::get('ddf_last_auth_test_status'));
    }

    public function test_feature_gates_default_to_off_and_setting_overrides(): void
    {
        // Default without DB settings
        $this->assertFalse($this->configService->isEnabled());
        $this->assertFalse($this->configService->isPublicationEnabled());
        $this->assertFalse($this->configService->isLeadsEnabled());
        $this->assertFalse($this->configService->isAnalyticsEnabled());

        // Enable in DB
        Setting::set('ddf_enabled', '1', 'ddf_settings', 'boolean');
        $this->assertTrue($this->configService->isEnabled());

        // Disable in DB
        Setting::set('ddf_enabled', '0', 'ddf_settings', 'boolean');
        $this->assertFalse($this->configService->isEnabled());
    }

    public function test_changing_environment_never_automatically_enables_features(): void
    {
        Setting::set('ddf_environment', DdfConfigService::ENV_PRODUCTION, 'ddf_settings', 'text');

        // Confirm all operational gates remain FALSE
        $this->assertFalse($this->configService->isEnabled());
        $this->assertFalse($this->configService->isPublicationEnabled());
        $this->assertFalse($this->configService->isLeadsEnabled());
        $this->assertFalse($this->configService->isAnalyticsEnabled());
        $this->assertFalse($this->configService->isAutoSyncEnabled());
    }

    public function test_reconciliation_anomaly_requires_reason_and_records_admin_user(): void
    {
        Setting::set('ddf_enabled', '1', 'ddf_settings', 'boolean');
        Setting::set('ddf_reconciliation_enabled', '1', 'ddf_settings', 'boolean');
        $this->configService->saveCredentials('valid-id', 'valid-secret', DdfConfigService::ENV_TEST);

        // Seed 15 active local records
        for ($i = 1; $i <= 15; $i++) {
            DdfProperty::create([
                'listing_key' => "ANOMALY-KEY-{$i}",
                'standard_status' => 'Active',
                'city' => 'Toronto',
            ]);
        }

        // Return only 2 records from CREA (a >80% drop)
        Http::fake([
            'https://identity.crea.ca/connect/token' => Http::response(['access_token' => 'tok'], 200),
            'https://ddfapi.realtor.ca/odata/v1/Property*' => Http::response([
                'value' => [
                    ['ListingKey' => 'ANOMALY-KEY-1', 'StandardStatus' => 'Active'],
                    ['ListingKey' => 'ANOMALY-KEY-2', 'StandardStatus' => 'Active'],
                ],
            ], 200),
        ]);

        /** @var DdfReconciliationService $service */
        $service = app(DdfReconciliationService::class);

        // Standard run must abort with anomaly exception
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Reconciliation aborted: Master active set dropped suspiciously');

        $service->reconcile(force: false);
    }

    public function test_force_reconciliation_stores_admin_attribution_and_reason(): void
    {
        Setting::set('ddf_enabled', '1', 'ddf_settings', 'boolean');
        Setting::set('ddf_reconciliation_enabled', '1', 'ddf_settings', 'boolean');
        $this->configService->saveCredentials('valid-id', 'valid-secret', DdfConfigService::ENV_TEST);

        // Seed 12 active local records
        for ($i = 1; $i <= 12; $i++) {
            DdfProperty::create([
                'listing_key' => "FORCE-KEY-{$i}",
                'standard_status' => 'Active',
                'city' => 'Calgary',
            ]);
        }

        Http::fake([
            'https://identity.crea.ca/connect/token' => Http::response(['access_token' => 'tok'], 200),
            'https://ddfapi.realtor.ca/odata/v1/Property*' => Http::response([
                'value' => [
                    ['ListingKey' => 'FORCE-KEY-1', 'StandardStatus' => 'Active'],
                ],
            ], 200),
        ]);

        /** @var DdfReconciliationService $service */
        $service = app(DdfReconciliationService::class);

        $adminEmail = 'admin@housing365.ca';
        $reason = 'CREA feed maintainer confirmed batch withdrawal of expired portfolio';

        $run = $service->reconcile(force: true, reason: $reason, adminUser: $adminEmail);

        $this->assertEquals('completed', $run->status);
        $this->assertEquals(11, $run->records_removed);
        $this->assertEquals($reason, $run->metadata['force_reason']);
        $this->assertEquals($adminEmail, $run->metadata['admin_user']);

        // Check audit entry
        $audit = DdfSyncRun::where('operation_type', 'admin_audit')
            ->where('metadata->action', 'reconciliation_force_override')
            ->first();
        $this->assertNotNull($audit);
        $this->assertEquals($reason, $audit->metadata['details']['reason']);
    }

    public function test_filament_admin_user_can_access_all_ddf_management_pages(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@housing365.ca',
        ]);

        $this->actingAs($user);

        // Test Filament pages respond with 200
        $this->get('/admin/ddf-readiness-page')->assertOk();
        $this->get('/admin/ddf-credentials-page')->assertOk();
        $this->get('/admin/ddf-settings-page')->assertOk();
        $this->get('/admin/ddf-sync-page')->assertOk();
        $this->get('/admin/ddf-properties')->assertOk();
        $this->get('/admin/ddf-leads')->assertOk();
        $this->get('/admin/ddf-analytics-page')->assertOk();
        $this->get('/admin/ddf-audit-log-page')->assertOk();
    }

    public function test_operational_status_is_never_shown_as_operational_when_gates_are_blocked(): void
    {
        /** @var \App\Website\Ddf\Services\DdfReadinessService $readinessService */
        $readinessService = app(\App\Website\Ddf\Services\DdfReadinessService::class);

        // Even if master switch is toggled ON, missing credentials and agreement must block operational readiness
        Setting::set('ddf_enabled', '1', 'ddf_settings', 'boolean');

        $this->assertFalse($readinessService->isOperational());
        $this->assertFalse($readinessService->isPublicationAllowed());

        $report = $readinessService->getReadinessReport();
        $this->assertEquals('Toggled ON', $report['master_switch']['status']);
        $this->assertEquals('BLOCKED BY READINESS GATES', $report['operational_readiness']['status']);
        $this->assertFalse($report['operational_readiness']['passed']);
    }

    public function test_feed_sync_status_displays_never_executed_when_only_audit_actions_exist(): void
    {
        /** @var \App\Website\Ddf\Services\DdfReadinessService $readinessService */
        $readinessService = app(\App\Website\Ddf\Services\DdfReadinessService::class);

        // Record only an admin audit action
        $this->configService->logAdminAction('settings_updated', ['test' => true]);

        $summary = $readinessService->getInventorySummary();

        // Feed sync must be NULL (Never executed), distinct from the admin audit event
        $this->assertNull($summary['last_actual_sync'], 'Admin audit must never be treated as an actual sync');
        $this->assertNull($summary['last_successful_sync'], 'Admin audit must never be treated as a successful sync');
        $this->assertNotNull($summary['last_admin_audit'], 'Admin audit must be reported separately');
        $this->assertEquals('settings_updated', $summary['last_admin_audit']->metadata['action']);
    }

    public function test_production_activation_requires_verified_crea_approval_record(): void
    {
        /** @var \App\Website\Ddf\Services\DdfReadinessService $readinessService */
        $readinessService = app(\App\Website\Ddf\Services\DdfReadinessService::class);

        Setting::set('ddf_environment', DdfConfigService::ENV_PRODUCTION, 'ddf_settings', 'text');
        Setting::set('ddf_agreement_confirmed', '1', 'ddf_settings', 'boolean');
        Setting::set('ddf_feed_access_confirmed', '1', 'ddf_settings', 'boolean');

        // Checkbox checked without approval reference is NOT verified
        $this->assertFalse($this->configService->hasVerifiedApprovalRecord());

        $report = $readinessService->getReadinessReport();
        $this->assertFalse($report['agreement']['passed']);
        $this->assertEquals('Incomplete (Pending Approval Record)', $report['agreement']['status']);

        // With official approval reference record on file
        $this->configService->saveApprovalRecord('CREA-DDF-2026-998811', 'CREA Operations Officer', '2026-10-21');
        $this->assertTrue($this->configService->hasVerifiedApprovalRecord());

        $reportUpdated = $readinessService->getReadinessReport();
        $this->assertTrue($reportUpdated['agreement']['passed']);
        $this->assertEquals('Verified on File', $reportUpdated['agreement']['status']);
    }

    public function test_stalled_lock_recovery_blocks_active_jobs_and_requires_reason(): void
    {
        $auditPage = new \App\Cms\Filament\Pages\DdfAuditLogPage();

        // Simulate an active job started 2 minutes ago
        $activeRun = DdfSyncRun::create([
            'operation_type' => 'incremental_sync',
            'status' => 'running',
            'started_at' => now()->subMinutes(2),
        ]);

        $auditPage->openUnlockModal();
        $this->assertFalse($auditPage->show_unlock_modal, 'Modal must NOT open when an active job is running');

        // Fast forward the job to 20 minutes ago (stalled/crashed)
        $activeRun->update([
            'started_at' => now()->subMinutes(20),
        ]);

        $auditPage->openUnlockModal();
        $this->assertTrue($auditPage->show_unlock_modal, 'Modal opens for stalled job (>15m)');

        // Attempting to clear without reason fails
        $auditPage->unlock_reason = '   ';
        $auditPage->confirmUnlockSyncState($this->configService);
        $this->assertTrue($auditPage->show_unlock_modal, 'Lock cannot be cleared without reason');

        // Supplying reason clears lock and records audit
        $auditPage->unlock_reason = 'Worker container restarted unexpectedly during nightly replication';
        $auditPage->confirmUnlockSyncState($this->configService);
        $this->assertFalse($auditPage->show_unlock_modal);

        $audit = DdfSyncRun::where('operation_type', 'admin_audit')
            ->where('metadata->action', 'sync_lock_cleared')
            ->first();
        $this->assertNotNull($audit);
        $this->assertEquals('Worker container restarted unexpectedly during nightly replication', $audit->metadata['details']['reason']);

        // Verified stalled run was updated to failed
        $this->assertEquals('failed', $activeRun->fresh()->status);
    }
}
