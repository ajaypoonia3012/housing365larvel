<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm_esign_envelopes', function (Blueprint $table) {
            $table->string('email_subject')->nullable()->after('signing_mode');
            $table->text('email_message')->nullable()->after('email_subject');
        });

        Schema::table('crm_esign_fields', function (Blueprint $table) {
            $table->boolean('is_prefilled')->default(false)->after('is_required');
            $table->unsignedTinyInteger('font_size')->default(11)->after('is_prefilled');
        });
    }

    public function down(): void
    {
        Schema::table('crm_esign_fields', function (Blueprint $table) {
            $table->dropColumn(['is_prefilled', 'font_size']);
        });

        Schema::table('crm_esign_envelopes', function (Blueprint $table) {
            $table->dropColumn(['email_subject', 'email_message']);
        });
    }
};
