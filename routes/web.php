<?php

use App\Http\Controllers\MirrorController;
use Illuminate\Support\Facades\Route;

// The whole site is the exact static copy of gonewzealandtours.com (made by scripts/source-import/mirror-live.mjs):
// pages in resources/mirror/<path>/index.html, assets in public/wp-content and public/wp-includes.
Route::get('/{path?}', MirrorController::class)->where('path', '.*')->name('mirror');
