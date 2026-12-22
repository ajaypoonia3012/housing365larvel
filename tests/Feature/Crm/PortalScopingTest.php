<?php

namespace Tests\Feature\Crm;

use App\Portal\Filament\Resources\PortalInvoices\PortalInvoiceResource;
use App\Portal\Filament\Resources\PortalLeases\PortalLeaseResource;
use App\Portal\Filament\Resources\PortalOwnerStatements\PortalOwnerStatementResource;
use App\Portal\Filament\Resources\PortalWorkOrders\PortalWorkOrderResource;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Core\Models\Property;
use App\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalScopingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_and_owner_queries_are_strictly_scoped_to_their_own_records(): void
    {
        $tenantAUser = User::factory()->tenant()->create();
        $tenantBUser = User::factory()->tenant()->create();
        $ownerAUser = User::factory()->owner()->create();

        $tenantAContact = CrmContact::create([
            'user_id' => $tenantAUser->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Tenant',
            'last_name' => 'Alpha',
            'email' => $tenantAUser->email,
        ]);

        $tenantBContact = CrmContact::create([
            'user_id' => $tenantBUser->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Tenant',
            'last_name' => 'Beta',
            'email' => $tenantBUser->email,
        ]);

        $ownerAContact = CrmContact::create([
            'user_id' => $ownerAUser->id,
            'contact_type' => CrmContact::TYPE_OWNER,
            'first_name' => 'Owner',
            'last_name' => 'Alpha',
            'email' => $ownerAUser->email,
        ]);

        $propA = Property::create([
            'title' => 'Alpha Condo',
            'slug' => 'alpha-condo',
            'city' => 'Toronto',
            'price' => 2500.00,
            'status' => 'Rented',
        ]);
        $propA->owners()->attach($ownerAContact->id, ['ownership_percentage' => 100, 'management_fee_percent' => 8]);

        $propB = Property::create([
            'title' => 'Beta House',
            'slug' => 'beta-house',
            'city' => 'Ottawa',
            'price' => 3100.00,
            'status' => 'Rented',
        ]);

        $leaseA = Lease::create([
            'lease_number' => 'LSE-ALPHA-1',
            'property_id' => $propA->id,
            'status' => Lease::STATUS_ACTIVE,
            'start_date' => '2026-01-01',
            'monthly_rent' => 2500.00,
        ]);
        $leaseA->tenants()->attach($tenantAContact->id, ['role' => 'primary']);

        $leaseB = Lease::create([
            'lease_number' => 'LSE-BETA-1',
            'property_id' => $propB->id,
            'status' => Lease::STATUS_ACTIVE,
            'start_date' => '2026-01-01',
            'monthly_rent' => 3100.00,
        ]);
        $leaseB->tenants()->attach($tenantBContact->id, ['role' => 'primary']);

        CrmInvoice::create([
            'invoice_number' => 'INV-ALPHA-1',
            'property_id' => $propA->id,
            'lease_id' => $leaseA->id,
            'contact_id' => $tenantAContact->id,
            'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
            'category' => 'rent',
            'description' => 'Alpha Rent',
            'issue_date' => '2026-06-01',
            'due_date' => '2026-06-01',
            'subtotal' => 2500.00,
            'total_amount' => 2500.00,
            'status' => CrmInvoice::STATUS_OPEN,
        ]);

        CrmInvoice::create([
            'invoice_number' => 'INV-BETA-1',
            'property_id' => $propB->id,
            'lease_id' => $leaseB->id,
            'contact_id' => $tenantBContact->id,
            'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
            'category' => 'rent',
            'description' => 'Beta Rent',
            'issue_date' => '2026-06-01',
            'due_date' => '2026-06-01',
            'subtotal' => 3100.00,
            'total_amount' => 3100.00,
            'status' => CrmInvoice::STATUS_OPEN,
        ]);

        $draftStmt = OwnerStatement::create([
            'statement_number' => 'STMT-DRAFT-1',
            'property_id' => $propA->id,
            'owner_contact_id' => $ownerAContact->id,
            'period_start' => '2026-05-01',
            'period_end' => '2026-05-31',
            'status' => OwnerStatement::STATUS_DRAFT,
        ]);

        $pubStmt = OwnerStatement::create([
            'statement_number' => 'STMT-PUB-1',
            'property_id' => $propA->id,
            'owner_contact_id' => $ownerAContact->id,
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'status' => OwnerStatement::STATUS_PUBLISHED,
        ]);

        // Tenant A scoping
        $this->actingAs($tenantAUser);
        $this->assertFalse(PortalOwnerStatementResource::canAccess());
        $this->assertEquals([$leaseA->id], PortalLeaseResource::getEloquentQuery()->pluck('id')->all());
        $this->assertEquals(['INV-ALPHA-1'], PortalInvoiceResource::getEloquentQuery()->pluck('invoice_number')->all());
        $this->get('/portal/portal-leases')->assertStatus(200)->assertSee('LSE-ALPHA-1')->assertDontSee('LSE-BETA-1');
        $this->get('/portal/portal-invoices')->assertStatus(200)->assertSee('INV-ALPHA-1')->assertDontSee('INV-BETA-1');
        $this->get('/portal/portal-work-orders')->assertStatus(200);
        $this->assertTrue(PortalWorkOrderResource::canCreate());

        // Owner A scoping (sees published statements only, not drafts, and only Alpha lease)
        $this->actingAs($ownerAUser);
        $this->assertTrue(PortalOwnerStatementResource::canAccess());
        $this->assertEquals([$leaseA->id], PortalLeaseResource::getEloquentQuery()->pluck('id')->all());
        $this->assertEquals([$pubStmt->id], PortalOwnerStatementResource::getEloquentQuery()->pluck('id')->all());
        $this->get('/portal/portal-owner-statements')->assertStatus(200)->assertSee($pubStmt->statement_number)->assertDontSee($draftStmt->statement_number);
    }
}
