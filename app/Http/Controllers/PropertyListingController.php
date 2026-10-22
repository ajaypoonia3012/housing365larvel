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
            $query->where('bedrooms', '>=', (int)$request->bedrooms);
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float)$request->max_price);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', 'Available');
        }

        $selectColumns = [
            'id', 'title', 'slug', 'price', 'bedrooms', 'bathrooms',
            'sqft', 'address', 'city', 'state', 'image', 'property_type',
            'featured', 'status', 'description'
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

        $allProperties = (clone $query)->get($selectColumns);
        $properties = $query->latest()->paginate(9)->withQueryString();
        $cities = CityLocation::orderBy('name')->pluck('name');
        $types = ['Apartment', 'Condo', 'House', 'Loft', 'Penthouse', 'Townhouse'];

        return view('properties.index', compact('properties', 'allProperties', 'cities', 'types'));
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
