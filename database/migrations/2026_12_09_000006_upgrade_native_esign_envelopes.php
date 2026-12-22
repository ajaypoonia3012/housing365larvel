<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm_esign_envelopes', function (Blueprint $table) {
            $table->foreignId('source_document_id')->nullable()->after('checklist_item_id')->constrained('crm_documents')->nullOnDelete();
            $table->foreignId('certificate_document_id')->nullable()->after('source_document_id')->constrained('crm_documents')->nullOnDelete();
            $table->string('signature_image_path')->nullable()->after('signature_text');
            $table->text('signed_user_agent')->nullable()->after('signed_ip');
            $table->timestamp('viewed_at')->nullable()->after('sent_at');
            $table->timestamp('declined_at')->nullable()->after('completed_at');
            $table->text('decline_reason')->nullable()->after('declined_at');
            $table->string('document_hash', 64)->nullable()->after('signature_image_path');
        });
    }

    public function down(): void
    {
        Schema::table('crm_esign_envelopes', function (Blueprint $table) {
            $table->dropForeign(['source_document_id']);
            $table->dropForeign(['certificate_document_id']);
            $table->dropColumn([
                'source_document_id',
                'certificate_document_id',
                'signature_image_path',
                'signed_user_agent',
                'viewed_at',
                'declined_at',
                'decline_reason',
                'document_hash',
            ]);
        });
    }
};
