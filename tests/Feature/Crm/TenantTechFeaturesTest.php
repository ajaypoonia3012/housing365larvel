<?php

namespace Tests\Feature\Crm;

use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Transactions\Models\CrmFormTemplate;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Leasing\Models\CrmManagersLog;
use App\Crm\Contacts\Models\CrmTask;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Crm\Contacts\Models\RentalApplication;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Crm\Accounting\Services\AccountingService;
use App\Crm\Transactions\Services\FormGenerationService;
use App\Crm\Leasing\Services\LeaseLifecycleService;
use App\Crm\Leasing\Services\MoveInCalculatorService;
use Carbon\Carbon;
use Database\Seeders\CrmDemoSeeder;
use Database\Seeders\CrmStarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class TenantTechFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_managers_log_is_immutable_and_supports_addenda(): void
    {
        $pm = User::factory()->propertyManager()->create();
        $this->actingAs($pm);

        $log = CrmManagersLog::create([
            'category' => 'notice_served',
            'subject' => '24-Hour Entry Notice Delivered',
            'entry_body' => 'Posted on front door of Unit 101 at 10:15 AM.',
        ]);

        $this->assertNotEmpty($log->entry_hash);

        $addendum = CrmManagersLog::create([
            'parent_log_id' => $log->id,
            'category' => $log->category,
            'subject' => 'Follow-up Addendum',
            'entry_body' => 'Confirmed resident acknowledged via portal.',
        ]);

        $this->assertEquals($log->id, $addendum->parent_log_id);
        $this->assertCount(1, $log->fresh()->addenda);

        $this->expectException(LogicException::class);
        $log->update(['entry_body' => 'Tampered text']);
    }

    public function test_managers_log_cannot_be_deleted(): void
    {
        $log = CrmManagersLog::create([
            'category' => 'fair_housing',
            'subject' => 'Locked Fair Housing Entry',
            'entry_body' => 'Original timestamped record.',
        ]);

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_prorate_calculator_and_lease_conversion_carry_over_pets_and_vehicles(): void
    {
        $calc = app(MoveInCalculatorService::class);
        $summary = $calc->calculateMoveInSummary(3000.00, Carbon::parse('2026-06-16'), 3000.00, 300.00, 150.00);

        // June has 30 days; June 16..30 inclusive = 15 days => $1,500.00
        $this->assertTrue($summary['is_prorated']);
        $this->assertEquals(15, $summary['billable_days']);
        $this->assertEquals(1500.00, $summary['prorated_rent']);
        $this->assertEquals(4950.00, $summary['total_move_in_due']);

        $staff = User::factory()->propertyManager()->create();
        $property = Property::create([
            'title' => 'Berkeley Multiplex',
            'slug' => 'berkeley-multiplex',
            'city' => 'Beaverton',
            'state' => 'OR',
            'price' => 3000.00,
            'status' => 'Available',
        ]);

        $contact = CrmContact::create([
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Madison',
            'last_name' => 'Ringham',
            'email' => 'madison@example.com',
        ]);

        $app = RentalApplication::create([
            'property_id' => $property->id,
            'applicant_contact_id' => $contact->id,
            'status' => RentalApplication::STATUS_SCREENING,
            'desired_move_in_date' => '2026-06-16',
            'monthly_income' => 9500.00,
            'has_pets' => true,
            'pets_details' => [['type' => 'Dog', 'breed' => 'Golden Retriever']],
            'vehicles' => [['make' => 'Subaru', 'model' => 'Crosstrek', 'color' => 'Dark Grey', 'state' => 'OR', 'plate' => '8MAP715']],
        ]);

        $lease = app(LeaseLifecycleService::class)->convertApplicationToLease($app, [], $staff);

        $this->assertEquals(1500.00, (float) $lease->prorated_rent);
        $this->assertEquals('Subaru', $lease->vehicles[0]['make']);
        $this->assertEquals('Golden Retriever', $lease->pets_details[0]['breed']);
        $rentInv = $lease->invoices->firstWhere('category', 'rent');
        $this->assertEquals(1500.00, (float) $rentInv->total_amount);
    }

    public function test_public_application_requires_esign_consent_locks_raw_snapshot_and_logs_compliance(): void
    {
        $property = Property::create([
            'title' => 'Portland Townhome',
            'slug' => 'portland-townhome',
            'city' => 'Portland',
            'state' => 'OR',
            'price' => 2495.00,
            'status' => 'Available',
            'details' => ['show_on_website' => true, 'application_fee' => 50.00],
        ]);

        // Missing consent / signature fails validation
        $this->post('/properties/portland-townhome/apply', [
            'first_name' => 'Hannah',
            'last_name' => 'Reilly',
            'email' => 'hannah@example.com',
            'phone' => '650-772-2042',
            'desired_move_in_date' => '2026-12-12',
            'monthly_income' => 8500,
            'employer_name' => 'Oregon Health',
            'occupants_count' => 2,
        ])->assertSessionHasErrors(['consent_screening', 'applicant_signature_text']);

        // Valid submission with consent, co-applicant, pet, vehicle
        $this->post('/properties/portland-townhome/apply', [
            'first_name' => 'Hannah',
            'last_name' => 'Reilly',
            'email' => 'hannah@example.com',
            'phone' => '650-772-2042',
            'desired_move_in_date' => '2026-12-12',
            'monthly_income' => 8500,
            'employer_name' => 'Oregon Health',
            'occupants_count' => 3,
            'co_applicants_text' => 'Alyssa Anderson, Madison Ringham',
            'has_pets' => '1',
            'pet_type' => 'Cat',
            'pet_breed' => 'Tabby',
            'vehicle_make' => 'Hyundai',
            'vehicle_model' => 'Tucson',
            'vehicle_color' => 'White',
            'vehicle_state' => 'OR',
            'vehicle_plate' => '9LKP563',
            'consent_screening' => '1',
            'applicant_signature_text' => 'Hannah Reilly',
        ])->assertRedirect('/properties/portland-townhome/apply');

        $app = RentalApplication::latest()->firstOrFail();
        $this->assertTrue($app->consent_screening);
        $this->assertEquals('Hannah Reilly', $app->applicant_signature_text);
        $this->assertEquals(50.00, (float) $app->application_fee_amount);
        $this->assertEquals('unpaid', $app->application_fee_status);
        $this->assertCount(2, $app->co_applicants);
        $this->assertEquals('9LKP563', $app->vehicles[0]['plate']);
        $this->assertEquals('Hannah Reilly', $app->raw_snapshot['applicant_name']);

        // Immutable Manager's Log automatically recorded
        $this->assertDatabaseHas('crm_managers_logs', [
            'property_id' => $property->id,
            'category' => 'fair_housing',
        ]);
    }

    public function test_jurisdiction_favorites_and_batch_multi_unit_form_generation(): void
    {
        $this->seed(CrmStarterSeeder::class);
        $pm = User::factory()->propertyManager()->create();

        $property = Property::create([
            'title' => 'Riverfront Apartments',
            'slug' => 'riverfront-apartments',
            'address' => '500 River Pkwy',
            'city' => 'Portland',
            'state' => 'OR',
            'price' => 2100.00,
            'status' => 'Available',
        ]);

        $unit1 = CrmUnit::create(['property_id' => $property->id, 'unit_number' => '101', 'market_rent' => 2100, 'status' => CrmUnit::STATUS_OCCUPIED]);
        $unit2 = CrmUnit::create(['property_id' => $property->id, 'unit_number' => '102', 'market_rent' => 2150, 'status' => CrmUnit::STATUS_OCCUPIED]);

        $tenant1 = CrmContact::create(['contact_type' => CrmContact::TYPE_TENANT, 'first_name' => 'Unit', 'last_name' => 'One', 'email' => 'u1@example.com']);
        $lease1 = Lease::create([
            'lease_number' => 'LSE-U1',
            'property_id' => $property->id,
            'unit_id' => $unit1->id,
            'status' => Lease::STATUS_ACTIVE,
            'start_date' => '2026-01-01',
            'monthly_rent' => 2100.00,
        ]);
        $lease1->tenants()->attach($tenant1->id, ['role' => 'primary']);

        $template = CrmFormTemplate::where('code', 'RTA-STANDARD')->firstOrFail();
        $template->update(['jurisdiction' => 'OR', 'is_favorite' => true]);

        $envelopes = app(FormGenerationService::class)->generateBatchForUnits($template, [$unit1->id, $unit2->id], [], $pm);

        $this->assertCount(2, $envelopes);
        $this->assertStringContainsString('Unit 101', $envelopes[0]->title);
        $this->assertStringContainsString('Unit 102', $envelopes[1]->title);
        $this->assertEquals('u1@example.com', $envelopes[0]->recipients->first()->email);
    }

    public function test_crm_demo_seeder_is_idempotent_and_connects_all_modules(): void
    {
        $this->seed(CrmDemoSeeder::class);

        $firstCounts = [
            'contacts' => CrmContact::count(),
            'units' => CrmUnit::count(),
            'applications' => RentalApplication::count(),
            'leases' => Lease::count(),
            'work_orders' => WorkOrder::count(),
            'invoices' => CrmInvoice::count(),
            'statements' => OwnerStatement::count(),
            'transactions' => CrmTransaction::count(),
            'documents' => CrmDocument::count(),
            'tasks' => CrmTask::count(),
            'logs' => CrmManagersLog::count(),
            'envelopes' => CrmEsignEnvelope::count(),
        ];

        $this->seed(CrmDemoSeeder::class);

        $this->assertEquals($firstCounts['contacts'], CrmContact::count());
        $this->assertEquals($firstCounts['units'], CrmUnit::count());
        $this->assertEquals($firstCounts['applications'], RentalApplication::count());
        $this->assertEquals($firstCounts['leases'], Lease::count());
        $this->assertEquals($firstCounts['work_orders'], WorkOrder::count());
        $this->assertEquals($firstCounts['invoices'], CrmInvoice::count());
        $this->assertEquals($firstCounts['statements'], OwnerStatement::count());
        $this->assertEquals($firstCounts['transactions'], CrmTransaction::count());
        $this->assertEquals($firstCounts['documents'], CrmDocument::count());
        $this->assertEquals($firstCounts['tasks'], CrmTask::count());
        $this->assertEquals($firstCounts['logs'], CrmManagersLog::count());
        $this->assertEquals($firstCounts['envelopes'], CrmEsignEnvelope::count());

        // Verify cross-module links & WorkOrder vendor payable -> CrmLedgerEntry
        $lease = Lease::where('lease_number', 'LSE-DEMO-101')->firstOrFail();
        $this->assertGreaterThanOrEqual(2, $lease->tenants()->count());
        $this->assertNotNull($lease->unit);
        $this->assertNotNull($lease->application);

        $tx = CrmTransaction::where('file_number', 'TX-DEMO-001')->firstOrFail();
        $this->assertNotNull($tx->lease);
        $this->assertNotNull($tx->unit);
        $this->assertGreaterThanOrEqual(2, $tx->parties()->count());
        $this->assertGreaterThanOrEqual(4, $tx->checklistItems()->count());

        $vendorInvoice = CrmInvoice::where('invoice_number', 'INV-DEMO-VEND-1003')->firstOrFail();
        $this->assertEquals(CrmInvoice::DIRECTION_PAYABLE, $vendorInvoice->direction);
        $this->assertEquals('maintenance', $vendorInvoice->category);
        $this->assertDatabaseHas('crm_ledger_entries', [
            'invoice_id' => $vendorInvoice->id,
            'entry_type' => 'payable_accrual',
            'credit' => 325.00,
        ]);

        // Also test dynamic WorkOrder -> Vendor Payable invoice helper flow
        $workOrder = WorkOrder::where('ticket_number', 'WO-DEMO-1002')->firstOrFail();
        $pm = User::where('email', 'pm@housing365.com')->firstOrFail();
        $newPayable = app(AccountingService::class)->createInvoice([
            'property_id' => $workOrder->property_id,
            'unit_id' => $workOrder->unit_id,
            'lease_id' => $workOrder->lease_id,
            'contact_id' => $workOrder->vendor_contact_id,
            'direction' => CrmInvoice::DIRECTION_PAYABLE,
            'category' => 'maintenance',
            'description' => "Work Order {$workOrder->ticket_number}: {$workOrder->title}",
            'subtotal' => (float) $workOrder->estimated_cost,
            'total_amount' => (float) $workOrder->estimated_cost,
        ], $pm);

        $this->assertDatabaseHas('crm_ledger_entries', [
            'invoice_id' => $newPayable->id,
            'entry_type' => 'payable_accrual',
            'credit' => 680.00,
        ]);
    }
}
