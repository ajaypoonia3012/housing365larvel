<?php

namespace Tests\Feature\Ddf;

use App\Website\Ddf\Models\DdfProperty;
use App\Core\Models\Property;
use App\Core\Models\Setting;
use App\Core\Models\User;
use App\Website\Ddf\Services\DdfAuthenticationService;
use App\Website\Ddf\Services\DdfConfigService;
use App\Website\Ddf\Services\DdfLeadService;
use App\Website\Ddf\Services\DdfReadinessService;
use App\Website\Ddf\Services\DdfReconciliationService;
use App\Website\Ddf\Services\DdfReplicationService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DdfSecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected DdfConfigService $configService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configService = app(DdfConfigService::class);
    }

    /**
     * AUDIT 1: Unauthorized guests are strictly redirected to login for all DDF admin pages.
     */
    public function test_unauthorized_guests_are_redirected_to_login(): void
    {
        $ddfPages = [
            '/admin/ddf-readiness-page',
            '/admin/ddf-credentials-page',
            '/admin/ddf-settings-page',
            '/admin/ddf-sync-page',
            '/admin/ddf-properties',
            '/admin/ddf-leads',
            '/admin/ddf-analytics-page',
            '/admin/ddf-audit-log-page',
        ];

        foreach ($ddfPages as $page) {
            $response = $this->get($page);
            $response->assertRedirect('/admin/login');
        }
    }

    /**
     * AUDIT 2: Secrets remain masked after saving and never appear in HTML response or Livewire snapshot.
     */
    public function test_saved_secret_is_never_rendered_in_html_dom_or_state(): void
    {
        $user = User::factory()->create(['email' => 'auditor@housing365.ca']);
        $rawSecret = 'TOP-SECRET-AUDIT-KEY-999888';

        $this->configService->saveCredentials('audit-client-id', $rawSecret, DdfConfigService::ENV_TEST);

        $response = $this->actingAs($user)->get('/admin/ddf-credentials-page');
        $response->assertOk();

        $content = $response->getContent();

        // 1. Raw secret must NEVER appear anywhere in the HTML payload
        $this->assertStringNotContainsString($rawSecret, $content, 'SECURITY VIOLATION: Raw client secret found in HTML page state!');

        // 2. Encrypted string should not be directly leaked to client
        $encryptedSecret = Setting::get('ddf_test_client_secret_enc');
        $this->assertNotEmpty($encryptedSecret);
        $this->assertStringNotContainsString($encryptedSecret, $content, 'SECURITY VIOLATION: Raw ciphertext found in HTML page state!');

        // 3. Masked string MUST appear
        $this->assertStringContainsString('••••••••••••••••', $content);
        $this->assertStringContainsString('audit-client-id', $content);
    }

    /**
     * AUDIT 3: Backend feature gates remain completely locked in dormant mode.
     */
    public function test_all_backend_feature_gates_remain_strictly_effective(): void
    {
        /** @var DdfReadinessService $readiness */
        $readiness = app(DdfReadinessService::class);
        $this->assertFalse($readiness->isPublicationAllowed(), 'Publication gate must remain locked');

        /** @var DdfAuthenticationService $auth */
        $auth = app(DdfAuthenticationService::class);
        try {
            $auth->getAccessToken();
            $this->fail('Outbound token request was not blocked');
        } catch (Exception $e) {
            $this->assertStringContainsString('CREA DDF® module is disabled', $e->getMessage());
        }

        /** @var DdfReplicationService $replication */
        $replication = app(DdfReplicationService::class);
        try {
            $replication->runReplication();
            $this->fail('Replication was not blocked');
        } catch (Exception $e) {
            $this->assertStringContainsString('disabled', $e->getMessage());
        }

        /** @var DdfReconciliationService $reconciliation */
        $reconciliation = app(DdfReconciliationService::class);
        try {
            $reconciliation->reconcile();
            $this->fail('Reconciliation was not blocked');
        } catch (Exception $e) {
            $this->assertStringContainsString('disabled', $e->getMessage());
        }

        // Public discovery route must return 200 with dormant disabled view
        $discoveryResponse = $this->get('/property-discovery');
        $discoveryResponse->assertOk();
        $discoveryResponse->assertSee('Pre-Approval Gating');

        // Inquiry attempt must be blocked with HTTP 403
        DdfProperty::create([
            'listing_key' => 'AUDIT-PROP-1',
            'standard_status' => 'Active',
            'city' => 'Toronto',
        ]);

        $inquiryResponse = $this->postJson('/property-discovery/AUDIT-PROP-1/inquire', [
            'name' => 'Auditor',
            'email' => 'auditor@example.com',
            'consent' => true,
        ]);
        $inquiryResponse->assertStatus(403);
    }

    /**
     * AUDIT 4: Existing Housing365 rental workflows continue to work completely unaffected.
     */
    public function test_existing_rental_workflows_function_normally(): void
    {
        // 1. Create native Housing365 rental listing
        $rental = Property::create([
            'title' => 'Downtown Luxury Suite',
            'slug' => 'downtown-luxury-suite',
            'description' => 'Beautiful rental property in downtown Toronto.',
            'address' => '100 University Ave',
            'city' => 'Toronto',
            'state' => 'Ontario',
            'postal_code' => 'M5V 2T6',
            'price' => 2800,
            'bedrooms' => 2,
            'bathrooms' => 2,
            'property_type' => 'Apartment',
            'status' => 'Available',
            'featured' => true,
        ]);

        // 2. Public rentals listing route
        $rentalsResponse = $this->get('/properties');
        $rentalsResponse->assertOk();
        $rentalsResponse->assertSee('Downtown Luxury Suite');

        // 3. Rental detail route
        $detailResponse = $this->get('/properties/downtown-luxury-suite');
        $detailResponse->assertOk();
        $detailResponse->assertSee('Downtown Luxury Suite');
        $detailResponse->assertSee('2,800');

        // 4. Inquire on native rental listing
        $inquiryResponse = $this->post('/inquiry', [
            'name' => 'Jane Doe',
            'email' => 'jane.doe@example.com',
            'phone' => '416-555-0199',
            'subject' => 'Rental Inquiry for Downtown Luxury Suite',
            'message' => 'I would like to schedule a viewing of this downtown suite.',
        ]);
        $inquiryResponse->assertRedirect();
        $inquiryResponse->assertSessionHas('success');

        $this->assertDatabaseHas('inquiries', [
            'email' => 'jane.doe@example.com',
        ]);

        // 5. Public core pages load
        $this->get('/')->assertOk();
        $this->get('/services')->assertOk();
        $this->get('/blog')->assertOk();

        // 6. Admin can manage native rentals without DDF mixing
        $admin = User::factory()->create();
        $adminResponse = $this->actingAs($admin)->get('/admin/properties');
        $adminResponse->assertOk();
        $adminResponse->assertSee('Downtown Luxury Suite');
    }
}
