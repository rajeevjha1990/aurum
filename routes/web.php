<?php

use Illuminate\Support\Facades\Route;

// Landing page routes (public)
require __DIR__ . '/landing.php';

// Authenticated dashboard
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');


require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Aurum App Routes (Phase 1+2)
|--------------------------------------------------------------------------
*/
require __DIR__.'/app.php';

/*
| MT5 EA API Routes
*/
require __DIR__.'/api-mt5.php';
/*Mobile API Routes-Rajeev Jha Jun-5-26 */
require __DIR__.'/api-mobile.php';

// Override default Laravel auth paths · redirect to Aurum app
Route::get('/login', function () { return redirect('/app/login'); })->name('login');
Route::get('/register', function () { return redirect('/app/register'); });
// External cron trigger · Hostinger cron unreliable
Route::get('/cron/run/{key}', function (string $key) {
    abort_unless($key === env('CRON_SECRET'), 403);
    \Illuminate\Support\Facades\Artisan::call('schedule:run');
    return response('CRON OK · ' . now()->toDateTimeString(), 200);
});

// External cron trigger · Hostinger cron unreliable
Route::get('/cron/run/{key}', function (string $key) {
    abort_unless($key === env('CRON_SECRET'), 403);
    \Illuminate\Support\Facades\Artisan::call('schedule:run');
    return response('CRON OK · ' . now()->toDateTimeString(), 200);
});
