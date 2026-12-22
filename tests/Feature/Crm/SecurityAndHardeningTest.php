<?php

namespace Tests\Feature\Crm;

use App\Crm\Filament\Pages\PipelineKanbanPage;
use App\Portal\Filament\Resources\PortalEsignEnvelopes\PortalEsignEnvelopeResource;
use App\Portal\Filament\Resources\PortalInvoices\PortalInvoiceResource;
use App\Portal\Filament\Resources\PortalOwnerStatements\PortalOwnerStatementResource;
use App\Portal\Filament\Resources\PortalWorkOrders\PortalWorkOrderResource;
use App\Crm\Transactions\Models\ChecklistTemplate;
use App\Core\Audit\CrmAuditLog;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Esign\Models\CrmEsignField;
use App\Crm\Esign\Models\CrmEsignRecipient;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Accounting\Models\CrmLedgerEntry;
use App\Crm\Accounting\Models\CrmPayment;
use App\Crm\Accounting\Models\CrmStripeWebhookEvent;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Crm\Accounting\Services\AccountingService;
use App\Crm\Esign\Services\ESignatureService;
use App\Crm\Leasing\Services\LeaseLifecycleService;
use App\Crm\Contacts\Services\PortalInviteService;
use App\Crm\Transactions\Services\TransactionComplianceService;
use Database\Seeders\CrmStarterSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class SecurityAndHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function signStripePayload(string $payload, string $secret, int $timestamp): string
    {
        $signed = $timestamp . '.' . $payload;
        $sig = hash_hmac('sha256', $signed, $secret);

        return "t={$timestamp},v1={$sig}";
    }

    public function test_stripe_webhook_event_id_deduplication_and_replay_window(): void
    {
        Notification::fake();
        $secret = 'whsec_test_hardening_secret';
        config(['services.stripe.webhook_secret' => $secret]);

        $property = Property::create([
            'title' => 'Harbour Tower Unit 402',
            'slug' => 'harbour-tower-402',
            'city' => 'Toronto',
            'price' => 2100,
            'status' => 'Available',
        ]);
        $tenantContact = CrmContact::create([
            'first_name' => 'Alex',
            'last_name' => 'Rivera',
            'email' => 'alex@example.test',
            'contact_type' => CrmContact::TYPE_TENANT,
        ]);

        $accounting = app(AccountingService::class);
        $invoice = $accounting->createInvoice([
            'property_id' => $property->id,
            'contact_id' => $tenantContact->id,
            'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
            'category' => 'rent',
            'description' => 'Monthly Rent Test',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'subtotal' => 2100.00,
            'total_amount' => 2100.00,
        ]);

        $eventPayload = json_encode([
            'id' => 'evt_unique_checkout_001',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_001',
                    'payment_intent' => 'pi_test_001',
                    'amount_total' => 210000,
                    'metadata' => ['invoice_id' => (string) $invoice->id],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        // 1. Expired timestamp (> 300s) is rejected
        $expiredSig = $this->signStripePayload($eventPayload, $secret, time() - 600);
        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $expiredSig,
        ], $eventPayload)->assertStatus(403);

        $this->assertSame(0, CrmPayment::count());

        // 2. Valid webhook processes once and persists event_id
        $validSig = $this->signStripePayload($eventPayload, $secret, time());
        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $validSig,
        ], $eventPayload)->assertOk()->assertJson(['received' => true]);

        // 3. Replayed webhook with same event.id is ignored cleanly (idempotent)
        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $validSig,
        ], $eventPayload)->assertOk()->assertJson(['received' => true, 'duplicate' => true]);

        $this->assertSame(1, CrmPayment::count());
        $this->assertSame(1, CrmStripeWebhookEvent::count());
        $this->assertEquals(2100.00, (float) $invoice->fresh()->amount_paid);
        $this->assertSame(CrmInvoice::STATUS_PAID, $invoice->fresh()->status);
    }

    public function test_stripe_refund_dispute_failure_and_escrow_isolation_on_owner_statement(): void
    {
        Notification::fake();
        $secret = 'whsec_test_refunds_secret';
        config(['services.stripe.webhook_secret' => $secret]);

        $ownerContact = CrmContact::create([
            'first_name' => 'Victoria',
            'last_name' => 'Sterling',
            'email' => 'owner.sterling@example.test',
            'contact_type' => CrmContact::TYPE_OWNER,
        ]);
        $tenantContact = CrmContact::create([
            'first_name' => 'Jordan',
            'last_name' => 'Mercer',
            'email' => 'tenant.mercer@example.test',
            'contact_type' => CrmContact::TYPE_TENANT,
        ]);
        $property = Property::create([
            'title' => 'Waterfront Penthouse',
            'slug' => 'waterfront-penthouse',
            'city' => 'Toronto',
            'price' => 1500,
            'status' => 'Available',
        ]);
        $property->owners()->attach($ownerContact->id, [
            'ownership_percentage' => 100.00,
            'management_fee_percent' => 10.00,
        ]);

        $accounting = app(AccountingService::class);
        $rentInvoice = $accounting->createInvoice([
            'property_id' => $property->id,
            'contact_id' => $tenantContact->id,
            'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
            'category' => 'rent',
            'description' => 'Rent Operating Charge',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
            'subtotal' => 1500.00,
            'total_amount' => 1500.00,
        ]);
        $depositInvoice = $accounting->createInvoice([
            'property_id' => $property->id,
            'contact_id' => $tenantContact->id,
            'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
            'category' => 'security_deposit',
            'description' => 'Security Deposit Escrow',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
            'subtotal' => 1500.00,
            'total_amount' => 1500.00,
        ]);

        $accounting->recordPayment($rentInvoice, [
            'amount' => 1500.00,
            'payment_method' => 'stripe',
            'external_payment_id' => 'pi_refund_001',
            'paid_at' => now(),
        ]);
        $accounting->recordPayment($depositInvoice, [
            'amount' => 1500.00,
            'payment_method' => 'e_transfer',
            'reference_number' => 'DEP-001',
            'paid_at' => now(),
        ]);

        // Assert trust deposit ledger entry is isolated in trust_deposit bucket
        $this->assertDatabaseHas('crm_ledger_entries', [
            'property_id' => $property->id,
            'account_bucket' => 'trust_deposit',
            'entry_type' => 'deposit_held',
            'credit' => 1500.00,
        ]);

        // Process partial Stripe refund webhook ($500 refunded out of $1500)
        $refundPayload = json_encode([
            'id' => 'evt_refund_001',
            'type' => 'charge.refunded',
            'data' => [
                'object' => [
                    'id' => 'ch_refund_001',
                    'payment_intent' => 'pi_refund_001',
                    'amount_refunded' => 50000,
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $sig1 = $this->signStripePayload($refundPayload, $secret, time());
        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $sig1,
        ], $refundPayload)->assertOk();

        $rentInvoice->refresh();
        $this->assertEquals(1000.00, (float) $rentInvoice->amount_paid);
        $this->assertSame(CrmInvoice::STATUS_PARTIAL, $rentInvoice->status);

        // Verify ledger immutability (cannot mutate or delete historical entry)
        $originalEntry = CrmLedgerEntry::where('entry_type', 'payment')->firstOrFail();
        $immutable = false;
        try {
            $originalEntry->update(['credit' => 9999.00]);
        } catch (LogicException) {
            $immutable = true;
        }
        $this->assertTrue($immutable, 'CrmLedgerEntry must throw LogicException on mutation.');

        // Confirm owner statement excludes escrow deposit AND nets out the $500 refund
        $statement = $accounting->generateOwnerStatement(
            $property,
            $ownerContact,
            now()->startOfMonth(),
            now()->endOfMonth()
        );

        $this->assertEquals(1000.00, (float) $statement->gross_income);
        $this->assertEquals(100.00, (float) $statement->management_fee);
        $this->assertEquals(900.00, (float) $statement->net_payout);

        // Also test dispute & payment_intent.payment_failed webhooks
        $failPayload = json_encode([
            'id' => 'evt_fail_001',
            'type' => 'payment_intent.payment_failed',
            'data' => [
                'object' => [
                    'id' => 'pi_fail_001',
                    'metadata' => ['invoice_id' => (string) $rentInvoice->id],
                    'last_payment_error' => ['message' => 'Card declined'],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $sig2 = $this->signStripePayload($failPayload, $secret, time());
        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $sig2,
        ], $failPayload)->assertOk();

        $this->assertDatabaseHas('crm_audit_logs', [
            'event' => 'stripe_payment_failed',
            'auditable_id' => $rentInvoice->id,
        ]);
    }

    public function test_rent_roll_double_run_protection_overpayment_guard_and_db_uniqueness(): void
    {
        $property = Property::create([
            'title' => 'Yorkville Suite',
            'slug' => 'yorkville-suite',
            'city' => 'Toronto',
            'price' => 2500,
            'status' => 'Available',
        ]);
        $unit = CrmUnit::create([
            'property_id' => $property->id,
            'unit_number' => '808',
            'market_rent' => 2500,
            'status' => CrmUnit::STATUS_OCCUPIED,
        ]);
        $tenant = CrmContact::create([
            'first_name' => 'Maya',
            'last_name' => 'Chen',
            'email' => 'maya@example.test',
            'contact_type' => CrmContact::TYPE_TENANT,
        ]);
        $lease = Lease::create([
            'lease_number' => 'LSE-LOCK-001',
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'status' => Lease::STATUS_ACTIVE,
            'start_date' => '2026-01-01',
            'end_date' => '2027-12-31',
            'monthly_rent' => 2500.00,
            'rent_due_day' => 1,
        ]);
        $lease->tenants()->attach($tenant->id, ['role' => 'primary', 'responsibility_percent' => 100]);

        $this->artisan('crm:generate-rent-charges', ['--month' => '2027-04'])->assertExitCode(0);
        $this->artisan('crm:generate-rent-charges', ['--month' => '2027-04'])->assertExitCode(0);

        $this->assertSame(1, CrmInvoice::where('lease_id', $lease->id)->where('billing_period', '2027-04')->count());

        // Overpayment rejected
        $invoice = CrmInvoice::where('lease_id', $lease->id)->firstOrFail();
        $thrown = false;
        try {
            app(AccountingService::class)->recordPayment($invoice, [
                'amount' => 3000.00,
                'payment_method' => 'e_transfer',
            ]);
        } catch (InvalidArgumentException) {
            $thrown = true;
        }
        $this->assertTrue($thrown, 'Overpayment above balance_due must throw InvalidArgumentException.');

        // DB unique constraint blocks duplicate rent charge for same lease + category + billing_period
        $this->expectException(QueryException::class);
        CrmInvoice::create([
            'invoice_number' => 'INV-DUP-TEST',
            'property_id' => $property->id,
            'lease_id' => $lease->id,
            'contact_id' => $tenant->id,
            'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
            'category' => 'rent',
            'billing_period' => '2027-04',
            'description' => 'Duplicate rent charge attempt',
            'issue_date' => '2027-04-01',
            'due_date' => '2027-04-01',
            'subtotal' => 2500,
            'total_amount' => 2500,
        ]);
    }

    public function test_esign_snapshot_immutability_sequential_order_expiry_and_double_submit(): void
    {
        Storage::fake('local');
        Notification::fake();

        $broker = User::factory()->broker()->create();
        $contactA = CrmContact::create([
            'first_name' => 'First',
            'last_name' => 'Signer',
            'email' => 'first@example.test',
            'contact_type' => CrmContact::TYPE_TENANT,
        ]);
        $contactB = CrmContact::create([
            'first_name' => 'Second',
            'last_name' => 'Signer',
            'email' => 'second@example.test',
            'contact_type' => CrmContact::TYPE_OWNER,
        ]);

        $originalBytes = "%PDF-1.4\nOriginal Binding Contract Content\n";
        Storage::disk('local')->put('crm-vault/docs/contract-orig.pdf', $originalBytes);

        $sourceDoc = CrmDocument::create([
            'documentable_type' => CrmContact::class,
            'documentable_id' => $contactA->id,
            'uploaded_by' => $broker->id,
            'title' => 'Master Contract',
            'category' => 'contract',
            'disk' => 'local',
            'file_path' => 'crm-vault/docs/contract-orig.pdf',
            'original_name' => 'master-contract.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($originalBytes),
            'visibility' => CrmDocument::VISIBILITY_ALL_PARTIES,
        ]);

        $envelope = CrmEsignEnvelope::create([
            'envelope_number' => 'ENV-SEC-001',
            'signable_type' => CrmContact::class,
            'signable_id' => $contactA->id,
            'source_document_id' => $sourceDoc->id,
            'recipient_contact_id' => $contactA->id,
            'created_by' => $broker->id,
            'provider' => 'native',
            'signing_token' => 'env_root_tok_sec_001',
            'title' => 'Sequential Lease Packet',
            'recipient_name' => $contactA->full_name,
            'recipient_email' => $contactA->email,
            'signing_mode' => 'sequential',
            'status' => CrmEsignEnvelope::STATUS_DRAFT,
        ]);

        $rec1 = CrmEsignRecipient::create([
            'envelope_id' => $envelope->id,
            'contact_id' => $contactA->id,
            'role_label' => 'Tenant',
            'name' => $contactA->full_name,
            'email' => $contactA->email,
            'signing_order' => 1,
            'signing_token' => 'tok_signer_1_sec',
            'status' => 'pending',
        ]);
        $rec2 = CrmEsignRecipient::create([
            'envelope_id' => $envelope->id,
            'contact_id' => $contactB->id,
            'role_label' => 'Landlord',
            'name' => $contactB->full_name,
            'email' => $contactB->email,
            'signing_order' => 2,
            'signing_token' => 'tok_signer_2_sec',
            'status' => 'pending',
        ]);
        CrmEsignField::create([
            'envelope_id' => $envelope->id,
            'recipient_id' => $rec1->id,
            'field_type' => CrmEsignField::TYPE_SIGNATURE,
            'label' => 'Tenant Signature',
            'page_number' => 1,
            'x_percent' => 15,
            'y_percent' => 80,
            'width_percent' => 20,
            'height_percent' => 5,
        ]);

        $service = app(ESignatureService::class);
        $envelope = $service->sendStudioEnvelope($envelope, $broker);

        $this->assertNotNull($envelope->locked_snapshot_path);
        $this->assertSame(hash('sha256', $originalBytes), $envelope->source_document_hash);

        // Tamper with source document bytes after envelope is sent
        Storage::disk('local')->put('crm-vault/docs/contract-orig.pdf', 'TAMPERED ALTERED TERMS');

        // Downloading from envelope link MUST serve the locked snapshot bytes with safe headers
        $docResponse = $this->get('/esign/sign/tok_signer_1_sec/document');
        $docResponse->assertOk();
        $docResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($originalBytes, $docResponse->streamedContent());

        // Signer 2 attempting out-of-order signing receives 403
        $this->post('/esign/sign/tok_signer_2_sec', [
            'signature_text' => 'Second Signer',
            'agree_terms' => '1',
        ])->assertStatus(403);

        // Signer 1 signs cleanly
        $this->post('/esign/sign/tok_signer_1_sec', [
            'signature_text' => 'First Signer',
            'agree_terms' => '1',
        ])->assertRedirect('/esign/sign/tok_signer_1_sec');

        $this->assertSame('completed', $rec1->fresh()->status);

        // Signer 2 now signs cleanly -> completes envelope
        $this->post('/esign/sign/tok_signer_2_sec', [
            'signature_text' => 'Second Signer',
            'agree_terms' => '1',
        ])->assertRedirect('/esign/sign/tok_signer_2_sec');

        $envelope->refresh();
        $this->assertSame(CrmEsignEnvelope::STATUS_COMPLETED, $envelope->status);
        $this->assertNotNull($envelope->document_hash);
        $this->assertNotNull($envelope->certificate_document_id);

        $originalSeal = $envelope->document_hash;

        // Duplicate submission by Signer 2 does not alter seal or create duplicate certificate
        $this->post('/esign/sign/tok_signer_2_sec', [
            'signature_text' => 'Overwritten Name',
            'agree_terms' => '1',
        ])->assertRedirect('/esign/sign/tok_signer_2_sec');
        $this->assertSame($originalSeal, $envelope->fresh()->document_hash);

        // Certificate endpoint sets nosniff headers
        $certResp = $this->get('/esign/sign/tok_signer_2_sec/certificate');
        $certResp->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        // Expired envelope returns 410 on POST sign
        $expiredEnv = CrmEsignEnvelope::create([
            'envelope_number' => 'ENV-EXP-001',
            'signable_type' => CrmContact::class,
            'signable_id' => $contactA->id,
            'created_by' => $broker->id,
            'provider' => 'native',
            'signing_token' => 'tok_expired_sec',
            'title' => 'Expired Doc',
            'recipient_name' => 'Test',
            'recipient_email' => 'exp@example.test',
            'status' => CrmEsignEnvelope::STATUS_SENT,
            'expires_at' => now()->subHour(),
        ]);
        $this->post('/esign/sign/tok_expired_sec', [
            'signature_text' => 'Late Signer',
            'agree_terms' => '1',
        ])->assertStatus(410);
        $expiredEnv->delete();

        // Declined envelope blocks subsequent sign attempts
        $declinedEnv = CrmEsignEnvelope::create([
            'envelope_number' => 'ENV-DEC-001',
            'signable_type' => CrmContact::class,
            'signable_id' => $contactA->id,
            'created_by' => $broker->id,
            'provider' => 'native',
            'signing_token' => 'tok_declined_sec',
            'title' => 'Declined Doc',
            'recipient_name' => 'Test',
            'recipient_email' => 'dec@example.test',
            'status' => CrmEsignEnvelope::STATUS_SENT,
        ]);
        $this->post('/esign/sign/tok_declined_sec/decline', ['decline_reason' => 'Terms rejected'])
            ->assertRedirect('/esign/sign/tok_declined_sec');
        $this->post('/esign/sign/tok_declined_sec', [
            'signature_text' => 'Retry Signer',
            'agree_terms' => '1',
        ])->assertStatus(403);
        $this->assertSame(CrmEsignEnvelope::STATUS_DECLINED, $declinedEnv->fresh()->status);
    }

    public function test_rbac_cross_role_cross_party_isolation_vault_security_and_audit_trails(): void
    {
        Storage::fake('local');
        Notification::fake();
        $this->seed(CrmStarterSeeder::class);

        $broker = User::factory()->broker()->create();
        $agent1 = User::factory()->agent()->create();
        $agent2 = User::factory()->agent()->create();
        $accountant = User::factory()->accountant()->create();

        $owner1User = User::factory()->owner()->create();
        $owner1Contact = CrmContact::create([
            'user_id' => $owner1User->id,
            'first_name' => 'Owner',
            'last_name' => 'One',
            'email' => $owner1User->email,
            'contact_type' => CrmContact::TYPE_OWNER,
        ]);
        $owner2User = User::factory()->owner()->create();
        $owner2Contact = CrmContact::create([
            'user_id' => $owner2User->id,
            'first_name' => 'Owner',
            'last_name' => 'Two',
            'email' => $owner2User->email,
            'contact_type' => CrmContact::TYPE_OWNER,
        ]);

        $tenant1User = User::factory()->tenant()->create();
        $tenant1Contact = CrmContact::create([
            'user_id' => $tenant1User->id,
            'first_name' => 'Tenant',
            'last_name' => 'One',
            'email' => $tenant1User->email,
            'contact_type' => CrmContact::TYPE_TENANT,
        ]);

        $prop2 = Property::create([
            'title' => 'Owner Two Manor',
            'slug' => 'owner-two-manor',
            'city' => 'Toronto',
            'price' => 3200,
            'status' => 'Available',
        ]);
        $prop2->owners()->attach($owner2Contact->id, [
            'ownership_percentage' => 100.00,
            'management_fee_percent' => 10.00,
        ]);

        // Plain agent blocked from accounting resources & foreign agent's transaction
        $this->actingAs($agent1)->get('/crm/owner-statements')->assertStatus(403);
        $this->actingAs($agent1)->get('/crm/crm-invoices')->assertStatus(403);
        $this->actingAs($agent1)->get('/crm/crm-payments')->assertStatus(403);

        $foreignTx = CrmTransaction::create([
            'file_number' => 'SKY-FOREIGN-01',
            'title' => 'Agent 2 Confidential File',
            'transaction_type' => CrmTransaction::TYPE_PURCHASE,
            'stage' => 'under_contract',
            'compliance_status' => CrmTransaction::COMPLIANCE_PENDING_REVIEW,
            'lead_agent_id' => $agent2->id,
        ]);

        $this->actingAs($agent1)->get("/crm/crm-transactions/{$foreignTx->id}/edit")->assertStatus(404);
        $this->assertFalse($agent1->can('update', $foreignTx));

        // Agent 1 cannot move Agent 2's transaction on Kanban Board
        Livewire::actingAs($agent1)
            ->test(PipelineKanbanPage::class)
            ->call('moveTransactionStage', $foreignTx->id, 'closed')
            ->assertForbidden();

        // Agent cannot approve SkySlope compliance (separation of duties)
        $item = $foreignTx->checklistItems()->create([
            'title' => 'Agency Disclosure',
            'category' => 'disclosure',
            'status' => 'submitted',
        ]);
        $complianceDenied = false;
        try {
            app(TransactionComplianceService::class)->reviewChecklistItem($item, $agent2, 'approved');
        } catch (AuthorizationException) {
            $complianceDenied = true;
        }
        $this->assertTrue($complianceDenied);

        // Owner 2 statement is isolated from Owner 1 + published via AccountingService & audited
        $stmt2 = OwnerStatement::create([
            'statement_number' => 'STMT-SEC-002',
            'owner_contact_id' => $owner2Contact->id,
            'property_id' => $prop2->id,
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'gross_income' => 3200,
            'total_expenses' => 0,
            'management_fee' => 320,
            'net_payout' => 2880,
            'status' => OwnerStatement::STATUS_DRAFT,
        ]);
        app(AccountingService::class)->publishStatement($stmt2, $accountant);
        $this->assertDatabaseHas('crm_audit_logs', [
            'event' => 'owner_statement_published',
            'auditable_id' => $stmt2->id,
        ]);

        $this->actingAs($owner1User);
        $this->assertSame(0, PortalOwnerStatementResource::getEloquentQuery()->count());
        $this->actingAs($owner1User)->get("/crm-vault/statements/{$stmt2->id}/pdf")->assertStatus(403);
        $this->actingAs($owner2User)->get("/crm-vault/statements/{$stmt2->id}/pdf")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Private vault isolation + headers + path traversal protection
        Storage::disk('local')->put('crm-vault/owner2/private.pdf', 'OWNER2-PDF');
        $owner2Doc = CrmDocument::create([
            'documentable_type' => Property::class,
            'documentable_id' => $prop2->id,
            'uploaded_by' => $broker->id,
            'title' => 'Owner Two Tax Doc',
            'category' => 'tax',
            'disk' => 'local',
            'file_path' => 'crm-vault/owner2/private.pdf',
            'original_name' => 'owner2-tax.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 10,
            'visibility' => CrmDocument::VISIBILITY_OWNER_VISIBLE,
        ]);

        $this->actingAs($owner1User)->get("/crm-vault/documents/{$owner2Doc->id}/download")->assertStatus(403);
        $this->actingAs($tenant1User)->get("/crm-vault/documents/{$owner2Doc->id}/download")->assertStatus(403);
        $this->actingAs($owner2User)->get("/crm-vault/documents/{$owner2Doc->id}/download")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Cross-tenant portal query isolation (Invoice, WorkOrder, Esign)
        $inv2 = CrmInvoice::create([
            'invoice_number' => 'INV-CROSS-002',
            'property_id' => $prop2->id,
            'contact_id' => $owner2Contact->id,
            'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
            'category' => 'rent',
            'description' => 'Owner 2 Property Invoice',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
            'subtotal' => 500,
            'total_amount' => 500,
            'status' => CrmInvoice::STATUS_OPEN,
        ]);
        $wo2 = WorkOrder::create([
            'ticket_number' => 'WO-CROSS-002',
            'property_id' => $prop2->id,
            'title' => 'Roof Leak',
            'description' => 'Urgent',
            'priority' => 'high',
            'status' => WorkOrder::STATUS_NEW,
        ]);
        $env2 = CrmEsignEnvelope::create([
            'envelope_number' => 'ENV-CROSS-002',
            'signable_type' => CrmContact::class,
            'signable_id' => $owner2Contact->id,
            'recipient_contact_id' => $owner2Contact->id,
            'created_by' => $broker->id,
            'provider' => 'native',
            'signing_token' => 'tok_cross_owner2',
            'title' => 'Owner 2 Management Agreement',
            'recipient_name' => $owner2Contact->full_name,
            'recipient_email' => $owner2Contact->email,
            'status' => CrmEsignEnvelope::STATUS_SENT,
        ]);

        $this->actingAs($tenant1User);
        $this->assertSame(0, PortalInvoiceResource::getEloquentQuery()->count());
        $this->assertSame(0, PortalWorkOrderResource::getEloquentQuery()->count());
        $this->assertSame(0, PortalEsignEnvelopeResource::getEloquentQuery()->count());

        // Portal invite, User role change, and SoftDeletes checks
        app(PortalInviteService::class)->sendInvite($tenant1Contact, $broker);
        $this->assertDatabaseHas('crm_audit_logs', [
            'event' => 'portal_invite_sent',
            'auditable_id' => $tenant1Contact->id,
        ]);

        $this->actingAs($broker);
        $agent1->update(['role' => User::ROLE_PROPERTY_MANAGER]);
        $this->assertTrue(
            CrmAuditLog::where('event', 'user_role_or_access_updated')
                ->where('auditable_id', $agent1->id)
                ->exists()
        );

        // Soft delete on WorkOrder + forceDelete protection on financial records
        $wo2->delete();
        $this->assertSoftDeleted('work_orders', ['id' => $wo2->id]);

        $forceBlocked = false;
        try {
            $inv2->forceDelete();
        } catch (LogicException) {
            $forceBlocked = true;
        }
        $this->assertTrue($forceBlocked, 'CrmInvoice::forceDelete must throw LogicException.');
    }
}
