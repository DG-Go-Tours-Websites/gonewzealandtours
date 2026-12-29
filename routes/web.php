<?php

use App\Http\Controllers\FormController;
use App\Http\Controllers\MirrorController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/admin.php';

// The saved site's forms (Ninja Forms) post here; submissions become enquiries in /admin.
Route::post('/wp-admin/admin-ajax.php', FormController::class)->middleware('throttle:enquiries')->name('forms.submit');

// Public pages need no session or cookies (nothing on them is per-visitor), which also lets browsers and CDNs cache them.
$noSession = [\Illuminate\Session\Middleware\StartSession::class, \Illuminate\View\Middleware\ShareErrorsFromSession::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class];
Route::post('/nz-t', \App\Http\Controllers\TrackController::class)->middleware('throttle:track')->withoutMiddleware($noSession)->name('track');
Route::get('/robots.txt', [\App\Http\Controllers\SeoFilesController::class, 'robots'])->withoutMiddleware($noSession);
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoFilesController::class, 'sitemap'])->withoutMiddleware($noSession);

// Everything else is the exact static copy of gonewzealandtours.com (made by scripts/source-import/mirror-live.mjs):
// pages in resources/mirror/<path>/index.html, assets in public/wp-content and public/wp-includes.
Route::get('/{path?}', MirrorController::class)->where('path', '.*')->name('mirror')->withoutMiddleware($noSession);
