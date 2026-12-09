<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\PropertyListingController;
use App\Http\Controllers\BlogController;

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

// Properties & Rental Map Explorer
Route::get('/properties', [PropertyListingController::class, 'index'])->name('properties.index');
Route::get('/map', [PropertyListingController::class, 'map'])->name('properties.map');
Route::get('/properties/{slug}', [PropertyListingController::class, 'show'])->name('properties.show');

// Blog & Guides
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

// Careers & Recruitment
use App\Http\Controllers\CareersController;

Route::get('/careers', [CareersController::class, 'index'])->name('careers.index');
Route::get('/careers/{slug}', [CareersController::class, 'show'])->name('careers.show');
Route::post('/careers/{slug}/apply', [CareersController::class, 'apply'])->name('careers.apply')->middleware('throttle:5,1');
Route::get('/admin/recruitment/applications/{application}/resume', [CareersController::class, 'downloadResume'])->name('admin.recruitment.applications.resume');

// Isolated CREA DDF® Property Discovery (Pre-Approval Gated)
use App\Http\Controllers\DdfDiscoveryController;

Route::prefix('property-discovery')->name('ddf.')->group(function () {
    Route::get('/', [DdfDiscoveryController::class, 'index'])->name('index');
    Route::get('/{listingKey}', [DdfDiscoveryController::class, 'show'])->name('show');
    Route::post('/{listingKey}/inquire', [DdfDiscoveryController::class, 'inquire'])->name('inquire')->middleware('throttle:5,1');
});

// XML Sitemap
use App\Http\Controllers\SitemapController;
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');


