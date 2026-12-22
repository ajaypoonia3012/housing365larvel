<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_postings', function (Blueprint $table): void {
            $table->boolean('auto_post_linkedin')->default(true)->after('is_featured');
            $table->string('linkedin_status')->default('pending')->after('auto_post_linkedin')->index();
            $table->string('linkedin_post_urn')->nullable()->after('linkedin_status');
            $table->text('linkedin_caption')->nullable()->after('linkedin_post_urn');
            $table->dateTime('linkedin_posted_at')->nullable()->after('linkedin_caption');
            $table->text('linkedin_error')->nullable()->after('linkedin_posted_at');
        });
    }

    public function down(): void
    {
        Schema::table('job_postings', function (Blueprint $table): void {
            $table->dropColumn([
                'auto_post_linkedin',
                'linkedin_status',
                'linkedin_post_urn',
                'linkedin_caption',
                'linkedin_posted_at',
                'linkedin_error',
            ]);
        });
    }
};
