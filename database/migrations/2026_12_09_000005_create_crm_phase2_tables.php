<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm_contacts', function (Blueprint $table) {
            $table->string('portal_invite_token', 100)->nullable()->unique()->after('user_id');
            $table->timestamp('portal_invited_at')->nullable()->after('portal_invite_token');
            $table->timestamp('portal_invite_expires_at')->nullable()->after('portal_invited_at');
        });

        Schema::table('crm_payments', function (Blueprint $table) {
            $table->string('payment_provider', 40)->default('manual')->after('payment_method');
            $table->string('external_payment_id', 150)->nullable()->after('reference_number');
            $table->index('external_payment_id');
        });

        Schema::create('crm_esign_envelopes', function (Blueprint $table) {
            $table->id();
            $table->string('envelope_number', 50)->unique();
            $table->nullableMorphs('signable'); // Lease or CrmTransaction
            $table->foreignId('checklist_item_id')->nullable()->constrained('transaction_checklist_items')->nullOnDelete();
            $table->foreignId('recipient_contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('provider', 30)->default('sandbox'); // sandbox, docusign, dropbox_sign
            $table->string('external_envelope_id', 150)->nullable();
            $table->string('signing_token', 100)->unique();
            $table->string('title');
            $table->string('recipient_name');
            $table->string('recipient_email');
            $table->string('status', 30)->default('sent'); // draft, sent, viewed, completed, declined, voided
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('signed_ip', 45)->nullable();
            $table->string('signature_text')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['status', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_esign_envelopes');

        Schema::table('crm_payments', function (Blueprint $table) {
            $table->dropIndex(['external_payment_id']);
            $table->dropColumn(['payment_provider', 'external_payment_id']);
        });

        Schema::table('crm_contacts', function (Blueprint $table) {
            $table->dropUnique(['portal_invite_token']);
            $table->dropColumn(['portal_invite_token', 'portal_invited_at', 'portal_invite_expires_at']);
        });
    }
};
