<?php

namespace Tests\Feature\Crm;

use App\Core\Audit\CrmAuditLog;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Transactions\Models\TransactionChecklistItem;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Crm\Transactions\Services\TransactionComplianceService;
use Database\Seeders\CrmStarterSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransactionComplianceAndVaultTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_checklist_workflow_and_broker_separation_of_duties(): void
    {
        $this->seed(CrmStarterSeeder::class);

        $agent = User::factory()->agent()->create();
        $broker = User::factory()->broker()->create();
        $agentBroker = User::factory()->broker()->create();

        $transaction = CrmTransaction::create([
            'file_number' => 'TX-202612-0001',
            'transaction_type' => CrmTransaction::TYPE_LEASE_LISTING,
            'title' => '100 King St Lease Deal',
            'lead_agent_id' => $agentBroker->id,
            'managing_broker_id' => $broker->id,
        ]);

        $compliance = app(TransactionComplianceService::class);
        $count = $compliance->populateChecklistFromTemplate($transaction, null, $agent);

        $this->assertGreaterThanOrEqual(5, $count);
        $this->assertEquals(CrmTransaction::COMPLIANCE_INCOMPLETE, $transaction->fresh()->compliance_status);

        $requiredItems = $transaction->checklistItems()->where('is_required', true)->get();
        $firstItem = $requiredItems->first();

        $compliance->markItemSubmitted($firstItem, $agent);
        $this->assertEquals(CrmTransaction::COMPLIANCE_PENDING_REVIEW, $transaction->fresh()->compliance_status);

        // Agent cannot approve checklist even if broker role on their own lead_agent_id file
        $this->expectException(AuthorizationException::class);
        $compliance->reviewChecklistItem($firstItem, $agentBroker, TransactionChecklistItem::STATUS_APPROVED);
    }

    public function test_broker_reject_then_approve_all_updates_transaction_compliance_status(): void
    {
        $this->seed(CrmStarterSeeder::class);

        $agent = User::factory()->agent()->create();
        $broker = User::factory()->broker()->create();

        $transaction = CrmTransaction::create([
            'file_number' => 'TX-202612-0002',
            'transaction_type' => CrmTransaction::TYPE_MANAGEMENT_ONBOARDING,
            'title' => 'Queen West Onboarding',
            'lead_agent_id' => $agent->id,
            'managing_broker_id' => $broker->id,
        ]);

        $compliance = app(TransactionComplianceService::class);
        $compliance->populateChecklistFromTemplate($transaction, null, $agent);

        $requiredItems = $transaction->checklistItems()->where('is_required', true)->get();
        $firstItem = $requiredItems->first();

        $compliance->reviewChecklistItem(
            $firstItem,
            $broker,
            TransactionChecklistItem::STATUS_NEEDS_REVISION,
            'Missing landlord signature on page 4'
        );
        $this->assertEquals(CrmTransaction::COMPLIANCE_REVISION_REQUIRED, $transaction->fresh()->compliance_status);

        foreach ($requiredItems as $item) {
            $compliance->reviewChecklistItem($item, $broker, TransactionChecklistItem::STATUS_APPROVED);
        }

        $this->assertEquals(CrmTransaction::COMPLIANCE_APPROVED, $transaction->fresh()->compliance_status);
    }

    public function test_private_vault_download_enforces_visibility_and_logs_audit(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('crm-vault/docs/secret.pdf', '%PDF-1.4 test');
        Storage::disk('local')->put('crm-vault/docs/owner.pdf', '%PDF-1.4 owner');

        $staff = User::factory()->agent()->create();
        $ownerUser = User::factory()->owner()->create();
        $otherTenant = User::factory()->tenant()->create();

        $ownerContact = CrmContact::create([
            'user_id' => $ownerUser->id,
            'contact_type' => CrmContact::TYPE_OWNER,
            'first_name' => 'Pat',
            'last_name' => 'Owner',
            'email' => $ownerUser->email,
        ]);

        CrmContact::create([
            'user_id' => $otherTenant->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Sam',
            'last_name' => 'Tenant',
            'email' => $otherTenant->email,
        ]);

        $property = Property::create([
            'title' => 'Liberty Lofts',
            'slug' => 'liberty-lofts',
            'city' => 'Toronto',
            'price' => 2900.00,
            'status' => 'Available',
        ]);
        $property->owners()->attach($ownerContact->id, ['ownership_percentage' => 100, 'management_fee_percent' => 8]);

        $staffDoc = CrmDocument::create([
            'documentable_type' => Property::class,
            'documentable_id' => $property->id,
            'uploaded_by' => $staff->id,
            'title' => 'Internal Broker Notes',
            'disk' => 'local',
            'file_path' => 'crm-vault/docs/secret.pdf',
            'original_name' => 'secret.pdf',
            'visibility' => CrmDocument::VISIBILITY_STAFF_ONLY,
        ]);

        $ownerDoc = CrmDocument::create([
            'documentable_type' => Property::class,
            'documentable_id' => $property->id,
            'uploaded_by' => $staff->id,
            'title' => 'Owner Management Agreement',
            'disk' => 'local',
            'file_path' => 'crm-vault/docs/owner.pdf',
            'original_name' => 'owner.pdf',
            'visibility' => CrmDocument::VISIBILITY_OWNER_VISIBLE,
        ]);

        $this->get(route('crm.documents.download', $ownerDoc))->assertStatus(403);
        $this->actingAs($ownerUser)->get(route('crm.documents.download', $staffDoc))->assertStatus(403);
        $this->actingAs($otherTenant)->get(route('crm.documents.download', $ownerDoc))->assertStatus(403);

        $this->actingAs($ownerUser)->get(route('crm.documents.download', $ownerDoc))->assertStatus(200);

        $this->assertDatabaseHas('crm_audit_logs', [
            'user_id' => $ownerUser->id,
            'event' => 'document_downloaded',
            'auditable_id' => $ownerDoc->id,
        ]);
    }
}
