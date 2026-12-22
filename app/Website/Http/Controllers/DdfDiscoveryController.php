<?php

namespace App\Website\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Website\Ddf\Models\DdfProperty;
use App\Website\Ddf\Services\DdfAnalyticsService;
use App\Website\Ddf\Services\DdfLeadService;
use App\Website\Ddf\Services\DdfReadinessService;
use App\Core\Support\SqlSafe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class DdfDiscoveryController extends Controller
{
    public function __construct(
        protected DdfReadinessService $readinessService,
        protected DdfLeadService $leadService,
        protected DdfAnalyticsService $analyticsService
    ) {}

    /**
     * Display searchable DDF listings directory.
     * Fully disabled in pre-approval mode.
     */
    public function index(Request $request)
    {
        if (!$this->readinessService->isPublicationAllowed()) {
            return response()->view('ddf.disabled', [
                'readinessReport' => $this->readinessService->getReadinessReport(),
            ], 200);
        }

        $query = DdfProperty::published()->with(['media']);

        if (($city = SqlSafe::stringInput($request->query('city'), 100)) !== null) {
            $query->where('city', $city);
        }

        if (($propertyType = SqlSafe::stringInput($request->query('property_type'), 80)) !== null) {
            $query->where('property_type', $propertyType);
        }

        $bedrooms = $request->query('bedrooms');
        if (is_scalar($bedrooms) && is_numeric($bedrooms) && (int) $bedrooms >= 0) {
            $query->where('bedrooms_total', '>=', (int) $bedrooms);
        }

        $minPrice = $request->query('min_price');
        if (is_scalar($minPrice) && is_numeric($minPrice) && (float) $minPrice >= 0) {
            $query->where('price', '>=', (float) $minPrice);
        }

        $maxPrice = $request->query('max_price');
        if (is_scalar($maxPrice) && is_numeric($maxPrice) && (float) $maxPrice >= 0) {
            $query->where('price', '<=', (float) $maxPrice);
        }

        // Strict allowlisted sorting
        $sort = SqlSafe::stringInput($request->query('sort'), 30) ?? 'newest';
        match ($sort) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'beds_desc' => $query->orderBy('bedrooms_total', 'desc'),
            default => $query->latest('modification_timestamp'),
        };

        $properties = $query->paginate(12)->withQueryString();
        $cities = DdfProperty::published()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city');
        $types = ['Residential', 'Condo / Apartment', 'Townhouse', 'Commercial'];
        $attribution = Config::get('ddf.attribution', []);

        return view('ddf.index', compact('properties', 'cities', 'types', 'attribution'));
    }

    /**
     * Display individual DDF listing details.
     */
    public function show(Request $request, string $listingKey)
    {
        if (!$this->readinessService->isPublicationAllowed()) {
            return response()->view('ddf.disabled', [
                'readinessReport' => $this->readinessService->getReadinessReport(),
            ], 200);
        }

        $property = DdfProperty::published()
            ->where('listing_key', $listingKey)
            ->with(['media', 'member', 'office'])
            ->firstOrFail();

        // Record compliance analytics event
        $this->analyticsService->recordListingView($listingKey, [
            'referrer' => $request->header('referer'),
            'user_agent' => $request->userAgent(),
        ]);

        $similarProperties = DdfProperty::published()
            ->where('city', $property->city)
            ->where('id', '!=', $property->id)
            ->take(3)
            ->get();

        $attribution = Config::get('ddf.attribution', []);

        return view('ddf.show', compact('property', 'similarProperties', 'attribution'));
    }

    /**
     * Submit an inquiry for a DDF listing.
     */
    public function inquire(Request $request, string $listingKey)
    {
        if (!$this->readinessService->isPublicationAllowed()) {
            abort(403, 'Listing inquiry submission is not currently available.');
        }

        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'phone' => 'nullable|string|max:30',
            'message' => 'required|string|max:2000',
            'consent' => 'required|accepted',
        ]);

        try {
            $this->leadService->submitLead(array_merge($request->only([
                'name', 'email', 'phone', 'message', 'consent'
            ]), [
                'listing_key' => $listingKey,
            ]));

            $this->analyticsService->recordLeadEvent($listingKey);

            return back()->with('success', 'Your inquiry has been registered. You will be connected directly with the listing brokerage.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
