<?php

namespace Tests\Feature\Crm;

use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Contacts\Models\RentalApplication;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Crm\Leasing\Services\LeaseLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeasingAndWorkOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_converting_approved_application_creates_active_lease_invoices_and_occupies_unit(): void
    {
        $staff = User::factory()->propertyManager()->create();
        $property = Property::create([
            'title' => 'Harbourfront Tower',
            'slug' => 'harbourfront-tower',
            'city' => 'Toronto',
            'price' => 3200.00,
            'status' => 'Available',
        ]);

        $unit = CrmUnit::create([
            'property_id' => $property->id,
            'unit_number' => '1204',
            'bedrooms' => 2,
            'bathrooms' => 2.0,
            'market_rent' => 3250.00,
            'status' => CrmUnit::STATUS_VACANT,
        ]);

        $tenant = CrmContact::create([
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Alex',
            'last_name' => 'Rivera',
            'email' => 'alex.rivera@example.com',
        ]);

        $application = RentalApplication::create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'applicant_contact_id' => $tenant->id,
            'status' => RentalApplication::STATUS_SCREENING,
            'desired_move_in_date' => '2026-05-01',
            'monthly_income' => 11500.00,
        ]);

        $service = app(LeaseLifecycleService::class);
        $lease = $service->convertApplicationToLease($application, [], $staff);

        $this->assertEquals(Lease::STATUS_ACTIVE, $lease->status);
        $this->assertEquals(3250.00, (float) $lease->monthly_rent);
        $this->assertTrue($lease->tenants->contains('id', $tenant->id));
        $this->assertEquals(CrmUnit::STATUS_OCCUPIED, $unit->fresh()->status);
        $this->assertEquals(RentalApplication::STATUS_APPROVED, $application->fresh()->status);
        $this->assertCount(2, $lease->invoices);

        $service->terminateLease($lease, now(), $staff);
        $this->assertEquals(Lease::STATUS_TERMINATED, $lease->fresh()->status);
        $this->assertEquals(CrmUnit::STATUS_VACANT, $unit->fresh()->status);
    }

    public function test_work_order_policy_restricts_estimate_approval_to_property_owner_or_broker(): void
    {
        $ownerUser = User::factory()->owner()->create();
        $otherOwnerUser = User::factory()->owner()->create();

        $ownerContact = CrmContact::create([
            'user_id' => $ownerUser->id,
            'contact_type' => CrmContact::TYPE_OWNER,
            'first_name' => 'Jordan',
            'last_name' => 'Owner',
            'email' => $ownerUser->email,
        ]);

        $otherContact = CrmContact::create([
            'user_id' => $otherOwnerUser->id,
            'contact_type' => CrmContact::TYPE_OWNER,
            'first_name' => 'Other',
            'last_name' => 'Owner',
            'email' => $otherOwnerUser->email,
        ]);

        $property = Property::create([
            'title' => 'Yorkville Suite',
            'slug' => 'yorkville-suite',
            'city' => 'Toronto',
            'price' => 2800.00,
            'status' => 'Available',
        ]);
        $property->owners()->attach($ownerContact->id, ['ownership_percentage' => 100, 'management_fee_percent' => 8]);

        $workOrder = WorkOrder::create([
            'ticket_number' => 'WO-202612-0001',
            'property_id' => $property->id,
            'title' => 'Furnace Blower Replacement',
            'description' => 'Noisy blower motor needs replacement.',
            'category' => 'hvac',
            'priority' => 'high',
            'status' => WorkOrder::STATUS_AWAITING_OWNER_APPROVAL,
            'estimated_cost' => 650.00,
        ]);

        $this->assertTrue($ownerUser->can('approveEstimate', $workOrder));
        $this->assertFalse($otherOwnerUser->can('approveEstimate', $workOrder));
    }
}
