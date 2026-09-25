<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\PropertyListingController;
use App\Http\Controllers\BlogController;

// Public Dynamic Frontend Routes
Route::get('/', [FrontendController::class, 'home'])->name('home');
Route::get('/about', [FrontendController::class, 'about'])->name('about');
Route::get('/services', [FrontendController::class, 'services'])->name('services');
Route::get('/locations', [FrontendController::class, 'locations'])->name('locations');
Route::get('/pricing', [FrontendController::class, 'pricing'])->name('pricing');
Route::get('/reviews', [FrontendController::class, 'reviews'])->name('reviews');
Route::get('/contact', [FrontendController::class, 'contact'])->name('contact');
Route::post('/inquiry', [FrontendController::class, 'storeInquiry'])->name('inquiry.store');

// Properties
Route::get('/properties', [PropertyListingController::class, 'index'])->name('properties.index');
Route::get('/properties/{slug}', [PropertyListingController::class, 'show'])->name('properties.show');

// Blog & Guides
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
