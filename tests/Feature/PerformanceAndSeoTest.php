<?php

namespace Tests\Feature;

use App\Cms\Models\JobPosting;
use App\Website\Services\LocationCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerformanceAndSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_loads_compiled_vite_assets_without_runtime_tailwind_cdn(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Runtime Tailwind CDN compiler must NEVER be present
        $this->assertStringNotContainsString('cdn.tailwindcss.com', $content, 'Runtime Tailwind CDN should be removed in favor of Vite build');

        // 2. Vite compiled asset link must be present
        $this->assertStringContainsString('assets/app-', $content, 'Vite compiled assets should be injected into HTML');

        // 3. SEO Canonical link must be present
        $this->assertStringContainsString('<link rel="canonical"', $content, 'Canonical link tag must be present in master layout');

        // 4. Open Graph meta tags must be present
        $this->assertStringContainsString('<meta property="og:title"', $content);
        $this->assertStringContainsString('<meta property="og:description"', $content);
        $this->assertStringContainsString('<meta property="og:type"', $content);
        $this->assertStringContainsString('<meta property="og:url"', $content);
        $this->assertStringContainsString('<meta name="twitter:card"', $content);
    }

    public function test_homepage_hero_image_has_high_fetch_priority_and_responsive_srcset(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $content = $response->getContent();

        // Hero image has fetchpriority="high" and responsive srcset
        $this->assertStringContainsString('fetchpriority="high"', $content);
        $this->assertStringContainsString('srcset=', $content);
        $this->assertStringContainsString('sizes=', $content);
    }

    public function test_sitemap_xml_returns_valid_xml_with_public_urls_and_no_private_leaks(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $this->assertStringContainsString('application/xml', $response->headers->get('Content-Type'));

        $content = $response->getContent();

        // Check XML validity
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', trim($content));
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $content);

        // Core routes present
        $this->assertStringContainsString('<loc>' . htmlspecialchars(url('/'), ENT_XML1, 'UTF-8') . '</loc>', $content);
        $this->assertStringContainsString('<loc>' . htmlspecialchars(route('properties.index'), ENT_XML1, 'UTF-8') . '</loc>', $content);
        $this->assertStringContainsString('<loc>' . htmlspecialchars(route('services'), ENT_XML1, 'UTF-8') . '</loc>', $content);
        $this->assertStringContainsString('<loc>' . htmlspecialchars(route('locations'), ENT_XML1, 'UTF-8') . '</loc>', $content);

        // US programmatic SEO state and city routes included
        $firstState = LocationCatalog::getStates()[0] ?? null;
        if ($firstState && ! empty($firstState['slug'])) {
            $this->assertStringContainsString('<loc>' . htmlspecialchars(route('us.state', $firstState['slug']), ENT_XML1, 'UTF-8') . '</loc>', $content);
        }
        $firstCity = LocationCatalog::getCities()[0] ?? null;
        if ($firstCity && ! empty($firstCity['stateSlug']) && ! empty($firstCity['slug'])) {
            $this->assertStringContainsString('<loc>' . htmlspecialchars(route('us.city', ['state' => $firstCity['stateSlug'], 'city' => $firstCity['slug']]), ENT_XML1, 'UTF-8') . '</loc>', $content);
        }

        // Gated/Admin interfaces must NOT be indexed
        $this->assertStringNotContainsString('/admin', $content);
        $this->assertStringNotContainsString('/property-discovery', $content);
    }

    public function test_sitemap_xml_includes_only_published_non_expired_career_vacancies(): void
    {
        JobPosting::create([
            'title' => 'Senior Leasing Specialist',
            'slug' => 'senior-leasing-specialist',
            'department' => 'Leasing & Property Management',
            'location' => 'Toronto, ON',
            'employment_type' => 'Full-Time',
            'summary' => 'Open role.',
            'description' => 'Open role details.',
            'is_published' => true,
            'deadline_at' => now()->addWeeks(2),
        ]);

        JobPosting::create([
            'title' => 'Draft Hidden Role',
            'slug' => 'draft-hidden-role',
            'department' => 'Operations',
            'location' => 'Toronto, ON',
            'employment_type' => 'Full-Time',
            'summary' => 'Draft role.',
            'description' => 'Draft role details.',
            'is_published' => false,
        ]);

        JobPosting::create([
            'title' => 'Expired Closed Role',
            'slug' => 'expired-closed-role',
            'department' => 'Operations',
            'location' => 'Toronto, ON',
            'employment_type' => 'Full-Time',
            'summary' => 'Expired role.',
            'description' => 'Expired role details.',
            'is_published' => true,
            'deadline_at' => now()->subDay(),
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertStringContainsString('<loc>' . htmlspecialchars(route('careers.show', 'senior-leasing-specialist'), ENT_XML1, 'UTF-8') . '</loc>', $content);
        $this->assertStringNotContainsString('draft-hidden-role', $content);
        $this->assertStringNotContainsString('expired-closed-role', $content);
    }

    public function test_html_sitemap_page_renders_public_navigation_without_private_leaks(): void
    {
        JobPosting::create([
            'title' => 'Leasing Operations Lead',
            'slug' => 'leasing-operations-lead',
            'department' => 'Leasing & Property Management',
            'location' => 'Toronto, ON',
            'employment_type' => 'Full-Time',
            'summary' => 'Open role.',
            'description' => 'Open role details.',
            'is_published' => true,
        ]);

        $response = $this->get('/sitemap');

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertStringContainsString('Housing365 Website Sitemap', $content);
        $this->assertStringContainsString(route('properties.index'), $content);
        $this->assertStringContainsString(route('market-trends.index'), $content);
        $this->assertStringContainsString(route('careers.show', 'leasing-operations-lead'), $content);
        $this->assertStringContainsString(route('sitemap'), $content);
        $this->assertSame(1, preg_match('/<main[^>]*>(.*?)<\/main>/s', $content, $mainMatch));
        $this->assertStringNotContainsString('/crm/', $mainMatch[1]);
        $this->assertStringNotContainsString('/portal/', $mainMatch[1]);
    }

    public function test_robots_txt_has_dynamic_sitemap_and_disallows_private_subdomains(): void
    {
        $response = $this->get('/robots.txt');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/plain', (string) $response->headers->get('Content-Type'));

        $robotsContent = $response->getContent();
        $this->assertStringContainsString('Disallow: /admin/', $robotsContent);
        $this->assertStringContainsString('Disallow: /crm/', $robotsContent);
        $this->assertStringContainsString('Disallow: /portal/', $robotsContent);
        $this->assertStringContainsString('Disallow: /property-discovery/', $robotsContent);
        $this->assertStringContainsString('Sitemap: ' . url('/sitemap.xml'), $robotsContent);

        // When subdomain split is configured, custom website domain is emitted on website host
        // and private subdomains (crm, portal, cms) are completely blocked with Disallow: /
        config()->set('domains.website', 'housing365.ca');
        config()->set('domains.crm', 'crm.housing365.ca');
        config()->set('domains.portal', 'portal.housing365.ca');
        config()->set('domains.cms', 'cms.housing365.ca');
        config()->set('app.url', 'https://housing365.ca');

        $websiteRobots = $this->get('https://housing365.ca/robots.txt');
        $websiteRobots->assertStatus(200);
        $this->assertStringContainsString('Sitemap: https://housing365.ca/sitemap.xml', $websiteRobots->getContent());

        foreach (['crm.housing365.ca', 'portal.housing365.ca', 'cms.housing365.ca'] as $privateHost) {
            $privateRobots = $this->get("https://{$privateHost}/robots.txt");
            $privateRobots->assertStatus(200);
            $this->assertSame("User-agent: *\nDisallow: /\n", $privateRobots->getContent());
        }
    }
}
