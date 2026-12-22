<?php

namespace Tests\Feature\Crm;

use App\Crm\Filament\Pages\PipelineKanbanPage;
use App\Portal\Filament\Resources\PortalEsignEnvelopes\PortalEsignEnvelopeResource;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Accounting\Models\CrmPayment;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Contacts\Models\RentalApplication;
use App\Crm\Transactions\Models\TransactionChecklistItem;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Crm\Esign\Notifications\EsignRequestNotification;
use App\Crm\Esign\Services\ESignatureService;
use App\Crm\Transactions\Services\TransactionComplianceService;
use Database\Seeders\CrmStarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Phase2KanbanPaymentsAndEsignTest extends TestCase
{
    use RefreshDatabase;

    public function test_kanban_page_renders_and_moves_application_and_transaction_stages(): void
    {
        $broker = User::factory()->broker()->create();
        $property = Property::create([
            'title' => 'Spadina Suites',
            'slug' => 'spadina-suites',
            'city' => 'Toronto',
            'price' => 2700.00,
            'status' => 'Available',
        ]);

        $contact = CrmContact::create([
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Chloe',
            'last_name' => 'Lin',
            'email' => 'chloe@example.com',
        ]);

        $app = RentalApplication::create([
            'property_id' => $property->id,
            'applicant_contact_id' => $contact->id,
            'status' => RentalApplication::STATUS_SUBMITTED,
            'monthly_income' => 9000,
        ]);

        $tx = CrmTransaction::create([
            'file_number' => 'TX-KANBAN-1',
            'transaction_type' => CrmTransaction::TYPE_LEASE_LISTING,
            'title' => 'Spadina Deal',
            'stage' => 'intake',
        ]);

        $this->actingAs($broker)->get('/crm/pipeline-kanban-page')->assertStatus(200);

        Livewire::actingAs($broker)
            ->test(PipelineKanbanPage::class)
            ->call('moveApplicationStage', $app->id, RentalApplication::STATUS_SCREENING)
            ->call('setBoard', 'transactions')
            ->call('moveTransactionStage', $tx->id, 'active');

        $this->assertEquals(RentalApplication::STATUS_SCREENING, $app->fresh()->status);
        $this->assertEquals('active', $tx->fresh()->stage);
    }

    public function test_portal_sandbox_online_payment_and_stripe_webhook_reconcile_invoice_idempotently(): void
    {
        $tenantUser = User::factory()->tenant()->create();
        $otherTenant = User::factory()->tenant()->create();

        $tenantContact = CrmContact::create([
            'user_id' => $tenantUser->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Liam',
            'last_name' => 'Pay',
            'email' => $tenantUser->email,
        ]);

        CrmContact::create([
            'user_id' => $otherTenant->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Other',
            'last_name' => 'User',
            'email' => $otherTenant->email,
        ]);

        $property = Property::create([
            'title' => 'Yonge Loft',
            'slug' => 'yonge-loft',
            'city' => 'Toronto',
            'price' => 2400.00,
            'status' => 'Rented',
        ]);

        $invoice = CrmInvoice::create([
            'invoice_number' => 'INV-PAY-1',
            'property_id' => $property->id,
            'contact_id' => $tenantContact->id,
            'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
            'category' => 'rent',
            'description' => 'July Rent',
            'issue_date' => '2026-07-01',
            'due_date' => '2026-07-01',
            'subtotal' => 2400.00,
            'total_amount' => 2400.00,
            'status' => CrmInvoice::STATUS_OPEN,
        ]);

        // Cross-tenant access blocked
        $this->actingAs($otherTenant)->get(route('portal.invoices.sandbox-checkout', $invoice))->assertStatus(403);

        // Authorized tenant completes sandbox payment for $1,000 partial
        $this->actingAs($tenantUser)->get(route('portal.invoices.checkout', $invoice))
            ->assertRedirect(route('portal.invoices.sandbox-checkout', $invoice));

        $this->actingAs($tenantUser)->post(route('portal.invoices.sandbox-confirm', $invoice), [
            'amount' => 1000.00,
        ])->assertRedirect('/portal/portal-invoices');

        $this->assertEquals(CrmInvoice::STATUS_PARTIAL, $invoice->fresh()->status);

        // Remaining $1,400 paid via Stripe webhook with signature verification
        config()->set('services.stripe.webhook_secret', 'whsec_test_123');
        $payload = json_encode([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_999',
                    'payment_intent' => 'pi_test_999',
                    'amount_total' => 140000,
                    'metadata' => ['invoice_id' => $invoice->id],
                ],
            ],
        ]);
        $ts = time();
        $sig = hash_hmac('sha256', "{$ts}.{$payload}", 'whsec_test_123');

        // Bad signature rejected
        $this->postJson('/webhooks/stripe', json_decode($payload, true), [
            'Stripe-Signature' => "t={$ts},v1=bad_sig",
        ])->assertStatus(403);

        // Valid signature accepted (and second replay is idempotent)
        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$ts},v1={$sig}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertStatus(200);

        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$ts},v1={$sig}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertStatus(200);

        $this->assertEquals(CrmInvoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertEquals(2400.00, (float) $invoice->fresh()->amount_paid);
        $this->assertEquals(1, CrmPayment::where('external_payment_id', 'pi_test_999')->count());
    }

    public function test_native_esign_canvas_certificate_pdf_decline_and_portal_scoping(): void
    {
        Notification::fake();
        Storage::fake('local');
        Storage::disk('local')->put('crm-vault/documents/lease-draft.pdf', '%PDF-1.4 lease draft');
        $this->seed(CrmStarterSeeder::class);

        $agent = User::factory()->agent()->create();
        $tenantUser = User::factory()->tenant()->create();
        $otherTenantUser = User::factory()->tenant()->create();

        $tenant = CrmContact::create([
            'user_id' => $tenantUser->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Sophia',
            'last_name' => 'Sign',
            'email' => $tenantUser->email,
        ]);

        $otherTenant = CrmContact::create([
            'user_id' => $otherTenantUser->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Other',
            'last_name' => 'Signer',
            'email' => $otherTenantUser->email,
        ]);

        $property = Property::create([
            'title' => 'Bloor Condo',
            'slug' => 'bloor-condo',
            'city' => 'Toronto',
            'price' => 2800.00,
            'status' => 'Available',
        ]);

        $lease = Lease::create([
            'lease_number' => 'LSE-ESIGN-1',
            'property_id' => $property->id,
            'status' => Lease::STATUS_PENDING_SIGNATURE,
            'start_date' => '2026-08-01',
            'monthly_rent' => 2800.00,
        ]);

        $sourceDoc = CrmDocument::create([
            'documentable_type' => Lease::class,
            'documentable_id' => $lease->id,
            'uploaded_by' => $agent->id,
            'title' => 'Standard Residential Lease',
            'category' => 'contract',
            'disk' => 'local',
            'file_path' => 'crm-vault/documents/lease-draft.pdf',
            'original_name' => 'lease-draft.pdf',
            'visibility' => CrmDocument::VISIBILITY_TENANT_VISIBLE,
        ]);

        $tx = CrmTransaction::create([
            'file_number' => 'TX-ESIGN-1',
            'transaction_type' => CrmTransaction::TYPE_LEASE_LISTING,
            'title' => 'Bloor Lease Deal',
            'primary_contact_id' => $tenant->id,
            'lead_agent_id' => $agent->id,
        ]);
        app(TransactionComplianceService::class)->populateChecklistFromTemplate($tx, null, $agent);
        $item = $tx->checklistItems()->first();

        $esign = app(ESignatureService::class);
        $this->assertEquals('native', $esign->activeDriver());

        $leaseEnvelope = $esign->sendEnvelope($lease, $tenant, 'Residential Lease LSE-ESIGN-1', null, $agent, $sourceDoc);
        Notification::assertSentOnDemand(EsignRequestNotification::class);

        // Portal scoping check: Sophia sees it, Other does not
        $this->actingAs($tenantUser);
        $this->assertEquals([$leaseEnvelope->id], PortalEsignEnvelopeResource::getEloquentQuery()->pluck('id')->all());
        $this->actingAs($otherTenantUser);
        $this->assertEmpty(PortalEsignEnvelopeResource::getEloquentQuery()->pluck('id')->all());

        // Viewing marks envelope viewed and allows downloading attached source document
        $this->get(route('esign.sign.show', $leaseEnvelope->signing_token))->assertStatus(200);
        $this->assertEquals(CrmEsignEnvelope::STATUS_VIEWED, $leaseEnvelope->fresh()->status);
        $this->get(route('esign.sign.document', $leaseEnvelope->signing_token))->assertStatus(200);

        // 1x1 valid transparent PNG data URL from HTML5 signature canvas
        $pngDataUrl = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $this->post(route('esign.sign.submit', $leaseEnvelope->signing_token), [
            'signature_text' => 'Sophia Sign',
            'signature_data_url' => $pngDataUrl,
            'agree_terms' => '1',
        ])->assertRedirect(route('esign.sign.show', $leaseEnvelope->signing_token));

        $leaseEnvelope->refresh();
        $this->assertEquals(CrmEsignEnvelope::STATUS_COMPLETED, $leaseEnvelope->status);
        $this->assertNotNull($leaseEnvelope->document_hash);
        $this->assertNotNull($leaseEnvelope->signature_image_path);
        $this->assertNotNull($leaseEnvelope->certificate_document_id);
        Storage::disk('local')->assertExists($leaseEnvelope->signature_image_path);
        Storage::disk('local')->assertExists($leaseEnvelope->certificateDocument->file_path);
        $this->assertEquals(Lease::STATUS_ACTIVE, $lease->fresh()->status);

        // Signed Execution Certificate PDF is downloadable
        $certResponse = $this->get(route('esign.sign.certificate', $leaseEnvelope->signing_token));
        $certResponse->assertStatus(200);
        $certResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $certResponse->streamedContent());

        // Decline workflow + Checklist item webhook compatibility
        $declineEnvelope = $esign->sendEnvelope($tx, $otherTenant, 'Optional Addendum', null, $agent);
        $this->post(route('esign.sign.decline', $declineEnvelope->signing_token), [
            'decline_reason' => 'Incorrect pet clause',
        ])->assertRedirect(route('esign.sign.show', $declineEnvelope->signing_token));
        $this->assertEquals(CrmEsignEnvelope::STATUS_DECLINED, $declineEnvelope->fresh()->status);

        $itemEnvelope = $esign->sendEnvelope($tx, $tenant, 'Schedule A Disclosure', $item, $agent);
        config()->set('services.esign.webhook_secret', 'esign_sec_1');
        $this->postJson('/webhooks/esign', [
            'envelope_number' => $itemEnvelope->envelope_number,
            'status' => 'completed',
        ], ['X-CRM-Webhook-Secret' => 'esign_sec_1'])->assertStatus(200);

        $this->assertEquals(CrmEsignEnvelope::STATUS_COMPLETED, $itemEnvelope->fresh()->status);
        $this->assertEquals(TransactionChecklistItem::STATUS_SUBMITTED, $item->fresh()->status);
    }
}
