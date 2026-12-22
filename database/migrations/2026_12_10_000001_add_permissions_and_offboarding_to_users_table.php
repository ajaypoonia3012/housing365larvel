<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('permissions')->nullable()->after('role');
            $table->timestamp('invited_at')->nullable()->after('last_login_at');
            $table->timestamp('deactivated_at')->nullable()->after('invited_at');
            $table->foreignId('deactivated_by_user_id')
                ->nullable()
                ->after('deactivated_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deactivated_by_user_id');
            $table->dropColumn(['permissions', 'invited_at', 'deactivated_at']);
        });
    }
};
