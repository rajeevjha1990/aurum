<?php

use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

/**
 * Landing page routes
 * 
 * Add to your routes/web.php:
 *   require __DIR__ . '/landing.php';
 */

// Main landing
Route::get('/', [LandingController::class, 'index'])->name('landing');

// Access request form submission (rate-limited)
Route::post('/request-access', [LandingController::class, 'requestAccess'])
    ->middleware('throttle:5,60')  // 5 attempts per hour per IP
    ->name('landing.request-access');

// Legal pages (placeholder routes)
Route::view('/privacy', 'legal.privacy')->name('legal.privacy');
Route::view('/terms', 'legal.terms')->name('legal.terms');
Route::view('/disclaimer', 'legal.disclaimer')->name('legal.disclaimer');

// SEO files
Route::get('/sitemap.xml', function () {
    return response()
        ->view('sitemap', [], 200)
        ->header('Content-Type', 'application/xml');
})->name('sitemap');

Route::get('/robots.txt', function () {
    $content = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /api\n\nSitemap: " . url('/sitemap.xml');
    return response($content, 200)->header('Content-Type', 'text/plain');
});
