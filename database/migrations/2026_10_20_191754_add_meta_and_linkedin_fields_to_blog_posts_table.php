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
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->string('meta_description', 255)->nullable()->after('slug');
            $table->longText('body')->nullable()->after('content');
            $table->json('tags')->nullable()->after('body');
            $table->text('linkedin_caption')->nullable()->after('tags');
            $table->string('linkedin_post_id')->nullable()->after('linkedin_caption');
            $table->timestamp('linkedin_posted_at')->nullable()->after('linkedin_post_id');
            $table->string('linkedin_status')->default('draft')->after('linkedin_posted_at');
            $table->text('linkedin_error')->nullable()->after('linkedin_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropColumn([
                'meta_description',
                'body',
                'tags',
                'linkedin_caption',
                'linkedin_post_id',
                'linkedin_posted_at',
                'linkedin_status',
                'linkedin_error',
            ]);
        });
    }
};
