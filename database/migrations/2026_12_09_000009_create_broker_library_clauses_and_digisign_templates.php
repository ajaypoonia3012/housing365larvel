<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm_form_templates', function (Blueprint $table) {
            $table->string('source_type', 30)->default('html_form')->after('category'); // html_form, pdf_library
            $table->string('pdf_path')->nullable()->after('source_type');
            $table->string('original_pdf_name')->nullable()->after('pdf_path');
            $table->longText('body_html')->nullable()->change();
            $table->json('signer_roles')->nullable()->after('default_fields');
            $table->json('template_fields')->nullable()->after('signer_roles');
            $table->json('static_prefills')->nullable()->after('template_fields');
        });

        Schema::create('crm_clauses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category', 40)->default('leasing'); // leasing, management, sales, utilities, pets, disclosure
            $table->text('body');
            $table->boolean('is_broker_clause')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category', 'is_active']);
        });

        Schema::create('crm_form_packets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 40)->default('leasing');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crm_form_packet_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('packet_id')->constrained('crm_form_packets')->cascadeOnDelete();
            $table->foreignId('form_template_id')->constrained('crm_form_templates')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();

            $table->unique(['packet_id', 'form_template_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_form_packet_items');
        Schema::dropIfExists('crm_form_packets');
        Schema::dropIfExists('crm_clauses');

        Schema::table('crm_form_templates', function (Blueprint $table) {
            $table->dropColumn([
                'source_type',
                'pdf_path',
                'original_pdf_name',
                'signer_roles',
                'template_fields',
                'static_prefills',
            ]);
        });
    }
};
