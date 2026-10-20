<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Page;
use App\Models\Property;
use App\Models\Service;
use App\Models\CityLocation;
use App\Models\Testimonial;
use App\Models\TeamMember;
use App\Models\Faq;
use App\Models\BlogPost;
use App\Models\Inquiry;
use App\Models\Setting;

class FrontendController extends Controller
{
    public function home()
    {
        $page = Page::where('slug', 'home')->first();
        $featuredProperties = Property::where('featured', true)->take(4)->get();
        $services = Service::where('is_active', true)->orderBy('order')->take(8)->get();
        $cities = CityLocation::where('is_featured', true)->take(6)->get();
        $testimonials = Testimonial::where('is_featured', true)->orderBy('order')->take(3)->get();
        $faqs = Faq::where('is_active', true)->orderBy('order')->take(5)->get();
        $latestPosts = BlogPost::where('is_published', true)->latest('published_at')->take(3)->get();

        return view('home', compact(
            'page',
            'featuredProperties',
            'services',
            'cities',
            'testimonials',
            'faqs',
            'latestPosts'
        ));
    }

    public function about()
    {
        $page = Page::where('slug', 'about')->first();
        $team = TeamMember::orderBy('order')->get();
        $stats = [
            'properties' => Setting::get('stat_properties', '10K+'),
            'satisfaction' => Setting::get('stat_satisfaction', '98%'),
            'cities' => Setting::get('stat_cities', '50+'),
            'volume' => Setting::get('stat_volume', 'End-to-End'),
        ];

        return view('about', compact('page', 'team', 'stats'));
    }

    public function services()
    {
        $services = Service::where('is_active', true)->orderBy('order')->get();
        $faqs = Faq::where('is_active', true)->orderBy('order')->get();

        return view('services', compact('services', 'faqs'));
    }

    public function locations()
    {
        $canadaCities = CityLocation::where('country', 'CA')->orderBy('name')->get();
        $usCities = CityLocation::where('country', 'US')->orderBy('name')->get();

        return view('locations', compact('canadaCities', 'usCities'));
    }

    public function pricing()
    {
        $page = Page::where('slug', 'pricing')->first();
        $faqs = Faq::where('category', 'Pricing')->orderBy('order')->get();

        return view('pricing', compact('page', 'faqs'));
    }

    public function reviews()
    {
        $testimonials = Testimonial::orderBy('order')->latest()->paginate(9);

        return view('reviews', compact('testimonials'));
    }

    public function contact()
    {
        $page = Page::where('slug', 'contact')->first();
        return view('contact', compact('page'));
    }

