<?php

use App\Website\Services\OntarioMarketTrendsService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('market_trend_snapshots')) {
            Schema::create('market_trend_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->string('municipality_slug', 64)->index();
                $table->string('municipality_name', 100);
                $table->string('community_slug', 80)->default('all')->index();
                $table->string('community_name', 120)->default('All Communities');
                $table->string('property_type', 40)->default('All')->index();
                $table->string('period_month', 7)->index(); // YYYY-MM
                $table->unsignedInteger('median_rent');
                $table->unsignedInteger('median_price')->nullable();
                $table->decimal('avg_dom', 5, 1)->default(16.0);
                $table->unsignedInteger('new_listings')->default(0);
                $table->unsignedInteger('active_listings')->default(0);
                $table->unsignedInteger('leased_listings')->default(0);
                $table->decimal('gross_yield_pct', 5, 2)->nullable();
                $table->boolean('blend_live_data')->default(true);
                $table->boolean('is_published')->default(true)->index();
                $table->timestamps();

                $table->unique(
                    ['municipality_slug', 'community_slug', 'property_type', 'period_month'],
                    'mts_muni_comm_type_period_unique'
                );
            });
        }

        if (class_exists(OntarioMarketTrendsService::class) && DB::table('market_trend_snapshots')->count() === 0) {
            app(OntarioMarketTrendsService::class)->seedBaselineSnapshots();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('market_trend_snapshots');
    }
};
