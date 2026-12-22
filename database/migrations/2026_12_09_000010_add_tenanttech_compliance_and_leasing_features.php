<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_managers_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('crm_units')->nullOnDelete();
            $table->foreignId('lease_id')->nullable()->constrained('leases')->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('parent_log_id')->nullable()->constrained('crm_managers_logs')->nullOnDelete();
            $table->string('category', 40)->default('general'); // fair_housing, notice_served, inspection, resident_conduct, maintenance, general
            $table->string('subject');
            $table->text('entry_body');
            $table->timestamp('logged_at');
            $table->string('entry_hash', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['property_id', 'logged_at']);
            $table->index('category');
        });

        Schema::table('crm_form_templates', function (Blueprint $table) {
            $table->string('jurisdiction', 20)->default('ALL')->after('category'); // ALL, OR, WA, CA, ON, BC, US
            $table->boolean('is_favorite')->default(false)->after('is_active');
            $table->index(['jurisdiction', 'is_favorite']);
        });

        Schema::table('rental_applications', function (Blueprint $table) {
            $table->json('co_applicants')->nullable()->after('occupants_count');
            $table->json('pets_details')->nullable()->after('has_pets');
            $table->json('vehicles')->nullable()->after('pets_details');
            $table->json('raw_snapshot')->nullable()->after('screening_notes');
            $table->string('applicant_signature_text', 150)->nullable()->after('raw_snapshot');
            $table->string('applicant_signed_ip', 45)->nullable()->after('applicant_signature_text');
            $table->timestamp('applicant_signed_at')->nullable()->after('applicant_signed_ip');
            $table->boolean('consent_screening')->default(false)->after('applicant_signed_at');
            $table->decimal('application_fee_amount', 10, 2)->default(0.00)->after('consent_screening');
            $table->string('application_fee_status', 30)->default('waived')->after('application_fee_amount'); // waived, unpaid, paid
            $table->string('screening_status', 30)->default('not_started')->after('application_fee_status'); // not_started, in_progress, passed, conditional, failed
            $table->integer('credit_score')->nullable()->after('screening_status');
            $table->string('eviction_history', 60)->nullable()->after('credit_score');
            $table->string('criminal_history', 60)->nullable()->after('eviction_history');
            $table->boolean('income_verified')->default(false)->after('criminal_history');
            $table->foreignId('screened_by')->nullable()->after('income_verified')->constrained('users')->nullOnDelete();
            $table->timestamp('screened_at')->nullable()->after('screened_by');
        });

        Schema::table('leases', function (Blueprint $table) {
            $table->decimal('prorated_rent', 10, 2)->nullable()->after('monthly_rent');
            $table->decimal('pet_deposit', 10, 2)->default(0.00)->after('security_deposit');
            $table->decimal('move_in_fee', 10, 2)->default(0.00)->after('pet_deposit');
            $table->json('pets_details')->nullable()->after('terms_notes');
            $table->json('vehicles')->nullable()->after('pets_details');
        });
    }

    public function down(): void
    {
        Schema::table('leases', function (Blueprint $table) {
            $table->dropColumn(['prorated_rent', 'pet_deposit', 'move_in_fee', 'pets_details', 'vehicles']);
        });

        Schema::table('rental_applications', function (Blueprint $table) {
            $table->dropForeign(['screened_by']);
            $table->dropColumn([
                'co_applicants',
                'pets_details',
                'vehicles',
                'raw_snapshot',
                'applicant_signature_text',
                'applicant_signed_ip',
                'applicant_signed_at',
                'consent_screening',
                'application_fee_amount',
                'application_fee_status',
                'screening_status',
                'credit_score',
                'eviction_history',
                'criminal_history',
                'income_verified',
                'screened_by',
                'screened_at',
            ]);
        });

        Schema::table('crm_form_templates', function (Blueprint $table) {
            $table->dropIndex(['jurisdiction', 'is_favorite']);
            $table->dropColumn(['jurisdiction', 'is_favorite']);
        });

        Schema::dropIfExists('crm_managers_logs');
    }
};
