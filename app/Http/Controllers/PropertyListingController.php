<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Property;
use App\Models\CityLocation;
use Illuminate\Support\Facades\Schema;

class PropertyListingController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->buildFilteredQuery($request);
        $selectColumns = $this->getPublicSelectColumns();

        $allProperties = (clone $query)->get($selectColumns);
        $properties = $query->latest()->paginate(9)->withQueryString();
        $cities = CityLocation::orderBy('name')->pluck('name');
        $types = ['Apartment', 'Condo', 'House', 'Loft', 'Penthouse', 'Townhouse', 'Suite', 'Multiplex'];

        return view('properties.index', compact('properties', 'allProperties', 'cities', 'types'));
    }

    public function map(Request $request)
    {
        $query = $this->buildFilteredQuery($request);
        $selectColumns = $this->getPublicSelectColumns();

        if ($request->filled('q')) {
            $term = '%' . trim((string) $request->q) . '%';
            $query->where(function ($sub) use ($term) {
                $sub->where('title', 'LIKE', $term)
                    ->orWhere('address', 'LIKE', $term)
                    ->orWhere('city', 'LIKE', $term)
                    ->orWhere('state', 'LIKE', $term)
                    ->orWhere('postal_code', 'LIKE', $term);
            });
        }

        $properties = $query->latest()->get($selectColumns);
        $cities = CityLocation::orderBy('name')->pluck('name');
        $types = ['Apartment', 'Condo', 'House', 'Loft', 'Penthouse', 'Townhouse', 'Suite', 'Multiplex'];

        $mapProperties = $properties->map(function (Property $prop) {
            return [
                'id' => $prop->id,
                'title' => $prop->title,
                'slug' => $prop->slug,
                'address' => $prop->address,
                'city' => $prop->city,
                'state' => $prop->state,
                'postal_code' => $prop->postal_code,
                'price' => (float) $prop->price,
                'price_frequency' => $prop->price_frequency ?? 'month',
                'bedrooms' => (int) $prop->bedrooms,
                'bathrooms' => (float) $prop->bathrooms,
                'sqft' => $prop->sqft,
                'property_type' => $prop->property_type,
                'featured' => (bool) $prop->featured,
                'latitude' => $prop->latitude,
                'longitude' => $prop->longitude,
                'primary_image_url' => $prop->primary_image_url,
                'photo_count' => count($prop->all_public_images ?? []),
                'amenities' => (array) ($prop->amenities ?? []),
                'furnished' => $prop->details['furnished'] ?? null,
                'parking_spaces' => (int) ($prop->details['parking_spaces'] ?? 0),
                'utilities_included' => (bool) (($prop->details['heat_included'] ?? false) || ($prop->details['water_included'] ?? false) || ($prop->details['electricity_included'] ?? false)),
                'incentives' => $prop->details['incentives'] ?? null,
                'virtual_tour_url' => $prop->details['virtual_tour_url'] ?? null,
                'created_ts' => $prop->created_at ? $prop->created_at->timestamp : 0,
                'url' => route('properties.show', $prop->slug),
            ];
        })->values();

        return view('properties.map', compact('properties', 'mapProperties', 'cities', 'types'));
    }

    protected function buildFilteredQuery(Request $request)
    {
        $query = Property::query();

        // Enforce website visibility (exclude unpublished records)
        if (Schema::hasColumn('properties', 'details')) {
            $query->where(function ($q) {
                $q->whereNull('details->show_on_website')
                  ->orWhere('details->show_on_website', true)
                  ->orWhere('details->show_on_website', '1')
                  ->orWhere('details->show_on_website', 1);
            });
        }

        if ($request->filled('city')) {
            $query->where('city', $request->city);
        }

        if ($request->filled('property_type')) {
            $query->where('property_type', $request->property_type);
        }

        if ($request->filled('bedrooms')) {
            $query->where('bedrooms', '>=', (int) $request->bedrooms);
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float) $request->max_price);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', 'Available');
        }

        return $query;
    }

    /**
     * @return array<int, string>
     */
    protected function getPublicSelectColumns(): array
    {
        $selectColumns = [
            'id', 'title', 'slug', 'price', 'price_frequency', 'bedrooms', 'bathrooms',
            'sqft', 'address', 'city', 'state', 'postal_code', 'image', 'property_type',
            'featured', 'status', 'description', 'created_at',
        ];

        if (Schema::hasColumn('properties', 'gallery')) {
            $selectColumns[] = 'gallery';
        }
        if (Schema::hasColumn('properties', 'amenities')) {
            $selectColumns[] = 'amenities';
        }
        if (Schema::hasColumn('properties', 'details')) {
            $selectColumns[] = 'details';
        }
        if (Schema::hasColumn('properties', 'latitude')) {
            $selectColumns[] = 'latitude';
        }
        if (Schema::hasColumn('properties', 'longitude')) {
            $selectColumns[] = 'longitude';
        }

        return $selectColumns;
    }

    public function show(string $slug)
    {
        $query = Property::where('slug', $slug);

        if (Schema::hasColumn('properties', 'details')) {
            $query->where(function ($q) {
                $q->whereNull('details->show_on_website')
                  ->orWhere('details->show_on_website', true)
                  ->orWhere('details->show_on_website', '1')
                  ->orWhere('details->show_on_website', 1);
            });
        }

        $property = $query->firstOrFail();

        $similarQuery = Property::where('city', $property->city)
            ->where('id', '!=', $property->id);

        if (Schema::hasColumn('properties', 'details')) {
            $similarQuery->where(function ($q) {
                $q->whereNull('details->show_on_website')
                  ->orWhere('details->show_on_website', true)
                  ->orWhere('details->show_on_website', '1')
                  ->orWhere('details->show_on_website', 1);
            });
        }

        $similarProperties = $similarQuery->take(3)->get();

        return view('properties.show', compact('property', 'similarProperties'));
    }
}
