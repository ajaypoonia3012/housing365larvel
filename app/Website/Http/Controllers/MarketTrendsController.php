<?php

namespace App\Website\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Core\Support\SqlSafe;
use App\Website\Services\OntarioMarketTrendsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketTrendsController extends Controller
{
    public function index(Request $request, OntarioMarketTrendsService $service): View
    {
        $report = $service->getTrendsReport(
            municipality: SqlSafe::stringInput($request->query('municipality'), 64) ?? 'toronto',
            community: SqlSafe::stringInput($request->query('community'), 80) ?? 'all',
            propertyType: SqlSafe::stringInput($request->query('property_type'), 40) ?? 'All',
            range: SqlSafe::stringInput($request->query('range'), 10) ?? '1y',
        );

        return view('market-trends', compact('report'));
    }

    public function data(Request $request, OntarioMarketTrendsService $service): JsonResponse
    {
        $report = $service->getTrendsReport(
            municipality: SqlSafe::stringInput($request->query('municipality'), 64) ?? 'toronto',
            community: SqlSafe::stringInput($request->query('community'), 80) ?? 'all',
            propertyType: SqlSafe::stringInput($request->query('property_type'), 40) ?? 'All',
            range: SqlSafe::stringInput($request->query('range'), 10) ?? '1y',
        );

        // Strip full Eloquent Property models from lightweight JSON payload, keep summary fields
        $report['matching_properties'] = collect($report['matching_properties'] ?? [])
            ->map(fn ($p): array => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'city' => $p->city,
                'state' => $p->state,
                'price' => (float) $p->price,
                'bedrooms' => (int) $p->bedrooms,
                'bathrooms' => (float) $p->bathrooms,
                'property_type' => $p->property_type,
                'primary_image_url' => $p->primary_image_url,
                'url' => route('properties.show', $p->slug),
                'apply_url' => route('properties.apply', $p->slug),
            ])
            ->values()
            ->all();

        return response()->json($report);
    }
}
