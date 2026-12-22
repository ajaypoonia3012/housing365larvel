<?php

namespace Database\Seeders;

use App\Website\Services\OntarioMarketTrendsService;
use Illuminate\Database\Seeder;

class OntarioMarketTrendsSeeder extends Seeder
{
    public function run(): void
    {
        app(OntarioMarketTrendsService::class)->seedBaselineSnapshots();
    }
}