    public function storeInquiry(Request $request)
    {
        // 1. Honeypot check: If the hidden honeypot field is filled, silently discard (bot detected)
        if ($request->filled('website_url_hp')) {
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => 'Message received.']);
            }
            return back()->with('success', 'Thank you! Your message has been received. Our team will contact you shortly.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'nullable|email:rfc,filter|max:255',
            'phone' => 'nullable|string|max:50',
            'service_type' => 'nullable|string|max:100',
            'lead_type' => 'nullable|string|in:owner,tenant,investor,general',
            'source' => 'nullable|string|max:100',
            'subject' => 'nullable|string|max:255',
            'budget' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'message' => 'nullable|string|max:5000',
        ]);

        // Auto-detect lead type if not explicitly supplied
        $leadType = $validated['lead_type'] ?? null;
        if (!$leadType) {
            $context = strtolower(($validated['service_type'] ?? '') . ' ' . ($validated['subject'] ?? '') . ' ' . ($validated['message'] ?? ''));
            if (str_contains($context, 'owner') || str_contains($context, 'landlord') || str_contains($context, 'management') || str_contains($context, 'valuation')) {
                $leadType = 'owner';
            } elseif (str_contains($context, 'tenant') || str_contains($context, 'rent') || str_contains($context, 'showing') || str_contains($context, 'lease') || str_contains($context, 'applicant')) {
                $leadType = 'tenant';
            } else {
                $leadType = 'general';
            }
        }

        $inquiry = Inquiry::create([
            'name' => strip_tags(trim($validated['name'])),
            'email' => !empty($validated['email']) ? filter_var(trim($validated['email']), FILTER_SANITIZE_EMAIL) : 'whatsapp@lead.housing365.ca',
            'phone' => !empty($validated['phone']) ? strip_tags(trim($validated['phone'])) : null,
            'lead_type' => $leadType,
            'service_type' => strip_tags($validated['service_type'] ?? ($leadType === 'owner' ? 'Owner Leasing & Management' : 'General Inquiry')),
            'subject' => strip_tags($validated['subject'] ?? 'Website Inquiry'),
            'message' => !empty($validated['message']) ? strip_tags(trim($validated['message'])) : 'Inquiry initiated via Housing365 WhatsApp Concierge',
            'status' => 'new',
            'stage' => 'new',
            'priority' => ($leadType === 'owner') ? 'high' : 'normal',
            'source' => strip_tags($validated['source'] ?? 'Website Contact'),
            'budget' => !empty($validated['budget']) ? strip_tags(trim($validated['budget'])) : null,
            'city' => !empty($validated['city']) ? strip_tags(trim($validated['city'])) : null,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Thank you! Your inquiry has been received.',
                'inquiry_id' => $inquiry->id,
            ]);
        }

        return back()->with('success', 'Thank you! Your message has been received. Our team will contact you shortly.');
    }

    public function serviceDetail(string $slug)
    {
        $service = \App\Services\ServiceCatalog::find($slug);
        if (!$service) {
            abort(404, 'Service not found');
        }

        $relatedServices = \App\Services\ServiceCatalog::getRelated($slug, 3);
        $faqs = $service['faqs'] ?? [];
        $heroBackdrop = \App\Services\ServiceCatalog::getHeroBackdrop($slug);

        return view('services.show', compact('service', 'relatedServices', 'faqs', 'heroBackdrop'));
    }

    public function owners()
    {
        $page = Page::where('slug', 'owners')->first();
        $services = Service::where('is_active', true)->orderBy('order')->take(6)->get();
        $testimonials = Testimonial::where('is_featured', true)->take(3)->get();
        $faqs = Faq::where('is_active', true)->take(5)->get();

        return view('owners', compact('page', 'services', 'testimonials', 'faqs'));
    }

    public function tenants()
    {
        $page = Page::where('slug', 'tenants')->first();
        $featuredProperties = Property::where('featured', true)->take(6)->get();
        $faqs = Faq::where('is_active', true)->take(5)->get();

        return view('tenants', compact('page', 'featuredProperties', 'faqs'));
    }

    public function propertyManagers()
    {
        $page = Page::where('slug', 'property-managers')->first();
        $faqs = Faq::where('is_active', true)->take(5)->get();
        return view('property-managers', compact('page', 'faqs'));
    }

    public function portalTechnology()
    {
        $page = Page::where('slug', 'portal-and-technology')->first();
        return view('portal-and-technology', compact('page'));
    }

    public function usIndex()
    {
        $states = \App\Services\LocationCatalog::getStates();
        return view('locations.us-index', compact('states'));
    }

    public function usState(string $state)
    {
        $stateData = \App\Services\LocationCatalog::getState($state);
        if (!$stateData) {
            abort(404, 'US State not found');
        }

        $cities = \App\Services\LocationCatalog::getCities($state);
        return view('locations.us-state', [
            'state' => $stateData,
            'cities' => $cities,
        ]);
    }

    public function usCity(string $state, string $city)
    {
        $cityData = \App\Services\LocationCatalog::getCity($city, $state);
        if (!$cityData) {
            abort(404, 'US City not found');
        }

        $stateData = \App\Services\LocationCatalog::getState($state);
        $cityName = $cityData['title'] ?? $city;
        $properties = Property::where('city', 'LIKE', "%{$cityName}%")->take(3)->get();

        return view('locations.us-city', [
            'state' => $stateData,
            'city' => $cityData,
            'properties' => $properties,
        ]);
    }

    public function locationDetail(string $city)
    {
        $cityRecord = CityLocation::where('slug', $city)
            ->orWhere('name', 'LIKE', $city)
            ->first();

        if ($cityRecord) {
            $properties = Property::where('city_location_id', $cityRecord->id)
                ->orWhere('city', 'LIKE', "%{$cityRecord->name}%")
                ->take(6)
                ->get();

            return view('locations.show', [
                'city' => $cityRecord,
                'properties' => $properties,
            ]);
        }

        // Fallback to LocationCatalog (US city check)
        $usCity = \App\Services\LocationCatalog::getCity($city);
        if ($usCity) {
            $stateData = \App\Services\LocationCatalog::getState($usCity['stateSlug'] ?? '');
            $cityName = $usCity['title'] ?? $city;
            $properties = Property::where('city', 'LIKE', "%{$cityName}%")->take(3)->get();

            return view('locations.us-city', [
                'state' => $stateData,
                'city' => $usCity,
                'properties' => $properties,
            ]);
        }

        abort(404, 'City location not found');
    }
}

