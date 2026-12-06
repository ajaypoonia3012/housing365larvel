<?php

namespace Tests\Feature;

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

        // Gated/Admin interfaces must NOT be indexed
        $this->assertStringNotContainsString('/admin', $content);
        $this->assertStringNotContainsString('/property-discovery', $content);
    }

    public function test_robots_txt_has_sitemap_and_disallows(): void
    {
        $robotsContent = file_get_contents(public_path('robots.txt'));

        $this->assertStringContainsString('Sitemap: https://housing365.ca/sitemap.xml', $robotsContent);
        $this->assertStringContainsString('Disallow: /admin/', $robotsContent);
        $this->assertStringContainsString('Disallow: /property-discovery/', $robotsContent);
    }
}
