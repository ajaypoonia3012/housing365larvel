<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->string('lead_type')->default('general')->after('phone'); // owner, tenant, investor, general
            $table->string('stage')->default('new')->after('status'); // dynamic stage based on lead_type
            $table->string('priority')->default('normal')->after('stage'); // low, normal, high, urgent
            $table->string('source')->default('Website Contact')->after('priority'); // Website Contact, WhatsApp Chatbot, Owners Hub, Tenants Hub, etc.
            $table->date('follow_up_date')->nullable()->after('source');
            $table->string('budget')->nullable()->after('follow_up_date');
            $table->string('city')->nullable()->after('budget');
            $table->foreignId('assigned_to')->nullable()->after('city')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropForeign(['assigned_to']);
            $table->dropColumn([
                'lead_type',
                'stage',
                'priority',
                'source',
                'follow_up_date',
                'budget',
                'city',
                'assigned_to',
            ]);
        });
    }
};
