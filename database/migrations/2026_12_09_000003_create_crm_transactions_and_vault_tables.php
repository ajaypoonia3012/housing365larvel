<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('file_number', 50)->unique();
            $table->string('transaction_type', 40)->default('lease_listing'); // lease_listing, lease_representation, purchase, sale, management_onboarding
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('crm_units')->nullOnDelete();
            $table->foreignId('lease_id')->nullable()->constrained('leases')->nullOnDelete();
            $table->foreignId('primary_contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $table->foreignId('lead_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('managing_broker_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('property_address')->nullable();
            $table->string('stage', 40)->default('intake'); // intake, active, under_contract, compliance_review, approved_to_close, closed, cancelled
            $table->string('compliance_status', 40)->default('incomplete'); // incomplete, pending_review, revision_required, approved
            $table->decimal('deal_value', 14, 2)->nullable();
            $table->decimal('gross_commission', 12, 2)->nullable();
            $table->decimal('agent_split_percent', 5, 2)->default(70.00);
            $table->date('closing_date')->nullable();
            $table->date('possession_date')->nullable();
            $table->json('key_dates')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['stage', 'compliance_status']);
        });

        Schema::create('transaction_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('crm_transactions')->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained('crm_contacts')->cascadeOnDelete();
            $table->string('party_role', 40)->default('landlord'); // landlord, tenant, buyer, seller, co_agent, lawyer, lender
            $table->timestamps();

            $table->unique(['transaction_id', 'contact_id', 'party_role'], 'tx_party_unique');
        });

        Schema::create('checklist_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('transaction_type', 40);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['transaction_type', 'is_active']);
        });

        Schema::create('checklist_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('checklist_templates')->cascadeOnDelete();
            $table->string('title');
            $table->string('category', 40)->default('contract'); // identity, agency, contract, disclosure, financial, inspection
            $table->boolean('is_required')->default(true);
            $table->integer('due_days_offset')->default(3);
            $table->integer('sort_order')->default(0);
            $table->text('instructions')->nullable();
            $table->timestamps();
        });

        Schema::create('transaction_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('crm_transactions')->cascadeOnDelete();
            $table->string('title');
            $table->string('category', 40)->default('contract');
            $table->boolean('is_required')->default(true);
            $table->string('status', 30)->default('pending'); // pending, submitted, approved, needs_revision, waived
            $table->date('due_date')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_comment')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['transaction_id', 'status']);
        });

        Schema::create('crm_documents', function (Blueprint $table) {
            $table->id();
            $table->morphs('documentable');
            $table->foreignId('checklist_item_id')->nullable()->constrained('transaction_checklist_items')->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('category', 40)->default('general');
            $table->string('disk', 30)->default('local');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('visibility', 30)->default('staff_only'); // staff_only, owner_visible, tenant_visible, all_parties
            $table->unsignedInteger('version')->default(1);
            $table->date('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('visibility');
        });

        Schema::create('crm_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->nullableMorphs('auditable');
            $table->string('event', 60);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_audit_logs');
        Schema::dropIfExists('crm_documents');
        Schema::dropIfExists('transaction_checklist_items');
        Schema::dropIfExists('checklist_template_items');
        Schema::dropIfExists('checklist_templates');
        Schema::dropIfExists('transaction_parties');
        Schema::dropIfExists('crm_transactions');
    }
};
