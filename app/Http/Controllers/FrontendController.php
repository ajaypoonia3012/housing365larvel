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
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'service_type' => 'nullable|string|max:100',
            'subject' => 'nullable|string|max:255',
            'message' => 'required|string',
        ]);

        Inquiry::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'service_type' => $validated['service_type'] ?? 'General',
            'subject' => $validated['subject'] ?? 'Website Inquiry',
            'message' => $validated['message'],
            'status' => 'new',
        ]);

        return back()->with('success', 'Thank you! Your message has been received. Our team will contact you shortly.');
    }
}
