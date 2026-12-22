<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 40)->default('tenant')->after('email');
            $table->string('phone', 50)->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('phone');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->index('role');
        });

        // Preserve existing administrative accounts created prior to RBAC rollout.
        DB::table('users')->update(['role' => 'super_admin']);

        Schema::create('crm_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('contact_type', 40)->default('tenant'); // owner, tenant, buyer, seller, vendor, agent, other
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('company_name', 150)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('secondary_phone', 50)->nullable();
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('postal_code', 30)->nullable();
            $table->string('country', 10)->default('CA');
            $table->string('tax_id_last4', 10)->nullable();
            $table->string('preferred_channel', 30)->default('email');
            $table->json('tags')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('source_inquiry_id')->nullable()->constrained('inquiries')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['contact_type', 'email']);
        });

        Schema::create('crm_activities', function (Blueprint $table) {
            $table->id();
            $table->nullableMorphs('subject');
            $table->foreignId('contact_id')->nullable()->constrained('crm_contacts')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('activity_type', 40)->default('note'); // note, call, email, sms, showing, system
            $table->string('summary');
            $table->text('body')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('crm_tasks', function (Blueprint $table) {
            $table->id();
            $table->nullableMorphs('taskable');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('priority', 20)->default('normal'); // low, normal, high, urgent
            $table->string('status', 30)->default('open'); // open, in_progress, completed, cancelled
            $table->dateTime('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_at']);
        });

        Schema::create('property_owners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained('crm_contacts')->cascadeOnDelete();
            $table->decimal('ownership_percentage', 5, 2)->default(100.00);
            $table->decimal('management_fee_percent', 5, 2)->default(8.00);
            $table->boolean('is_primary')->default(true);
            $table->string('payout_method', 40)->default('eft');
            $table->timestamps();

            $table->unique(['property_id', 'contact_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_owners');
        Schema::dropIfExists('crm_tasks');
        Schema::dropIfExists('crm_activities');
        Schema::dropIfExists('crm_contacts');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'phone', 'is_active', 'last_login_at']);
        });
    }
};
