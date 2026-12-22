<?php

use App\Cms\Http\Controllers\LinkedInOAuthController;
use App\Website\Http\Controllers\BlogController;
use App\Website\Http\Controllers\CareersController;
use App\Website\Http\Controllers\DdfDiscoveryController;
use App\Website\Http\Controllers\FrontendController;
use App\Website\Http\Controllers\MarketTrendsController;
use App\Website\Http\Controllers\PropertyListingController;
use App\Website\Http\Controllers\PublicRentalApplicationController;
use App\Website\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

$websiteDomain = config('domains.website');
$cmsDomain = config('domains.cms');

Route::group(filled($websiteDomain) ? ['domain' => $websiteDomain] : [], function (): void {
    // Public Dynamic Frontend Routes
    Route::get('/', [FrontendController::class, 'home'])->name('home');
    Route::get('/about', [FrontendController::class, 'about'])->name('about');
    Route::get('/services', [FrontendController::class, 'services'])->name('services');
    Route::get('/services/{slug}', [FrontendController::class, 'serviceDetail'])->name('services.show');
    Route::get('/locations', [FrontendController::class, 'locations'])->name('locations');
    Route::get('/locations/{city}', [FrontendController::class, 'locationDetail'])->name('locations.show');
    Route::get('/pricing', [FrontendController::class, 'pricing'])->name('pricing');
    Route::get('/reviews', [FrontendController::class, 'reviews'])->name('reviews');
    Route::get('/contact', [FrontendController::class, 'contact'])->name('contact');
    Route::post('/inquiry', [FrontendController::class, 'storeInquiry'])->name('inquiry.store')->middleware('throttle:5,1');

    // Role-Based Silo Hubs
    Route::get('/owners', [FrontendController::class, 'owners'])->name('owners');
    Route::get('/tenants', [FrontendController::class, 'tenants'])->name('tenants');
    Route::get('/property-managers', [FrontendController::class, 'propertyManagers'])->name('property-managers');
    Route::get('/portal-and-technology', [FrontendController::class, 'portalTechnology'])->name('portal-and-technology');

    // Programmatic SEO City/State Pages
    Route::get('/us', [FrontendController::class, 'usIndex'])->name('us.index');
    Route::get('/us/{state}', [FrontendController::class, 'usState'])->name('us.state');
    Route::get('/us/{state}/{city}', [FrontendController::class, 'usCity'])->name('us.city');

    // Ontario & GTA Market Trends & Rental Intelligence
    Route::get('/market-trends', [MarketTrendsController::class, 'index'])->name('market-trends.index');
    Route::get('/market-trends/data', [MarketTrendsController::class, 'data'])->name('market-trends.data');

    // Properties & Rental Map Explorer
    Route::get('/properties', [PropertyListingController::class, 'index'])->name('properties.index');
    Route::get('/map', [PropertyListingController::class, 'map'])->name('properties.map');
    Route::get('/properties/{slug}', [PropertyListingController::class, 'show'])->name('properties.show');
    Route::post('/properties/{slug}/ask-ai', [PropertyListingController::class, 'askAi'])
        ->name('properties.ask-ai')
        ->middleware('throttle:15,1');

    // Public Rental Application -> CRM Pipeline
    Route::get('/properties/{slug}/apply', [PublicRentalApplicationController::class, 'show'])->name('properties.apply');
    Route::post('/properties/{slug}/apply', [PublicRentalApplicationController::class, 'store'])
        ->name('properties.apply.store')
        ->middleware('throttle:5,1');

    // Blog & Guides
    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

    // Careers & Public Recruitment (feed.xml declared before {slug})
    Route::get('/careers', [CareersController::class, 'index'])->name('careers.index');
    Route::get('/careers/feed.xml', [CareersController::class, 'feed'])->name('careers.feed');
    Route::get('/careers/{slug}', [CareersController::class, 'show'])->name('careers.show');
    Route::post('/careers/{slug}/apply', [CareersController::class, 'apply'])->name('careers.apply')->middleware('throttle:5,1');

    // Isolated CREA DDF® Property Discovery (Pre-Approval Gated)
    Route::prefix('property-discovery')->name('ddf.')->group(function (): void {
        Route::get('/', [DdfDiscoveryController::class, 'index'])->name('index');
        Route::get('/{listingKey}', [DdfDiscoveryController::class, 'show'])->name('show');
        Route::post('/{listingKey}/inquire', [DdfDiscoveryController::class, 'inquire'])->name('inquire')->middleware('throttle:5,1');
    });

    // HTML & XML Sitemaps
    Route::get('/sitemap', [SitemapController::class, 'html'])->name('sitemap.html');
    Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
});

// Dynamic Host-Aware robots.txt (Website vs CRM/Portal/CMS Subdomains)
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots.txt');

Route::group(filled($cmsDomain) ? ['domain' => $cmsDomain] : [], function (): void {
    Route::get('/admin/recruitment/applications/{application}/resume', [CareersController::class, 'downloadResume'])
        ->name('admin.recruitment.applications.resume');

    Route::get('/admin/linkedin/connect', [LinkedInOAuthController::class, 'redirect'])->name('admin.linkedin.connect');
    Route::get('/admin/linkedin/callback', [LinkedInOAuthController::class, 'callback'])->name('admin.linkedin.callback');
    Route::post('/admin/linkedin/disconnect', [LinkedInOAuthController::class, 'disconnect'])->name('admin.linkedin.disconnect');
});
