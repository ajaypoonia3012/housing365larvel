<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\CityLocation;
use App\Models\Property;
use App\Models\Service;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [];

        // 1. Core High-Priority Pages
        $staticPages = [
            ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('properties.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('properties.map'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('services'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('pricing'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('locations'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('owners'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('tenants'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('property-managers'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('portal-and-technology'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('reviews'), 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => route('about'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('careers.index'), 'priority' => '0.6', 'changefreq' => 'weekly'],
            ['loc' => route('blog.index'), 'priority' => '0.7', 'changefreq' => 'daily'],
            ['loc' => route('contact'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('us.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
        ];

        foreach ($staticPages as $page) {
            $urls[] = $page;
        }

        // 2. Active Services
        $services = Service::where('is_active', true)->get(['slug', 'updated_at']);
        foreach ($services as $service) {
            $urls[] = [
                'loc' => route('services.show', $service->slug),
                'lastmod' => $service->updated_at ? $service->updated_at->toAtomString() : null,
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        }

        // 3. Featured City Locations
        $cities = CityLocation::where('is_featured', true)->get(['slug', 'name', 'updated_at']);
        foreach ($cities as $city) {
            $slug = !empty($city->slug) ? $city->slug : $city->name;
            $urls[] = [
                'loc' => route('locations.show', $slug),
                'lastmod' => $city->updated_at ? $city->updated_at->toAtomString() : null,
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        }

        // 4. Public Property Listings
        $propertyQuery = Property::where('status', 'Available');
        if (Schema::hasColumn('properties', 'details')) {
            $propertyQuery->where(function ($q) {
                $q->whereNull('details->show_on_website')
                  ->orWhere('details->show_on_website', true)
                  ->orWhere('details->show_on_website', '1')
                  ->orWhere('details->show_on_website', 1);
            });
        }
        $properties = $propertyQuery->latest()->take(500)->get(['slug', 'updated_at']);
        foreach ($properties as $property) {
            $urls[] = [
                'loc' => route('properties.show', $property->slug),
                'lastmod' => $property->updated_at ? $property->updated_at->toAtomString() : null,
                'priority' => '0.8',
                'changefreq' => 'weekly',
            ];
        }

        // 5. Published Blog Posts
        $posts = BlogPost::where('is_published', true)->latest('published_at')->take(100)->get(['slug', 'updated_at']);
        foreach ($posts as $post) {
            $urls[] = [
                'loc' => route('blog.show', $post->slug),
                'lastmod' => $post->updated_at ? $post->updated_at->toAtomString() : null,
                'priority' => '0.6',
                'changefreq' => 'monthly',
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($urls as $item) {
            $xml .= '  <url>' . "\n";
            $xml .= '    <loc>' . htmlspecialchars($item['loc'], ENT_XML1, 'UTF-8') . '</loc>' . "\n";
            if (!empty($item['lastmod'])) {
                $xml .= '    <lastmod>' . htmlspecialchars($item['lastmod'], ENT_XML1, 'UTF-8') . '</lastmod>' . "\n";
            }
            $xml .= '    <changefreq>' . htmlspecialchars($item['changefreq'], ENT_XML1, 'UTF-8') . '</changefreq>' . "\n";
            $xml .= '    <priority>' . htmlspecialchars($item['priority'], ENT_XML1, 'UTF-8') . '</priority>' . "\n";
            $xml .= '  </url>' . "\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
