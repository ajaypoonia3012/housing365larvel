<?php

namespace Tests\Feature\Crm;

use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Crm\Contacts\Models\RentalApplication;
use App\Crm\Transactions\Models\TransactionChecklistItem;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Crm\Transactions\Notifications\ComplianceRevisionNotification;
use App\Crm\Leasing\Notifications\LeaseExpirationReminderNotification;
use App\Crm\Contacts\Notifications\PortalInviteNotification;
use App\Crm\Accounting\Notifications\RentDueReminderNotification;
use App\Crm\Contacts\Services\PortalInviteService;
use App\Crm\Leasing\Services\ReminderService;
use App\Crm\Transactions\Services\TransactionComplianceService;
use Database\Seeders\CrmStarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase2OnboardingAndRemindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_rental_application_creates_contact_application_and_private_document(): void
    {
        Storage::fake('local');

        $property = Property::create([
            'title' => 'Waterfront Loft',
            'slug' => 'waterfront-loft',
            'city' => 'Toronto',
            'price' => 2950.00,
            'status' => 'Available',
        ]);

        $this->get('/properties/waterfront-loft/apply')->assertStatus(200)->assertSee('Waterfront Loft');

        $response = $this->post('/properties/waterfront-loft/apply', [
            'first_name' => 'Elena',
            'last_name' => 'Vance',
            'email' => 'elena.vance@example.com',
            'phone' => '+1 416 555 0199',
            'desired_move_in_date' => '2026-07-01',
            'monthly_income' => 9800,
            'employer_name' => 'Northstar Tech',
            'credit_score_band' => '760+',
            'occupants_count' => 2,
            'has_pets' => '1',
            'consent_screening' => '1',
            'applicant_signature_text' => 'Elena Vance',
            'supporting_document' => UploadedFile::fake()->create('paystub.pdf', 120, 'application/pdf'),
        ]);

        $response->assertRedirect('/properties/waterfront-loft/apply');

        $contact = CrmContact::where('email', 'elena.vance@example.com')->first();
        $this->assertNotNull($contact);

        $application = RentalApplication::where('applicant_contact_id', $contact->id)->first();
        $this->assertNotNull($application);
        $this->assertEquals(RentalApplication::STATUS_SUBMITTED, $application->status);
        $this->assertTrue((bool) $application->has_pets);

        $doc = CrmDocument::where('documentable_id', $application->id)->first();
        $this->assertNotNull($doc);
        $this->assertEquals('local', $doc->disk);
        Storage::disk('local')->assertExists($doc->file_path);
    }

    public function test_portal_invite_sends_notification_and_activates_owner_portal_account(): void
    {
        Notification::fake();

        $staff = User::factory()->broker()->create();
        $ownerContact = CrmContact::create([
            'contact_type' => CrmContact::TYPE_OWNER,
            'first_name' => 'Marcus',
            'last_name' => 'Sterling',
            'email' => 'marcus.sterling@example.com',
        ]);

        $inviteUrl = app(PortalInviteService::class)->sendInvite($ownerContact, $staff);

        Notification::assertSentOnDemand(PortalInviteNotification::class);
        $this->assertNotNull($ownerContact->fresh()->portal_invite_token);

        $token = $ownerContact->fresh()->portal_invite_token;
        $this->get($inviteUrl)->assertStatus(200)->assertSee('Activate Portal Access');

        $this->post("/portal/accept-invite/{$token}", [
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect('/portal');

        $ownerContact->refresh();
        $this->assertNull($ownerContact->portal_invite_token);
        $this->assertNotNull($ownerContact->user_id);
        $this->assertEquals(User::ROLE_OWNER, $ownerContact->user->role);
    }

    public function test_owner_statement_pdf_download_enforces_policy_and_returns_valid_pdf(): void
    {
        $ownerUser = User::factory()->owner()->create();
        $otherOwner = User::factory()->owner()->create();

        $ownerContact = CrmContact::create([
            'user_id' => $ownerUser->id,
            'contact_type' => CrmContact::TYPE_OWNER,
            'first_name' => 'Olivia',
            'last_name' => 'Owner',
            'email' => $ownerUser->email,
        ]);

        CrmContact::create([
            'user_id' => $otherOwner->id,
            'contact_type' => CrmContact::TYPE_OWNER,
            'first_name' => 'Other',
            'last_name' => 'Person',
            'email' => $otherOwner->email,
        ]);

        $property = Property::create([
            'title' => 'Bay Street Condo',
            'slug' => 'bay-street-condo',
            'city' => 'Toronto',
            'price' => 3000.00,
            'status' => 'Rented',
        ]);

        $draft = OwnerStatement::create([
            'statement_number' => 'STMT-DRAFT-PDF',
            'property_id' => $property->id,
            'owner_contact_id' => $ownerContact->id,
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'gross_income' => 3000,
            'total_expenses' => 250,
            'management_fee' => 240,
            'net_payout' => 2510,
            'status' => OwnerStatement::STATUS_DRAFT,
        ]);

        $published = OwnerStatement::create([
            'statement_number' => 'STMT-PUB-PDF',
            'property_id' => $property->id,
            'owner_contact_id' => $ownerContact->id,
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'gross_income' => 3000,
            'total_expenses' => 250,
            'management_fee' => 240,
            'net_payout' => 2510,
            'status' => OwnerStatement::STATUS_PUBLISHED,
        ]);

        $this->actingAs($ownerUser)->get(route('crm.statements.pdf', $draft))->assertStatus(403);
        $this->actingAs($otherOwner)->get(route('crm.statements.pdf', $published))->assertStatus(403);

        $pdfResponse = $this->actingAs($ownerUser)->get(route('crm.statements.pdf', $published));
        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdfResponse->getContent());
    }

    public function test_reminders_and_compliance_revision_notifications_are_dispatched(): void
    {
        Notification::fake();
        $this->seed(CrmStarterSeeder::class);

        $agent = User::factory()->agent()->create();
        $broker = User::factory()->broker()->create();

        $tenant = CrmContact::create([
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Noah',
            'last_name' => 'Tenant',
            'email' => 'noah.tenant@example.com',
        ]);

        $property = Property::create([
            'title' => 'Midtown Residence',
            'slug' => 'midtown-residence',
            'city' => 'Toronto',
            'price' => 2600.00,
            'status' => 'Rented',
        ]);

        $lease = Lease::create([
            'lease_number' => 'LSE-REMIND-1',
            'property_id' => $property->id,
            'status' => Lease::STATUS_ACTIVE,
            'start_date' => now()->subMonths(11)->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'monthly_rent' => 2600.00,
        ]);
        $lease->tenants()->attach($tenant->id, ['role' => 'primary']);

        CrmInvoice::create([
            'invoice_number' => 'INV-REMIND-1',
            'property_id' => $property->id,
            'lease_id' => $lease->id,
            'contact_id' => $tenant->id,
            'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
            'category' => 'rent',
            'description' => 'Monthly Rent',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(2)->toDateString(),
            'subtotal' => 2600.00,
            'total_amount' => 2600.00,
            'status' => CrmInvoice::STATUS_OPEN,
        ]);

        $result = app(ReminderService::class)->sendScheduledReminders();
        $this->assertEquals(1, $result['rent_reminders']);
        $this->assertEquals(1, $result['lease_reminders']);

        Notification::assertSentOnDemand(RentDueReminderNotification::class);
        Notification::assertSentOnDemand(LeaseExpirationReminderNotification::class);

        $tx = CrmTransaction::create([
            'file_number' => 'TX-REMIND-1',
            'transaction_type' => CrmTransaction::TYPE_LEASE_LISTING,
            'title' => 'Midtown Deal',
            'lead_agent_id' => $agent->id,
            'managing_broker_id' => $broker->id,
        ]);

        $compliance = app(TransactionComplianceService::class);
        $compliance->populateChecklistFromTemplate($tx, null, $agent);
        $item = $tx->checklistItems()->first();

        $compliance->reviewChecklistItem($item, $broker, TransactionChecklistItem::STATUS_NEEDS_REVISION, 'Upload signed schedule A');
        Notification::assertSentTo($agent, ComplianceRevisionNotification::class);
    }
}
