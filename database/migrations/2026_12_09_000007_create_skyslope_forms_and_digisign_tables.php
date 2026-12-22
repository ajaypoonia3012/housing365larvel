<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_form_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 60)->unique();
            $table->string('category', 40)->default('leasing'); // leasing, management, sales, compliance
            $table->text('description')->nullable();
            $table->longText('body_html');
            $table->json('merge_fields')->nullable();
            $table->json('default_fields')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('crm_esign_envelopes', function (Blueprint $table) {
            $table->foreignId('form_template_id')->nullable()->after('checklist_item_id')->constrained('crm_form_templates')->nullOnDelete();
            $table->longText('rendered_html')->nullable()->after('title');
            $table->string('signing_mode', 20)->default('parallel')->after('status'); // parallel, sequential
        });

        Schema::create('crm_esign_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('envelope_id')->constrained('crm_esign_envelopes')->cascadeOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $table->string('role_label', 60)->default('Signer'); // Tenant, Landlord, Buyer, Seller, Broker
            $table->string('name');
            $table->string('email');
            $table->unsignedInteger('signing_order')->default(1);
            $table->string('color', 20)->default('#00AEEF');
            $table->string('signing_token', 100)->unique();
            $table->string('status', 30)->default('pending'); // pending, sent, viewed, completed, declined
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->string('signature_text')->nullable();
            $table->string('signature_image_path')->nullable();
            $table->string('signed_ip', 45)->nullable();
            $table->text('signed_user_agent')->nullable();
            $table->timestamps();

            $table->index(['envelope_id', 'signing_order']);
        });

        Schema::create('crm_esign_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('envelope_id')->constrained('crm_esign_envelopes')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('crm_esign_recipients')->cascadeOnDelete();
            $table->string('field_type', 30)->default('signature'); // signature, initials, date, text
            $table->string('label')->nullable();
            $table->unsignedInteger('page_number')->default(1);
            $table->decimal('x_percent', 6, 2)->default(15.00);
            $table->decimal('y_percent', 6, 2)->default(75.00);
            $table->decimal('width_percent', 6, 2)->default(26.00);
            $table->decimal('height_percent', 6, 2)->default(7.00);
            $table->boolean('is_required')->default(true);
            $table->text('value')->nullable();
            $table->timestamp('filled_at')->nullable();
            $table->timestamps();

            $table->index(['envelope_id', 'page_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_esign_fields');
        Schema::dropIfExists('crm_esign_recipients');

        Schema::table('crm_esign_envelopes', function (Blueprint $table) {
            $table->dropForeign(['form_template_id']);
            $table->dropColumn(['form_template_id', 'rendered_html', 'signing_mode']);
        });

        Schema::dropIfExists('crm_form_templates');
    }
};
