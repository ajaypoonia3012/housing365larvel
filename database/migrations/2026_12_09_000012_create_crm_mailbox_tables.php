<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_mail_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('email')->unique();
            $table->string('provider_preset', 40)->default('custom'); // custom, gmail, google_workspace, outlook
            $table->string('smtp_host')->nullable();
            $table->unsignedSmallInteger('smtp_port')->default(465);
            $table->string('smtp_encryption', 10)->default('ssl'); // ssl, tls, none
            $table->string('smtp_username')->nullable();
            $table->text('smtp_password')->nullable();
            $table->string('imap_host')->nullable();
            $table->unsignedSmallInteger('imap_port')->default(993);
            $table->string('imap_encryption', 10)->default('ssl'); // ssl, tls, none
            $table->string('imap_username')->nullable();
            $table->text('imap_password')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('sync_enabled')->default(true);
            $table->unsignedBigInteger('last_uid')->default(0);
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('crm_mail_threads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mail_account_id')->nullable()->constrained('crm_mail_accounts')->nullOnDelete();
            $table->string('subject');
            $table->string('snippet', 255)->nullable();
            $table->string('participant_email')->index();
            $table->string('participant_name')->nullable();
            $table->foreignId('contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('crm_units')->nullOnDelete();
            $table->foreignId('lease_id')->nullable()->constrained('leases')->nullOnDelete();
            $table->foreignId('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('rental_applications')->nullOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('crm_transactions')->nullOnDelete();
            $table->string('folder', 30)->default('inbox')->index(); // inbox, sent, drafts, archived, trash
            $table->string('channel', 30)->default('email')->index(); // email, portal_message, system
            $table->boolean('is_read')->default(false)->index();
            $table->boolean('is_starred')->default(false)->index();
            $table->unsignedInteger('message_count')->default(1);
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();

            $table->index(['contact_id', 'last_message_at']);
        });

        Schema::create('crm_mail_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->constrained('crm_mail_threads')->cascadeOnDelete();
            $table->foreignId('mail_account_id')->nullable()->constrained('crm_mail_accounts')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $table->string('direction', 20)->default('outbound'); // inbound, outbound
            $table->string('channel', 30)->default('email'); // email, portal_message, system
            $table->string('message_id_header')->nullable()->index();
            $table->string('in_reply_to')->nullable();
            $table->string('from_name')->nullable();
            $table->string('from_email');
            $table->json('to_emails')->nullable();
            $table->json('cc_emails')->nullable();
            $table->string('subject');
            $table->longText('body_text')->nullable();
            $table->longText('body_html')->nullable();
            $table->json('attachments')->nullable();
            $table->boolean('is_draft')->default(false);
            $table->boolean('is_read')->default(false);
            $table->string('status', 30)->default('sent'); // draft, queued, sent, delivered, received, failed
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_mail_messages');
        Schema::dropIfExists('crm_mail_threads');
        Schema::dropIfExists('crm_mail_accounts');
    }
};
