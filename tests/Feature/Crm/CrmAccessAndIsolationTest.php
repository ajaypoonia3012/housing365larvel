<?php

namespace Tests\Feature\Crm;

use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Core\Models\User;
use App\Core\Services\BrandLogoService;
use Database\Seeders\CrmDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CrmAccessAndIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_roles_can_access_crm_panel_while_tenants_and_owners_are_blocked(): void
    {
        $broker = User::factory()->broker()->create();
        $agent = User::factory()->agent()->create();
        $pm = User::factory()->propertyManager()->create();
        $accountant = User::factory()->accountant()->create();
        $tenant = User::factory()->tenant()->create();
        $owner = User::factory()->owner()->create();

        $this->actingAs($broker)->get('/crm')->assertStatus(200);
        $this->actingAs($agent)->get('/crm')->assertStatus(200);
        $this->actingAs($pm)->get('/crm')->assertStatus(200);
        $this->actingAs($accountant)->get('/crm')->assertStatus(200);

        $this->actingAs($tenant)->get('/crm')->assertStatus(403);
        $this->actingAs($owner)->get('/crm')->assertStatus(403);
    }

    public function test_owners_and_tenants_can_access_portal_while_agents_are_blocked(): void
    {
        $owner = User::factory()->owner()->create();
        $tenant = User::factory()->tenant()->create();
        $agent = User::factory()->agent()->create();

        $this->actingAs($owner)->get('/portal')->assertStatus(200);
        $this->actingAs($tenant)->get('/portal')->assertStatus(200);
        $this->actingAs($agent)->get('/portal')->assertStatus(403);
    }

    public function test_admin_cms_is_restricted_to_super_admin_and_broker_and_robots_disallows_crm_and_portal(): void
    {
        $superAdmin = User::factory()->create();
        $tenant = User::factory()->tenant()->create();
        $agent = User::factory()->agent()->create();

        $this->actingAs($superAdmin)->get('/admin')->assertStatus(200);
        $this->actingAs($tenant)->get('/admin')->assertStatus(403);
        $this->actingAs($agent)->get('/admin')->assertStatus(403);

        $robots = $this->get('/robots.txt')->assertStatus(200)->getContent();
        $this->assertStringContainsString('Disallow: /admin/', $robots);
        $this->assertStringContainsString('Disallow: /crm/', $robots);
        $this->assertStringContainsString('Disallow: /portal/', $robots);
    }

    public function test_all_crm_and_portal_resource_routes_render_cleanly(): void
    {
        $broker = User::factory()->broker()->create();

        $crmPaths = [
            '/crm/crm-contacts',
            '/crm/rental-applications',
            '/crm/crm-tasks',
            '/crm/crm-units',
            '/crm/leases',
            '/crm/work-orders',
            '/crm/crm-transactions',
            '/crm/checklist-templates',
            '/crm/crm-documents',
            '/crm/crm-invoices',
            '/crm/crm-payments',
            '/crm/owner-statements',
            '/crm/pipeline-kanban-page',
            '/crm/crm-esign-envelopes',
            '/crm/crm-form-templates',
            '/crm/crm-clauses',
            '/crm/crm-form-packets',
            '/crm/crm-managers-logs',
            '/crm/mailbox',
            '/crm/crm-mail-accounts',
        ];

        foreach ($crmPaths as $path) {
            $this->actingAs($broker)->get($path)->assertStatus(200);
        }

        $superAdmin = User::factory()->create();

        $portalPaths = [
            '/portal/portal-leases',
            '/portal/portal-invoices',
            '/portal/portal-work-orders',
            '/portal/portal-owner-statements',
            '/portal/portal-documents',
            '/portal/portal-esign-envelopes',
            '/portal/messages',
        ];

        foreach ($portalPaths as $path) {
            $this->actingAs($superAdmin)->get($path)->assertStatus(200);
        }
    }

    public function test_unified_housing365_brand_logo_renders_across_admin_crm_portal_and_studio(): void
    {
        $this->seed(CrmDemoSeeder::class);

        $superAdmin = User::factory()->create();
        $broker = User::where('email', 'broker@housing365.com')->firstOrFail();
        $tenant = User::where('email', 'tenant.demo@housing365.com')->firstOrFail();
        $envelope = CrmEsignEnvelope::firstOrFail();

        $adminLoginHtml = $this->get('/admin/login')->assertStatus(200)->getContent();
        $crmLoginHtml = $this->get('/crm/login')->assertStatus(200)->getContent();
        $portalLoginHtml = $this->get('/portal/login')->assertStatus(200)->getContent();

        $adminHtml = $this->actingAs($superAdmin)->get('/admin')->assertStatus(200)->getContent();
        $this->flushSession();
        $crmHtml = $this->actingAs($broker)->get('/crm')->assertStatus(200)->getContent();
        $this->flushSession();
        $portalHtml = $this->actingAs($tenant)->get('/portal')->assertStatus(200)->getContent();
        $this->flushSession();
        $studioHtml = $this->actingAs($broker)->get(route('crm.esign-studio.show', $envelope))->assertStatus(200)->getContent();

        foreach ([$adminLoginHtml, $crmLoginHtml, $portalLoginHtml, $adminHtml, $crmHtml, $portalHtml, $studioHtml] as $html) {
            $this->assertStringContainsString('Housing365', $html);
            $this->assertStringContainsString('images/housing365-internal-logo.jpg', $html);
        }

        $this->assertStringContainsString('112px', $adminLoginHtml);
        $this->assertStringContainsString('112px', $crmLoginHtml);
        $this->assertStringContainsString('112px', $portalLoginHtml);
        $this->assertStringContainsString('CMS', $adminHtml);
        $this->assertStringContainsString('CRM', $crmHtml);
        $this->assertStringContainsString('PORTAL', $portalHtml);
        $this->assertStringContainsString('DigiSign', $studioHtml);
    }

    public function test_brand_logo_library_supports_storing_multiple_logos_switching_and_deleting(): void
    {
        Storage::fake('public');
        $this->seed(CrmDemoSeeder::class);

        $broker = User::where('email', 'broker@housing365.com')->firstOrFail();
        $tenant = User::where('email', 'tenant.demo@housing365.com')->firstOrFail();

        $this->actingAs($broker)->get('/admin/brand-logo-settings')->assertStatus(200);
        $this->actingAs($broker)->get('/crm/brand-logo-settings')->assertStatus(200);
        $this->flushSession();
        $this->actingAs($tenant)->get('/admin/brand-logo-settings')->assertStatus(403);
        $this->flushSession();

        $service = app(BrandLogoService::class);
        $this->assertCount(4, $service->allLogos());

        // Switch active internal logo to a preset & set login override
        $service->setActiveLogo('horizontal-wordmark', 'internal');
        $service->setActiveLogo('circle-icon', 'login');

        $crmHtml = $this->actingAs($broker)->get('/crm')->assertStatus(200)->getContent();
        $this->assertStringContainsString('logo.png', $crmHtml);

        auth()->logout();
        $this->flushSession();
        $loginHtml = $this->get('/crm/login')->assertStatus(200)->getContent();
        $this->assertStringContainsString('logo-icon.png', $loginHtml);

        // Upload custom 5th logo and activate immediately
        $file = UploadedFile::fake()->image('custom-crest.png', 240, 240);
        $created = $service->addUploadedLogo('Housing365 Gold Crest', $file, true);

        $this->assertCount(5, $service->allLogos());
        Storage::disk('public')->assertExists($created['path']);

        $crmUpdatedHtml = $this->actingAs($broker)->get('/crm')->assertStatus(200)->getContent();
        $this->assertStringContainsString($created['path'], $crmUpdatedHtml);

        // Delete custom logo -> removes file & restores default stacked-emblem
        $this->assertTrue($service->deleteCustomLogo($created['id']));
        Storage::disk('public')->assertMissing($created['path']);
        $this->assertEquals(BrandLogoService::DEFAULT_LOGO_ID, $service->getActiveLogoId(false));
    }
}
