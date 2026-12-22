<?php

namespace Database\Seeders;

use App\Crm\Models\CrmActivity;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Transactions\Models\CrmFormTemplate;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Mailbox\Models\CrmMailAccount;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Leasing\Models\CrmManagersLog;
use App\Crm\Contacts\Models\CrmTask;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Crm\Leasing\Models\PropertyOwner;
use App\Crm\Contacts\Models\RentalApplication;
use App\Crm\Transactions\Models\TransactionChecklistItem;
use App\Crm\Transactions\Models\TransactionParty;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\Inquiry;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Crm\Accounting\Services\AccountingService;
use App\Crm\Transactions\Services\FormGenerationService;
use App\Crm\Mailbox\Services\MailboxService;
use App\Crm\Leasing\Services\MoveInCalculatorService;
use App\Crm\Transactions\Services\TransactionComplianceService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class CrmDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CrmStarterSeeder::class);

        // 1. Staff & Portal Users (all demo passwords: "password")
        $broker = $this->upsertUser('broker@housing365.com', 'Evelyn Brooks (Broker)', User::ROLE_BROKER);
        $agent = $this->upsertUser('agent@housing365.com', 'Marcus Vance (Agent)', User::ROLE_AGENT);
        $pm = $this->upsertUser('pm@housing365.com', 'Claire Bennett (PM)', User::ROLE_PROPERTY_MANAGER);
        $accountant = $this->upsertUser('accountant@housing365.com', 'David Chen (Accountant)', User::ROLE_ACCOUNTANT);
        $ownerUser = $this->upsertUser('owner.demo@housing365.com', 'Victoria Sterling', User::ROLE_OWNER);
        $tenantUser = $this->upsertUser('tenant.demo@housing365.com', 'Jordan Mercer', User::ROLE_TENANT);

        // 2. Ensure Showcase Properties exist
        $condo = Property::firstOrCreate(
            ['slug' => '2-bedroom-condo-toronto'],
            [
                'title' => '2 Bedroom Condo',
                'address' => '18 Harbour St, Downtown Waterfront',
                'city' => 'Toronto',
                'state' => 'Ontario',
                'country' => 'CA',
                'postal_code' => 'M5J 2N8',
                'price' => 2450.00,
                'price_frequency' => 'month',
                'bedrooms' => 2,
                'bathrooms' => 2.0,
                'sqft' => 850,
                'property_type' => 'Condo',
                'status' => 'Available',
                'featured' => true,
                'amenities' => ['Balcony', 'In-Suite Laundry', 'Concierge', 'Gym'],
                'description' => 'Modern 2-bedroom waterfront residence.',
            ]
        );

        $home = Property::firstOrCreate(
            ['slug' => 'spacious-family-home-vancouver'],
            [
                'title' => 'Spacious Family Home',
                'address' => '4120 Sasamat St, West Point Grey',
                'city' => 'Vancouver',
                'state' => 'British Columbia',
                'country' => 'CA',
                'postal_code' => 'V6R 1B2',
                'price' => 3200.00,
                'price_frequency' => 'month',
                'bedrooms' => 4,
                'bathrooms' => 3.0,
                'sqft' => 2100,
                'property_type' => 'House',
                'status' => 'Available',
                'featured' => true,
                'amenities' => ['Private Garden', 'Garage Parking', 'Fireplace'],
                'description' => 'Spacious 4-bedroom family residence with garden suite.',
            ]
        );

        // 3. Contacts (Owners, Tenants, Applicant, Vendor)
        $ownerContact = CrmContact::updateOrCreate(
            ['email' => 'owner.demo@housing365.com'],
            [
                'contact_type' => CrmContact::TYPE_OWNER,
                'first_name' => 'Victoria',
                'last_name' => 'Sterling',
                'company_name' => 'Sterling Waterfront Holdings Ltd.',
                'phone' => '(416) 555-0148',
                'city' => 'Toronto',
                'state' => 'ON',
                'country' => 'CA',
                'assigned_to' => $broker->id,
                'user_id' => $ownerUser->id,
                'tags' => ['VIP Landlord', 'Multi-Asset'],
            ]
        );

        $tenantContact = CrmContact::updateOrCreate(
            ['email' => 'tenant.demo@housing365.com'],
            [
                'contact_type' => CrmContact::TYPE_TENANT,
                'first_name' => 'Jordan',
                'last_name' => 'Mercer',
                'phone' => '(416) 555-0192',
                'city' => 'Toronto',
                'state' => 'ON',
                'country' => 'CA',
                'assigned_to' => $agent->id,
                'user_id' => $tenantUser->id,
                'tags' => ['Verified Resident'],
            ]
        );

        $coTenantContact = CrmContact::firstOrCreate(
            ['email' => 'alex.mercer@example.com'],
            [
                'contact_type' => CrmContact::TYPE_TENANT,
                'first_name' => 'Alex',
                'last_name' => 'Mercer',
                'phone' => '(416) 555-0193',
                'city' => 'Toronto',
                'state' => 'ON',
                'country' => 'CA',
                'assigned_to' => $agent->id,
            ]
        );

        $vancouverTenant = CrmContact::firstOrCreate(
            ['email' => 'elena.rossi@example.com'],
            [
                'contact_type' => CrmContact::TYPE_TENANT,
                'first_name' => 'Elena',
                'last_name' => 'Rossi',
                'phone' => '(604) 555-0174',
                'city' => 'Vancouver',
                'state' => 'BC',
                'country' => 'CA',
                'assigned_to' => $pm->id,
            ]
        );

        $applicantContact = CrmContact::firstOrCreate(
            ['email' => 'nina.patel@example.com'],
            [
                'contact_type' => CrmContact::TYPE_TENANT,
                'first_name' => 'Nina',
                'last_name' => 'Patel',
                'phone' => '(416) 555-0188',
                'city' => 'Toronto',
                'state' => 'ON',
                'country' => 'CA',
                'assigned_to' => $agent->id,
                'tags' => ['Hot Prospect'],
            ]
        );

        $vendorContact = CrmContact::firstOrCreate(
            ['email' => 'dispatch@northstarhvac.example.com'],
            [
                'contact_type' => CrmContact::TYPE_VENDOR,
                'first_name' => 'NorthStar',
                'last_name' => 'Mechanical',
                'company_name' => 'NorthStar HVAC & Plumbing Inc.',
                'phone' => '(416) 555-0120',
                'city' => 'Toronto',
                'state' => 'ON',
                'country' => 'CA',
                'assigned_to' => $pm->id,
                'tags' => ['HVAC', 'Plumbing', '24/7 Emergency'],
            ]
        );

        // 4. Property Ownership Links
        PropertyOwner::updateOrCreate(
            ['property_id' => $condo->id, 'contact_id' => $ownerContact->id],
            ['ownership_percentage' => 100.00, 'management_fee_percent' => 8.00, 'is_primary' => true]
        );
        PropertyOwner::updateOrCreate(
            ['property_id' => $home->id, 'contact_id' => $ownerContact->id],
            ['ownership_percentage' => 100.00, 'management_fee_percent' => 8.00, 'is_primary' => true]
        );

        // 5. Units
        $unit101 = CrmUnit::updateOrCreate(
            ['property_id' => $condo->id, 'unit_number' => '101'],
            [
                'floor' => '10',
                'bedrooms' => 2,
                'bathrooms' => 2.0,
                'sqft' => 850,
                'market_rent' => 2450.00,
                'status' => CrmUnit::STATUS_OCCUPIED,
                'amenities' => ['Balcony', 'Parking #P2-14'],
                'utility_providers' => [
                    'responsibility' => 'Water & Heat Included',
                    'electricity_provider' => 'Toronto Hydro',
                    'electricity_meter' => 'TH-101-8842',
                    'electricity_included' => false,
                    'gas_provider' => 'Enbridge Gas (Central Heat)',
                    'gas_meter' => 'CENTRAL-10',
                    'gas_included' => true,
                    'water_provider' => 'City of Toronto Water',
                    'water_meter' => 'BUILDING-MASTER',
                    'water_included' => true,
                    'internet_provider' => 'Beanfield Fibre 1Gbps',
                    'internet_included' => true,
                    'trash_provider' => 'Condo Compactor Chute',
                    'trash_included' => true,
                    'utility_notes' => 'Tenant registers individual Toronto Hydro sub-meter account before key release.',
                ],
            ]
        );
        $unit102 = CrmUnit::updateOrCreate(
            ['property_id' => $condo->id, 'unit_number' => '102'],
            [
                'floor' => '10',
                'bedrooms' => 2,
                'bathrooms' => 2.0,
                'sqft' => 880,
                'market_rent' => 2550.00,
                'status' => CrmUnit::STATUS_VACANT,
                'amenities' => ['Lake View', 'Locker #L-28'],
                'utility_providers' => [
                    'responsibility' => 'Water & Heat Included',
                    'electricity_provider' => 'Toronto Hydro',
                    'electricity_meter' => 'TH-102-8849',
                    'electricity_included' => false,
                    'gas_provider' => 'Enbridge Gas (Central Heat)',
                    'gas_included' => true,
                    'water_provider' => 'City of Toronto Water',
                    'water_included' => true,
                    'internet_provider' => 'Beanfield Fibre',
                    'internet_included' => true,
                ],
            ]
        );
        $unitMain = CrmUnit::updateOrCreate(
            ['property_id' => $home->id, 'unit_number' => 'Main'],
            [
                'floor' => '1-2',
                'bedrooms' => 3,
                'bathrooms' => 2.5,
                'sqft' => 1650,
                'market_rent' => 3200.00,
                'status' => CrmUnit::STATUS_OCCUPIED,
                'amenities' => ['Garage', 'Private Yard'],
                'utility_providers' => [
                    'responsibility' => 'Tenant Pays All',
                    'electricity_provider' => 'BC Hydro',
                    'electricity_meter' => 'BCH-4120-M',
                    'electricity_included' => false,
                    'gas_provider' => 'FortisBC',
                    'gas_meter' => 'FBC-4120-A',
                    'gas_included' => false,
                    'water_provider' => 'City of Vancouver Utilities',
                    'water_included' => false,
                    'trash_provider' => 'Municipal Curbside',
                    'trash_included' => true,
                ],
            ]
        );
        $unitSuiteB = CrmUnit::updateOrCreate(
            ['property_id' => $home->id, 'unit_number' => 'Suite B'],
            [
                'floor' => 'Lower',
                'bedrooms' => 1,
                'bathrooms' => 1.0,
                'sqft' => 450,
                'market_rent' => 1650.00,
                'status' => CrmUnit::STATUS_MAINTENANCE,
                'amenities' => ['Separate Entrance'],
                'utility_providers' => [
                    'responsibility' => 'Custom Split',
                    'electricity_provider' => 'BC Hydro (30% Split)',
                    'electricity_included' => false,
                    'gas_provider' => 'FortisBC (30% Split)',
                    'gas_included' => false,
                    'water_provider' => 'City of Vancouver',
                    'water_included' => true,
                ],
            ]
        );

        // 6. Website Lead & Rental Applications
        $lead = Inquiry::firstOrCreate(
            ['email' => 'nina.patel@example.com'],
            [
                'name' => 'Nina Patel',
                'phone' => '(416) 555-0188',
                'lead_type' => 'tenant',
                'stage' => 'showing_scheduled',
                'city' => 'Toronto',
                'budget' => '$2,550/mo',
                'priority' => 'high',
                'message' => 'Looking for a 12-month lease starting next month for 18 Harbour St Unit 102.',
                'assigned_to' => $agent->id,
                'source' => 'website',
            ]
        );

        $approvedApp = RentalApplication::firstOrCreate(
            ['property_id' => $condo->id, 'applicant_contact_id' => $tenantContact->id],
            [
                'unit_id' => $unit101->id,
                'assigned_to' => $agent->id,
                'status' => RentalApplication::STATUS_APPROVED,
                'desired_move_in_date' => now()->startOfMonth()->subMonths(2)->toDateString(),
                'monthly_income' => 9800.00,
                'credit_score_band' => '760+ (Excellent)',
                'employer_name' => 'Harbourfront Analytics Corp.',
                'occupants_count' => 2,
                'co_applicants' => ['Alex Mercer (alex.mercer@example.com)'],
                'has_pets' => true,
                'pets_details' => [['type' => 'Dog', 'breed' => 'Mini Goldendoodle', 'weight_lbs' => 24]],
                'vehicles' => [['make' => 'Volvo', 'model' => 'XC40', 'color' => 'Silver', 'plate' => 'H365-DEMO']],
                'consent_screening' => true,
                'applicant_signature_text' => 'Jordan Mercer',
                'applicant_signed_ip' => '127.0.0.1',
                'applicant_signed_at' => now()->subMonths(2),
                'application_fee_amount' => 50.00,
                'application_fee_status' => 'paid',
                'screening_status' => 'passed',
                'credit_score' => 778,
                'eviction_history' => 'Clear - 0 Filings',
                'criminal_history' => 'Clear',
                'income_verified' => true,
                'screened_by' => $agent->id,
                'screened_at' => now()->subMonths(2),
                'reviewed_by' => $broker->id,
                'reviewed_at' => now()->subMonths(2),
                'raw_snapshot' => [
                    'captured_at' => now()->subMonths(2)->toIso8601String(),
                    'applicant' => ['name' => 'Jordan Mercer', 'email' => 'tenant.demo@housing365.com', 'monthly_income' => 9800],
                    'screening_consent' => true,
                ],
            ]
        );

        RentalApplication::firstOrCreate(
            ['property_id' => $condo->id, 'applicant_contact_id' => $applicantContact->id],
            [
                'unit_id' => $unit102->id,
                'inquiry_id' => $lead->id,
                'assigned_to' => $agent->id,
                'status' => RentalApplication::STATUS_SCREENING,
                'desired_move_in_date' => now()->addMonth()->startOfMonth()->toDateString(),
                'monthly_income' => 8600.00,
                'credit_score_band' => '720-759 (Good)',
                'employer_name' => 'Metro Health Network',
                'occupants_count' => 1,
                'has_pets' => false,
                'consent_screening' => true,
                'applicant_signature_text' => 'Nina Patel',
                'applicant_signed_ip' => '127.0.0.1',
                'applicant_signed_at' => now()->subDays(2),
                'application_fee_amount' => 50.00,
                'application_fee_status' => 'paid',
                'screening_status' => 'in_progress',
                'credit_score' => 745,
                'eviction_history' => 'Clear',
                'criminal_history' => 'Clear',
                'income_verified' => true,
                'screened_by' => $agent->id,
                'screened_at' => now()->subDay(),
                'raw_snapshot' => [
                    'captured_at' => now()->subDays(2)->toIso8601String(),
                    'applicant' => ['name' => 'Nina Patel', 'email' => 'nina.patel@example.com', 'monthly_income' => 8600],
                    'screening_consent' => true,
                ],
            ]
        );

        // 7. Leases + Pro-Rate Calculation
        $calculator = app(MoveInCalculatorService::class);
        $moveInDate1 = Carbon::now()->subMonths(2)->startOfMonth()->addDays(14);
        $prorate1 = $calculator->calculateProratedRent(2450.00, $moveInDate1);

        $lease1 = Lease::firstOrCreate(
            ['lease_number' => 'LSE-DEMO-101'],
            [
                'property_id' => $condo->id,
                'unit_id' => $unit101->id,
                'application_id' => $approvedApp->id,
                'lease_type' => 'fixed',
                'status' => Lease::STATUS_ACTIVE,
                'start_date' => $moveInDate1->toDateString(),
                'end_date' => $moveInDate1->copy()->addYear()->subDay()->toDateString(),
                'move_in_date' => $moveInDate1->toDateString(),
                'monthly_rent' => 2450.00,
                'prorated_rent' => $prorate1['prorated_rent'],
                'security_deposit' => 2450.00,
                'pet_deposit' => 300.00,
                'move_in_fee' => 150.00,
                'rent_due_day' => 1,
                'late_fee_amount' => 50.00,
                'late_fee_grace_days' => 5,
                'auto_renew' => true,
                'pets_details' => [['type' => 'Dog', 'breed' => 'Mini Goldendoodle', 'weight_lbs' => 24]],
                'vehicles' => [['make' => 'Volvo', 'model' => 'XC40', 'color' => 'Silver', 'plate' => 'H365-DEMO']],
                'terms_notes' => 'Includes Parking Stall #P2-14 and Storage Locker #L-101.',
            ]
        );
        $lease1->tenants()->syncWithoutDetaching([
            $tenantContact->id => ['role' => 'primary', 'responsibility_percent' => 50.00],
            $coTenantContact->id => ['role' => 'co_tenant', 'responsibility_percent' => 50.00],
        ]);

        $lease2 = Lease::firstOrCreate(
            ['lease_number' => 'LSE-DEMO-201'],
            [
                'property_id' => $home->id,
                'unit_id' => $unitMain->id,
                'lease_type' => 'fixed',
                'status' => Lease::STATUS_ACTIVE,
                'start_date' => now()->subMonths(5)->startOfMonth()->toDateString(),
                'end_date' => now()->addMonths(7)->endOfMonth()->toDateString(),
                'move_in_date' => now()->subMonths(5)->startOfMonth()->toDateString(),
                'monthly_rent' => 3200.00,
                'prorated_rent' => 3200.00,
                'security_deposit' => 3200.00,
                'rent_due_day' => 1,
                'late_fee_amount' => 75.00,
                'late_fee_grace_days' => 5,
                'auto_renew' => false,
                'terms_notes' => 'Tenant responsible for yard snow removal and lawn mowing.',
            ]
        );
        $lease2->tenants()->syncWithoutDetaching([
            $vancouverTenant->id => ['role' => 'primary', 'responsibility_percent' => 100.00],
        ]);

        // 8. Accounting: Invoices, Payments & Owner Statements
        $accounting = app(AccountingService::class);

        $invPrevMonth = CrmInvoice::where('invoice_number', 'INV-DEMO-101')->first();
        if (! $invPrevMonth) {
            $invPrevMonth = $accounting->createInvoice([
                'invoice_number' => 'INV-DEMO-101',
                'property_id' => $condo->id,
                'unit_id' => $unit101->id,
                'lease_id' => $lease1->id,
                'contact_id' => $tenantContact->id,
                'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
                'category' => 'rent',
                'description' => 'Monthly Rent — Prior Period (Unit 101)',
                'issue_date' => now()->subMonth()->startOfMonth()->toDateString(),
                'due_date' => now()->subMonth()->startOfMonth()->addDays(4)->toDateString(),
                'total_amount' => 2450.00,
            ], $accountant);

            $accounting->recordPayment($invPrevMonth, [
                'payment_number' => 'PAY-DEMO-101',
                'amount' => 2450.00,
                'payment_method' => 'ach',
                'reference_number' => 'ACH-88412',
                'paid_at' => now()->subMonth()->startOfMonth()->addDay(),
            ], $accountant);
        }

        if (! CrmInvoice::where('invoice_number', 'INV-DEMO-102')->exists()) {
            $accounting->createInvoice([
                'invoice_number' => 'INV-DEMO-102',
                'property_id' => $condo->id,
                'unit_id' => $unit101->id,
                'lease_id' => $lease1->id,
                'contact_id' => $tenantContact->id,
                'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
                'category' => 'rent',
                'description' => 'Monthly Rent — ' . now()->format('F Y') . ' (Unit 101)',
                'issue_date' => now()->startOfMonth()->toDateString(),
                'due_date' => now()->startOfMonth()->addDays(4)->toDateString(),
                'total_amount' => 2450.00,
            ], $accountant);
        }

        if (! CrmInvoice::where('invoice_number', 'INV-DEMO-201')->exists()) {
            $invHome = $accounting->createInvoice([
                'invoice_number' => 'INV-DEMO-201',
                'property_id' => $home->id,
                'unit_id' => $unitMain->id,
                'lease_id' => $lease2->id,
                'contact_id' => $vancouverTenant->id,
                'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
                'category' => 'rent',
                'description' => 'Monthly Rent — ' . now()->format('F Y') . ' (Main)',
                'issue_date' => now()->startOfMonth()->toDateString(),
                'due_date' => now()->startOfMonth()->addDays(4)->toDateString(),
                'total_amount' => 3200.00,
            ], $accountant);

            $accounting->recordPayment($invHome, [
                'payment_number' => 'PAY-DEMO-201',
                'amount' => 3200.00,
                'payment_method' => 'eft',
                'reference_number' => 'EFT-90451',
                'paid_at' => now()->startOfMonth()->addDay(),
            ], $accountant);
        }

        // 9. Work Orders (Open, Awaiting Owner Approval, Completed + Vendor Bill)
        $wo1 = WorkOrder::firstOrCreate(
            ['ticket_number' => 'WO-DEMO-1001'],
            [
                'property_id' => $condo->id,
                'unit_id' => $unit101->id,
                'lease_id' => $lease1->id,
                'requested_by_contact_id' => $tenantContact->id,
                'assigned_to' => $pm->id,
                'title' => 'Kitchen Under-Sink P-Trap Slow Drip',
                'description' => 'Minor slow drip noticed under kitchen sink cabinet when running dishwasher drain cycle.',
                'category' => 'plumbing',
                'priority' => 'normal',
                'status' => WorkOrder::STATUS_SCHEDULED,
                'permission_to_enter' => true,
                'estimated_cost' => 185.00,
                'scheduled_for' => now()->addDays(2)->setHour(10)->setMinute(0),
            ]
        );

        WorkOrder::firstOrCreate(
            ['ticket_number' => 'WO-DEMO-1002'],
            [
                'property_id' => $condo->id,
                'unit_id' => $unit102->id,
                'vendor_contact_id' => $vendorContact->id,
                'assigned_to' => $pm->id,
                'title' => 'HVAC Compressor Capacitor & Smart Thermostat Upgrade',
                'description' => 'Pre-leasing turnover service recommended replacement of aging heat-pump capacitor and Ecobee thermostat.',
                'category' => 'hvac',
                'priority' => 'high',
                'status' => WorkOrder::STATUS_AWAITING_OWNER_APPROVAL,
                'permission_to_enter' => true,
                'estimated_cost' => 680.00,
            ]
        );

        $woCompleted = WorkOrder::firstOrCreate(
            ['ticket_number' => 'WO-DEMO-1003'],
            [
                'property_id' => $home->id,
                'unit_id' => $unitSuiteB->id,
                'vendor_contact_id' => $vendorContact->id,
                'assigned_to' => $pm->id,
                'title' => 'Suite B Annual Furnace Inspection & Filter Kit',
                'description' => 'Completed annual gas furnace safety check and MERV-13 filter replacement.',
                'category' => 'hvac',
                'priority' => 'normal',
                'status' => WorkOrder::STATUS_COMPLETED,
                'permission_to_enter' => true,
                'estimated_cost' => 300.00,
                'actual_cost' => 325.00,
                'completed_at' => now()->subDays(4),
            ]
        );

        if (! CrmInvoice::where('invoice_number', 'INV-DEMO-VEND-1003')->exists()) {
            $accounting->createInvoice([
                'invoice_number' => 'INV-DEMO-VEND-1003',
                'property_id' => $home->id,
                'unit_id' => $unitSuiteB->id,
                'contact_id' => $vendorContact->id,
                'direction' => CrmInvoice::DIRECTION_PAYABLE,
                'category' => 'maintenance',
                'description' => "Work Order {$woCompleted->ticket_number}: {$woCompleted->title}",
                'issue_date' => now()->subDays(3)->toDateString(),
                'due_date' => now()->addDays(11)->toDateString(),
                'total_amount' => 325.00,
            ], $accountant);
        }

        // Owner Statement (prior month published + current month draft)
        $prevStart = now()->subMonth()->startOfMonth();
        $prevEnd = now()->subMonth()->endOfMonth();
        if (! OwnerStatement::where('property_id', $condo->id)->whereDate('period_start', $prevStart->toDateString())->exists()) {
            $stmt = $accounting->generateOwnerStatement($condo, $ownerContact, $prevStart, $prevEnd, $accountant);
            $stmt->update([
                'status' => OwnerStatement::STATUS_PUBLISHED,
                'published_at' => now()->subDays(5),
            ]);
        }

        // 10. SkySlope Transactions, Parties, Checklist & Vault Documents
        $compliance = app(TransactionComplianceService::class);

        $tx1 = CrmTransaction::firstOrCreate(
            ['file_number' => 'TX-DEMO-001'],
            [
                'transaction_type' => CrmTransaction::TYPE_LEASE_LISTING,
                'property_id' => $condo->id,
                'unit_id' => $unit101->id,
                'lease_id' => $lease1->id,
                'primary_contact_id' => $ownerContact->id,
                'lead_agent_id' => $agent->id,
                'managing_broker_id' => $broker->id,
                'title' => '18 Harbour St Unit 101 — Lease Compliance File',
                'property_address' => '18 Harbour St, Unit 101, Toronto, ON',
                'stage' => 'compliance_review',
                'compliance_status' => CrmTransaction::COMPLIANCE_PENDING_REVIEW,
                'deal_value' => 29400.00,
                'gross_commission' => 2450.00,
                'agent_split_percent' => 70.00,
                'closing_date' => $moveInDate1->toDateString(),
                'possession_date' => $moveInDate1->toDateString(),
                'notes' => 'One condition inspection document pending final broker sign-off.',
            ]
        );

        TransactionParty::firstOrCreate(['transaction_id' => $tx1->id, 'contact_id' => $ownerContact->id, 'party_role' => 'landlord']);
        TransactionParty::firstOrCreate(['transaction_id' => $tx1->id, 'contact_id' => $tenantContact->id, 'party_role' => 'tenant']);

        if ($tx1->checklistItems()->count() === 0) {
            $compliance->populateChecklistFromTemplate($tx1, null, $agent);
            $items = $tx1->checklistItems()->orderBy('sort_order')->get();
            foreach ($items as $idx => $item) {
                if ($idx < 3) {
                    $compliance->markItemSubmitted($item, $agent);
                    $compliance->reviewChecklistItem($item, $broker, TransactionChecklistItem::STATUS_APPROVED, 'Verified & filed.');
                } elseif ($idx === 3) {
                    $compliance->markItemSubmitted($item, $agent);
                } elseif ($idx === 4) {
                    $compliance->markItemSubmitted($item, $agent);
                    $compliance->reviewChecklistItem($item, $broker, TransactionChecklistItem::STATUS_NEEDS_REVISION, 'Please attach counter-signed deposit receipt.');
                }
            }
        }

        $demoPdfPath = 'crm-vault/demo/sample-lease-compliance-packet.pdf';
        if (! Storage::disk('local')->exists($demoPdfPath)) {
            Storage::disk('local')->put($demoPdfPath, app(FormGenerationService::class)->renderPlainPdfFromHtml(
                'Housing365 Demo Compliance Packet',
                '<h1>Housing365 Demo Compliance Packet</h1><p>Property: 18 Harbour St, Unit 101</p><p>Lease: LSE-DEMO-101</p>'
            ));
        }

        CrmDocument::firstOrCreate(
            ['documentable_type' => CrmTransaction::class, 'documentable_id' => $tx1->id, 'title' => 'Executed Residential Lease Packet (LSE-DEMO-101)'],
            [
                'checklist_item_id' => $tx1->checklistItems()->orderBy('sort_order')->skip(2)->first()?->id,
                'uploaded_by' => $agent->id,
                'category' => 'contract',
                'disk' => 'local',
                'file_path' => $demoPdfPath,
                'original_name' => 'LSE-DEMO-101-Signed.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => Storage::disk('local')->size($demoPdfPath),
                'visibility' => CrmDocument::VISIBILITY_ALL_PARTIES,
            ]
        );

        // 11. Polymorphic CRM Tasks
        CrmTask::firstOrCreate(
            ['title' => 'Upload revised deposit receipt for TX-DEMO-001'],
            [
                'taskable_type' => CrmTransaction::class,
                'taskable_id' => $tx1->id,
                'assigned_to' => $agent->id,
                'created_by' => $broker->id,
                'priority' => 'high',
                'status' => 'open',
                'due_at' => now()->addDays(2),
                'description' => 'Broker requested counter-signed deposit receipt in SkySlope checklist.',
            ]
        );

        CrmTask::firstOrCreate(
            ['title' => 'Follow up with Victoria Sterling on HVAC estimate ($680)'],
            [
                'taskable_type' => WorkOrder::class,
                'taskable_id' => $wo1->id,
                'assigned_to' => $pm->id,
                'created_by' => $pm->id,
                'priority' => 'urgent',
                'status' => 'in_progress',
                'due_at' => now()->addDay(),
                'description' => 'Confirm owner approval via Portal or phone before dispatching NorthStar Mechanical.',
            ]
        );

        CrmTask::firstOrCreate(
            ['title' => 'Schedule Unit 102 showing with Nina Patel'],
            [
                'taskable_type' => CrmContact::class,
                'taskable_id' => $applicantContact->id,
                'assigned_to' => $agent->id,
                'created_by' => $agent->id,
                'priority' => 'normal',
                'status' => 'open',
                'due_at' => now()->addDays(3),
                'description' => 'Prospective tenant pre-screened (Credit 745); confirm Saturday walkthrough.',
            ]
        );

        // 12. Immutable Manager's Compliance Log + Addendum
        $initialLog = CrmManagersLog::where('subject', 'Move-In Fair Housing & Key Handover Audit — Unit 101')->first();
        if (! $initialLog) {
            $initialLog = CrmManagersLog::create([
                'property_id' => $condo->id,
                'unit_id' => $unit101->id,
                'lease_id' => $lease1->id,
                'contact_id' => $tenantContact->id,
                'author_id' => $pm->id,
                'category' => 'inspection',
                'subject' => 'Move-In Fair Housing & Key Handover Audit — Unit 101',
                'entry_body' => 'Completed move-in condition walkthrough with Jordan Mercer. Issued 2 key sets, 2 garage fobs, and reviewed concierge rules.',
                'logged_at' => now()->subDays(10),
            ]);

            CrmManagersLog::create([
                'property_id' => $condo->id,
                'unit_id' => $unit101->id,
                'lease_id' => $lease1->id,
                'contact_id' => $tenantContact->id,
                'author_id' => $pm->id,
                'parent_log_id' => $initialLog->id,
                'category' => 'inspection',
                'subject' => "Addendum to #{$initialLog->id}: Move-In Fair Housing & Key Handover Audit — Unit 101",
                'entry_body' => 'Resident uploaded timestamped move-in photos to vault; zero pre-existing damages noted.',
                'logged_at' => now()->subDays(9),
            ]);
        }

        // 13. Pre-Tagged Native DigiSign Studio Envelope
        $envelopeTitle = 'Demo Execution — Lease Agreement (18 Harbour St Unit 101)';
        $leaseTemplate = CrmFormTemplate::where('code', 'RTA-STANDARD')->first();
        $existingDemoEnvelope = CrmEsignEnvelope::where('title', $envelopeTitle)->first();
        $formsService = app(FormGenerationService::class);

        if (! $existingDemoEnvelope) {
            $formsService->createStudioEnvelope([
                'title' => $envelopeTitle,
                'form_template_id' => $leaseTemplate?->id,
                'transaction_id' => $tx1->id,
                'lease_id' => $lease1->id,
                'property_id' => $condo->id,
                'signing_mode' => 'sequential',
                'email_subject' => 'Please sign your Housing365 Residential Lease — Unit 101',
                'email_message' => "Hello Jordan,\n\nPlease review and complete the e-signature tags for your Unit 101 lease agreement. Once complete, Victoria Sterling will countersign.",
                'recipients' => [
                    [
                        'contact_id' => $tenantContact->id,
                        'role_label' => 'Primary Tenant',
                        'name' => $tenantContact->full_name,
                        'email' => $tenantContact->email,
                        'signing_order' => 1,
                    ],
                    [
                        'contact_id' => $ownerContact->id,
                        'role_label' => 'Landlord / Broker',
                        'name' => $ownerContact->full_name,
                        'email' => $ownerContact->email,
                        'signing_order' => 2,
                    ],
                ],
            ], $agent);
        } elseif ($leaseTemplate && blank($existingDemoEnvelope->rendered_html)) {
            $context = $formsService->extractMergeContext($tx1, $lease1, $condo, $tenantContact);
            $existingDemoEnvelope->update([
                'form_template_id' => $leaseTemplate->id,
                'rendered_html' => $formsService->renderFormHtml($leaseTemplate, $context),
            ]);
        }

        // 14. Activity Timeline sample
        CrmActivity::firstOrCreate(
            ['subject_type' => CrmTransaction::class, 'subject_id' => $tx1->id, 'summary' => 'Compliance file TX-DEMO-001 populated and submitted for broker audit'],
            [
                'contact_id' => $ownerContact->id,
                'user_id' => $agent->id,
                'activity_type' => 'system',
                'body' => 'All primary lease schedules uploaded; awaiting revised deposit receipt.',
                'occurred_at' => now()->subDays(1),
            ]
        );

        // 15. Mailbox Accounts & Synced Multi-Party Conversations
        $leasingMailbox = CrmMailAccount::firstOrCreate(
            ['email' => 'leasing@housing365.com'],
            [
                'user_id' => $agent->id,
                'name' => 'Housing365 Leasing & Operations',
                'provider_preset' => CrmMailAccount::PRESET_CUSTOM,
                'smtp_port' => 465,
                'smtp_encryption' => 'ssl',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'is_default' => true,
                'is_active' => true,
                'sync_enabled' => false,
            ]
        );

        CrmMailAccount::firstOrCreate(
            ['email' => 'maintenance@housing365.com'],
            [
                'user_id' => $pm->id,
                'name' => 'Housing365 Maintenance Desk',
                'provider_preset' => CrmMailAccount::PRESET_GMAIL,
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 465,
                'smtp_encryption' => 'ssl',
                'imap_host' => 'imap.gmail.com',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'is_default' => false,
                'is_active' => true,
                'sync_enabled' => false,
            ]
        );

        $mailbox = app(MailboxService::class);

        if (! CrmMailThread::where('subject', 'Kitchen Sink Drip Access Window — WO-DEMO-1001')->exists()) {
            $mailbox->ingestInboundEmail([
                'message_id_header' => '<demo-in-tenant-1001@housing365.local>',
                'from_name' => $tenantContact->full_name,
                'from_email' => $tenantContact->email,
                'subject' => 'Kitchen Sink Drip Access Window — WO-DEMO-1001',
                'body_text' => "Hi Claire,\n\nYes, the plumber has permission to enter Unit 101 tomorrow between 10:00 AM and 1:00 PM for ticket WO-DEMO-1001. Please ask them to check in with concierge.",
                'received_at' => now()->subHours(6),
            ], $leasingMailbox);
        }

        if (! CrmMailThread::where('subject', 'Owner Approval Request: Unit 102 HVAC Capacitor ($680) — WO-DEMO-1002')->exists()) {
            $mailbox->sendEmail([
                'mail_account_id' => $leasingMailbox->id,
                'contact_id' => $ownerContact->id,
                'to_email' => $ownerContact->email,
                'to_name' => $ownerContact->full_name,
                'subject' => 'Owner Approval Request: Unit 102 HVAC Capacitor ($680) — WO-DEMO-1002',
                'body_text' => "Hello Victoria,\n\nNorthStar HVAC quoted $680.00 to replace the heat-pump capacitor in Unit 102 prior to showing. You can approve directly in the Owner Portal or reply here.",
            ], $pm);
        }

        if (! CrmMailThread::where('subject', 'Dispatch Quote & ETA for Unit 102 — WO-DEMO-1002')->exists()) {
            $mailbox->ingestInboundEmail([
                'message_id_header' => '<demo-in-vendor-1002@housing365.local>',
                'from_name' => $vendorContact->full_name,
                'from_email' => $vendorContact->email,
                'subject' => 'Dispatch Quote & ETA for Unit 102 — WO-DEMO-1002',
                'body_text' => "Hi Housing365 Maintenance Team,\n\nWe have the OEM capacitor and Ecobee unit in stock for WO-DEMO-1002. Once owner approves, we can complete install next morning.",
                'received_at' => now()->subHours(3),
            ], $leasingMailbox);
        }

        if (! CrmMailThread::where('subject', 'Unit 102 Key Fob & Parking Question')->exists()) {
            $mailbox->sendPortalMessage($tenantUser, [
                'subject' => 'Unit 102 Key Fob & Parking Question',
                'body_text' => 'Hi team, quick question via the Resident Portal — can we register a second vehicle plate under LSE-DEMO-101?',
                'lease_id' => $lease1->id,
            ]);
        }
    }

    protected function upsertUser(string $email, string $name, string $role): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'role' => $role,
                'password' => 'password',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
