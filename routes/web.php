<?php

use App\Http\Controllers\FormController;
use App\Http\Controllers\MirrorController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/admin.php';

// The saved site's forms (Ninja Forms) post here; submissions become enquiries in /admin.
Route::post('/wp-admin/admin-ajax.php', FormController::class)->middleware('throttle:enquiries')->name('forms.submit');

// Everything else is the exact static copy of gonewzealandtours.com (made by scripts/source-import/mirror-live.mjs):
// pages in resources/mirror/<path>/index.html, assets in public/wp-content and public/wp-includes.
Route::get('/{path?}', MirrorController::class)->where('path', '.*')->name('mirror');
