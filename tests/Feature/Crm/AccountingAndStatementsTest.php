<?php

namespace Tests\Feature\Crm;

use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Accounting\Models\CrmLedgerEntry;
use App\Crm\Leasing\Models\Lease;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Crm\Accounting\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingAndStatementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_rent_roll_generation_is_idempotent_and_owner_statement_computes_net_payout(): void
    {
        $accountant = User::factory()->accountant()->create();

        $owner = CrmContact::create([
            'contact_type' => CrmContact::TYPE_OWNER,
            'first_name' => 'Morgan',
            'last_name' => 'Landlord',
            'email' => 'morgan@example.com',
        ]);

        $tenant = CrmContact::create([
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Taylor',
            'last_name' => 'Renter',
            'email' => 'taylor@example.com',
        ]);

        $vendor = CrmContact::create([
            'contact_type' => CrmContact::TYPE_VENDOR,
            'first_name' => 'Rapid',
            'last_name' => 'Plumbing',
            'email' => 'billing@rapidplumbing.example.com',
        ]);

        $property = Property::create([
            'title' => 'Annex Duplex',
            'slug' => 'annex-duplex',
            'city' => 'Toronto',
            'price' => 3000.00,
            'status' => 'Rented',
        ]);
        $property->owners()->attach($owner->id, [
            'ownership_percentage' => 100.00,
            'management_fee_percent' => 10.00,
        ]);

        $lease = Lease::create([
            'lease_number' => 'LSE-202601-TEST1',
            'property_id' => $property->id,
            'lease_type' => 'fixed',
            'status' => Lease::STATUS_ACTIVE,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'monthly_rent' => 3000.00,
            'rent_due_day' => 1,
        ]);
        $lease->tenants()->attach($tenant->id, ['role' => 'primary', 'responsibility_percent' => 100.00]);

        $billingMonth = Carbon::parse('2026-06-01');
        $accounting = app(AccountingService::class);

        $firstRun = $accounting->generateMonthlyRentInvoices($billingMonth, $accountant);
        $secondRun = $accounting->generateMonthlyRentInvoices($billingMonth, $accountant);

        $this->assertEquals(1, $firstRun['created']);
        $this->assertEquals(0, $secondRun['created']);
        $this->assertEquals(1, $secondRun['skipped']);

        $rentInvoice = CrmInvoice::where('lease_id', $lease->id)->firstOrFail();

        // Record partial then full payment
        $accounting->recordPayment($rentInvoice, [
            'amount' => 1000.00,
            'payment_method' => 'e_transfer',
            'paid_at' => '2026-06-01 10:00:00',
        ], $accountant);

        $this->assertEquals(CrmInvoice::STATUS_PARTIAL, $rentInvoice->fresh()->status);

        $accounting->recordPayment($rentInvoice->fresh(), [
            'amount' => 2000.00,
            'payment_method' => 'e_transfer',
            'paid_at' => '2026-06-02 10:00:00',
        ], $accountant);

        $this->assertEquals(CrmInvoice::STATUS_PAID, $rentInvoice->fresh()->status);

        // Record and pay a $400 vendor expense in June 2026
        $vendorBill = $accounting->createInvoice([
            'property_id' => $property->id,
            'contact_id' => $vendor->id,
            'direction' => CrmInvoice::DIRECTION_PAYABLE,
            'category' => 'maintenance',
            'description' => 'Sink faucet replacement',
            'issue_date' => '2026-06-10',
            'due_date' => '2026-06-15',
            'subtotal' => 400.00,
            'total_amount' => 400.00,
        ], $accountant);

        $accounting->recordPayment($vendorBill, [
            'amount' => 400.00,
            'payment_method' => 'ach',
            'paid_at' => '2026-06-12 14:00:00',
        ], $accountant);

        $statement = $accounting->generateOwnerStatement(
            $property,
            $owner,
            Carbon::parse('2026-06-01'),
            Carbon::parse('2026-06-30'),
            $accountant
        );

        // Gross: 3000, Expenses: 400, 10% Mgmt Fee: 300, Net Payout: 2300
        $this->assertEquals(3000.00, (float) $statement->gross_income);
        $this->assertEquals(400.00, (float) $statement->total_expenses);
        $this->assertEquals(300.00, (float) $statement->management_fee);
        $this->assertEquals(2300.00, (float) $statement->net_payout);
        $this->assertGreaterThanOrEqual(4, CrmLedgerEntry::where('property_id', $property->id)->count());
    }
}
