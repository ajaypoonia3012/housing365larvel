<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm_invoices', function (Blueprint $table) {
            $table->string('billing_period', 7)->nullable()->after('category');
            $table->softDeletes();

            $table->unique(['lease_id', 'category', 'billing_period'], 'crm_invoices_lease_cat_period_unique');
            $table->index(['contact_id', 'status'], 'crm_invoices_contact_status_idx');
        });

        Schema::table('crm_payments', function (Blueprint $table) {
            $table->string('status', 20)->default('settled')->after('direction');
            $table->decimal('refunded_amount', 12, 2)->default(0.00)->after('amount');
            $table->softDeletes();

            $table->index(['invoice_id', 'paid_at'], 'crm_payments_invoice_paid_idx');
        });

        Schema::create('crm_stripe_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 120)->unique();
            $table->string('event_type', 80);
            $table->string('status', 30)->default('processing');
            $table->string('payload_hash', 64);
            $table->timestamp('processed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['event_type', 'status']);
        });

        Schema::table('crm_esign_envelopes', function (Blueprint $table) {
            $table->string('source_document_hash', 64)->nullable()->after('source_document_id');
            $table->string('locked_snapshot_path', 255)->nullable()->after('source_document_hash');
            $table->timestamp('expires_at')->nullable()->after('sent_at');
            $table->softDeletes();
        });

        Schema::table('crm_esign_recipients', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('sent_at');
        });

        Schema::table('work_orders', function (Blueprint $table) {
            $table->softDeletes();
            $table->index(['property_id', 'status'], 'work_orders_prop_status_idx');
        });

        Schema::table('owner_statements', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('crm_documents', function (Blueprint $table) {
            $table->index(['documentable_type', 'documentable_id', 'visibility'], 'crm_docs_morph_vis_idx');
        });

        Schema::table('crm_audit_logs', function (Blueprint $table) {
            $table->index(['auditable_type', 'auditable_id', 'created_at'], 'crm_audit_morph_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('crm_audit_logs', function (Blueprint $table) {
            $table->dropIndex('crm_audit_morph_created_idx');
        });
        Schema::table('crm_documents', function (Blueprint $table) {
            $table->dropIndex('crm_docs_morph_vis_idx');
        });
        Schema::table('owner_statements', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropIndex('work_orders_prop_status_idx');
            $table->dropSoftDeletes();
        });
        Schema::table('crm_esign_recipients', function (Blueprint $table) {
            $table->dropColumn('expires_at');
        });
        Schema::table('crm_esign_envelopes', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['source_document_hash', 'locked_snapshot_path', 'expires_at']);
        });
        Schema::dropIfExists('crm_stripe_webhook_events');
        Schema::table('crm_payments', function (Blueprint $table) {
            $table->dropIndex('crm_payments_invoice_paid_idx');
            $table->dropSoftDeletes();
            $table->dropColumn(['status', 'refunded_amount']);
        });
        Schema::table('crm_invoices', function (Blueprint $table) {
            $table->dropUnique('crm_invoices_lease_cat_period_unique');
            $table->dropIndex('crm_invoices_contact_status_idx');
            $table->dropSoftDeletes();
            $table->dropColumn('billing_period');
        });
    }
};
