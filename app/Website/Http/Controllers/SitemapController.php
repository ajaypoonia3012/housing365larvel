<?php

namespace App\Website\Http\Controllers;

use App\Cms\Models\BlogPost;
use App\Cms\Models\CityLocation;
use App\Cms\Models\JobPosting;
use App\Cms\Models\Service;
use App\Core\Http\Controllers\Controller;
use App\Core\Models\Property;
use App\Website\Services\LocationCatalog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $catalog = $this->collectCatalogData();
        $urls = [];

        foreach ($catalog['staticPages'] as $page) {
            $urls[] = [
                'loc' => $page['loc'],
                'priority' => $page['priority'],
                'changefreq' => $page['changefreq'],
            ];
        }

        foreach ($catalog['services'] as $service) {
            $urls[] = [
                'loc' => route('services.show', $service->slug),
                'lastmod' => $service->updated_at ? $service->updated_at->toAtomString() : null,
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        }

        foreach ($catalog['cities'] as $city) {
            $slug = ! empty($city->slug) ? $city->slug : $city->name;
            $urls[] = [
                'loc' => route('locations.show', $slug),
                'lastmod' => $city->updated_at ? $city->updated_at->toAtomString() : null,
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        }

        foreach ($catalog['properties'] as $property) {
            $urls[] = [
                'loc' => route('properties.show', $property->slug),
                'lastmod' => $property->updated_at ? $property->updated_at->toAtomString() : null,
                'priority' => '0.8',
                'changefreq' => 'weekly',
            ];
        }

        foreach ($catalog['posts'] as $post) {
            $urls[] = [
                'loc' => route('blog.show', $post->slug),
                'lastmod' => $post->updated_at ? $post->updated_at->toAtomString() : null,
                'priority' => '0.6',
                'changefreq' => 'monthly',
            ];
        }

        foreach ($catalog['jobs'] as $job) {
            $urls[] = [
                'loc' => route('careers.show', $job->slug),
                'lastmod' => $job->updated_at ? $job->updated_at->toAtomString() : null,
                'priority' => '0.6',
                'changefreq' => 'weekly',
            ];
        }

        foreach ($catalog['usStates'] as $state) {
            if (empty($state['slug'])) {
                continue;
            }
            $urls[] = [
                'loc' => route('us.state', $state['slug']),
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        }

        foreach ($catalog['usCities'] as $usCity) {
            if (empty($usCity['stateSlug']) || empty($usCity['slug'])) {
                continue;
            }
            $urls[] = [
                'loc' => route('us.city', ['state' => $usCity['stateSlug'], 'city' => $usCity['slug']]),
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($urls as $item) {
            $xml .= '  <url>' . "\n";
            $xml .= '    <loc>' . htmlspecialchars($item['loc'], ENT_XML1, 'UTF-8') . '</loc>' . "\n";
            if (! empty($item['lastmod'])) {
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

    public function html(): View
    {
        $catalog = $this->collectCatalogData();

        return view('sitemap', [
            'staticPages' => $catalog['staticPages'],
            'services' => $catalog['services'],
            'cities' => $catalog['cities'],
            'usStates' => $catalog['usStates'],
            'usCities' => $catalog['usCities'],
            'properties' => $catalog['properties'],
            'posts' => $catalog['posts'],
            'jobs' => $catalog['jobs'],
        ]);
    }

    public function robots(Request $request): Response
    {
        $host = strtolower((string) $request->getHost());
        $websiteDomain = strtolower(trim((string) config('domains.website')));
        $privateDomains = array_filter([
            strtolower(trim((string) config('domains.crm'))),
            strtolower(trim((string) config('domains.portal'))),
            strtolower(trim((string) config('domains.cms'))),
        ], fn (string $domain): bool => $domain !== '' && $domain !== $websiteDomain);

        if ($host !== '' && in_array($host, $privateDomains, true)) {
            return response("User-agent: *\nDisallow: /\n", 200, [
                'Content-Type' => 'text/plain; charset=utf-8',
            ]);
        }

        $sitemapUrl = $websiteDomain !== ''
            ? ($request->isSecure() || str_starts_with((string) config('app.url'), 'https://') ? 'https' : $request->getScheme())
                . '://' . $websiteDomain . '/sitemap.xml'
            : url('/sitemap.xml');

        $lines = [
            'User-agent: *',
            'Disallow: /admin/',
            'Disallow: /crm/',
            'Disallow: /portal/',
            'Disallow: /property-discovery/',
            '',
            "Sitemap: {$sitemapUrl}",
        ];

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    /**
     * Collect all public sitemap entities consistently for both /sitemap.xml and /sitemap.
     *
     * @return array{
     *     staticPages: list<array{label: string, loc: string, priority: string, changefreq: string}>,
     *     services: Collection<int, Service>,
     *     cities: Collection<int, CityLocation>,
     *     usStates: array<int, array<string, mixed>>,
     *     usCities: array<int, array<string, mixed>>,
     *     properties: Collection<int, Property>,
     *     posts: Collection<int, BlogPost>,
     *     jobs: Collection<int, JobPosting>
     * }
     */
    protected function collectCatalogData(): array
    {
        $staticPages = [
            ['label' => 'Home', 'loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['label' => 'Browse Properties', 'loc' => route('properties.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['label' => 'Interactive Rental Map', 'loc' => route('properties.map'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['label' => 'Ontario & GTA Market Trends', 'loc' => route('market-trends.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['label' => 'Services', 'loc' => route('services'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['label' => 'Pricing Guide', 'loc' => route('pricing'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['label' => 'Locations', 'loc' => route('locations'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['label' => 'Owner Hub', 'loc' => route('owners'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['label' => 'Tenant Hub', 'loc' => route('tenants'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['label' => 'Property Managers', 'loc' => route('property-managers'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['label' => 'Portal & Technology', 'loc' => route('portal-and-technology'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['label' => 'Client Reviews', 'loc' => route('reviews'), 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['label' => 'About Housing365', 'loc' => route('about'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['label' => 'Careers', 'loc' => route('careers.index'), 'priority' => '0.6', 'changefreq' => 'weekly'],
            ['label' => 'Blog & Guides', 'loc' => route('blog.index'), 'priority' => '0.7', 'changefreq' => 'daily'],
            ['label' => 'Contact Us', 'loc' => route('contact'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['label' => 'U.S. Markets', 'loc' => route('us.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
        ];

        $services = Service::where('is_active', true)->orderBy('order')->get(['title', 'slug', 'updated_at']);
        $cities = CityLocation::where('is_featured', true)->orderBy('name')->get(['slug', 'name', 'updated_at']);

        $propertyQuery = Property::where('status', 'Available');
        if (Schema::hasColumn('properties', 'details')) {
            $propertyQuery->where(function ($q) {
                $q->whereNull('details->show_on_website')
                    ->orWhere('details->show_on_website', true)
                    ->orWhere('details->show_on_website', '1')
                    ->orWhere('details->show_on_website', 1);
            });
        }
        $properties = $propertyQuery->latest()->take(500)->get(['title', 'slug', 'city', 'updated_at']);

        $posts = BlogPost::where('is_published', true)->latest('published_at')->take(100)->get(['title', 'slug', 'updated_at']);
        $jobs = JobPosting::published()->latest('published_at')->take(100)->get(['title', 'slug', 'location', 'updated_at']);
        $usStates = LocationCatalog::getStates();
        $usCities = LocationCatalog::getCities();

        return [
            'staticPages' => $staticPages,
            'services' => $services,
            'cities' => $cities,
            'usStates' => $usStates,
            'usCities' => $usCities,
            'properties' => $properties,
            'posts' => $posts,
            'jobs' => $jobs,
        ];
    }
}
