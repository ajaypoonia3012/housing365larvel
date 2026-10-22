<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for the isolated CREA DDF® integration module.
     * These tables are completely independent of existing Housing365 rental tables.
     */
    public function up(): void
    {
        // 1. DDF Properties (Separate from existing Housing365 rental properties)
        Schema::create('ddf_properties', function (Blueprint $table) {
            $table->id();
            $table->string('listing_key')->unique();
            $table->string('listing_id')->nullable()->index();
            $table->string('standard_status')->default('Active')->index();
            $table->timestamp('listing_contract_date')->nullable();
            $table->timestamp('modification_timestamp')->nullable()->index();
            $table->decimal('price', 12, 2)->nullable()->index();
            $table->string('property_type')->nullable()->index();
            $table->string('property_sub_type')->nullable();
            $table->integer('bedrooms_total')->nullable()->index();
            $table->decimal('bathrooms_total_integer', 4, 1)->nullable();
            $table->decimal('living_area', 10, 2)->nullable();
            $table->string('street_number')->nullable();
            $table->string('street_name')->nullable();
            $table->string('city')->nullable()->index();
            $table->string('province_or_state')->nullable()->index();
            $table->string('postal_code')->nullable();
            $table->string('country')->default('CA');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->longText('public_remarks')->nullable();
            $table->string('list_agent_key')->nullable()->index();
            $table->string('list_agent_name')->nullable();
            $table->string('list_office_key')->nullable()->index();
            $table->string('list_office_name')->nullable();
            $table->string('source')->default('CREA_DDF');
            $table->string('source_system_name')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->json('publication_blocked_reasons')->nullable();
            $table->json('raw_data')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        // 2. DDF Media (Listing photos and documents)
        Schema::create('ddf_media', function (Blueprint $table) {
            $table->id();
            $table->string('media_key')->nullable()->index();
            $table->string('listing_key')->index();
            $table->text('media_url');
            $table->string('media_category')->default('Photo');
            $table->integer('order')->default(0);
            $table->boolean('is_preferred')->default(false);
            $table->timestamp('modification_timestamp')->nullable();
            $table->timestamps();
        });

        // 3. DDF Members (Listing Agents)
        Schema::create('ddf_members', function (Blueprint $table) {
            $table->id();
            $table->string('member_key')->unique();
            $table->string('full_name');
            $table->string('office_key')->nullable()->index();
            $table->string('office_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->json('raw_data')->nullable();
            $table->timestamps();
        });

        // 4. DDF Offices (Listing Brokerages)
        Schema::create('ddf_offices', function (Blueprint $table) {
            $table->id();
            $table->string('office_key')->unique();
            $table->string('office_name');
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->json('raw_data')->nullable();
            $table->timestamps();
        });

        // 5. DDF Synchronization Runs (Auditing & Batch Tracking)
        Schema::create('ddf_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->string('operation_type')->index(); // initial_import, incremental_sync, reconciliation
            $table->string('status')->index(); // running, completed, failed
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->integer('records_processed')->default(0);
            $table->integer('records_created')->default(0);
            $table->integer('records_updated')->default(0);
            $table->integer('records_removed')->default(0);
            $table->text('error_message')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        // 6. DDF Synchronization States (Replication Watermark & Token)
        Schema::create('ddf_sync_states', function (Blueprint $table) {
            $table->id();
            $table->string('feed_name')->unique();
            $table->timestamp('last_replication_timestamp')->nullable();
            $table->text('continuation_token')->nullable();
            $table->timestamp('last_reconciled_at')->nullable();
            $table->string('status')->default('idle');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        // 7. DDF Leads (Sanitized audit, no unnecessary PII)
        Schema::create('ddf_leads', function (Blueprint $table) {
            $table->id();
            $table->string('listing_key')->index();
            $table->string('status')->default('disabled'); // disabled, simulated, pending, sent, failed
            $table->string('brokerage_name')->nullable();
            $table->boolean('consent_given')->default(true);
            $table->string('consent_version')->default('v1.0');
            $table->json('response_metadata')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        // 8. DDF Analytics Events (CREA compliance events)
        Schema::create('ddf_analytics_events', function (Blueprint $table) {
            $table->id();
            $table->string('listing_key')->index();
            $table->string('event_type')->index(); // view, outbound_click, lead
            $table->string('status')->default('disabled'); // disabled, pending, sent, failed
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ddf_analytics_events');
        Schema::dropIfExists('ddf_leads');
        Schema::dropIfExists('ddf_sync_states');
        Schema::dropIfExists('ddf_sync_runs');
        Schema::dropIfExists('ddf_offices');
        Schema::dropIfExists('ddf_members');
        Schema::dropIfExists('ddf_media');
        Schema::dropIfExists('ddf_properties');
    }
};
