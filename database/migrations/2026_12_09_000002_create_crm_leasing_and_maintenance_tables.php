<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('unit_number', 50);
            $table->string('floor', 30)->nullable();
            $table->unsignedTinyInteger('bedrooms')->default(1);
            $table->decimal('bathrooms', 3, 1)->default(1.0);
            $table->integer('sqft')->nullable();
            $table->decimal('market_rent', 10, 2)->default(0.00);
            $table->string('status', 30)->default('vacant'); // vacant, occupied, notice_given, maintenance, off_market
            $table->json('amenities')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['property_id', 'unit_number']);
            $table->index('status');
        });

        Schema::create('rental_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('crm_units')->nullOnDelete();
            $table->foreignId('applicant_contact_id')->constrained('crm_contacts')->cascadeOnDelete();
            $table->foreignId('inquiry_id')->nullable()->constrained('inquiries')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 40)->default('submitted'); // draft, submitted, screening, approved, conditionally_approved, rejected, withdrawn
            $table->date('desired_move_in_date')->nullable();
            $table->decimal('monthly_income', 12, 2)->nullable();
            $table->string('credit_score_band', 40)->nullable();
            $table->string('employer_name', 150)->nullable();
            $table->unsignedTinyInteger('occupants_count')->default(1);
            $table->boolean('has_pets')->default(false);
            $table->text('screening_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->string('lease_number', 50)->unique();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('crm_units')->nullOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('rental_applications')->nullOnDelete();
            $table->string('lease_type', 30)->default('fixed'); // fixed, month_to_month, commercial
            $table->string('status', 40)->default('draft'); // draft, pending_signature, active, renewed, notice_to_vacate, terminated, expired
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->date('move_in_date')->nullable();
            $table->date('move_out_date')->nullable();
            $table->decimal('monthly_rent', 10, 2);
            $table->decimal('security_deposit', 10, 2)->default(0.00);
            $table->unsignedTinyInteger('rent_due_day')->default(1);
            $table->decimal('late_fee_amount', 10, 2)->default(50.00);
            $table->unsignedTinyInteger('late_fee_grace_days')->default(5);
            $table->boolean('auto_renew')->default(false);
            $table->text('terms_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'end_date']);
        });

        Schema::create('lease_tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lease_id')->constrained('leases')->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained('crm_contacts')->cascadeOnDelete();
            $table->string('role', 30)->default('primary'); // primary, co_tenant, guarantor
            $table->decimal('responsibility_percent', 5, 2)->default(100.00);
            $table->timestamps();

            $table->unique(['lease_id', 'contact_id']);
        });

        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 50)->unique();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('crm_units')->nullOnDelete();
            $table->foreignId('lease_id')->nullable()->constrained('leases')->nullOnDelete();
            $table->foreignId('requested_by_contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $table->foreignId('vendor_contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('category', 40)->default('general'); // plumbing, electrical, hvac, appliance, structural, general, turnover
            $table->string('priority', 20)->default('normal'); // low, normal, high, emergency
            $table->string('status', 40)->default('new'); // new, triaged, assigned, scheduled, in_progress, awaiting_owner_approval, completed, cancelled
            $table->boolean('permission_to_enter')->default(false);
            $table->decimal('estimated_cost', 10, 2)->nullable();
            $table->decimal('actual_cost', 10, 2)->nullable();
            $table->dateTime('scheduled_for')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_orders');
        Schema::dropIfExists('lease_tenants');
        Schema::dropIfExists('leases');
        Schema::dropIfExists('rental_applications');
        Schema::dropIfExists('crm_units');
    }
};
