<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\GoogleLoginController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\HistoryController;
use App\Http\Controllers\Admin\TrashController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\LoginSecurityController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TestimonialController;
use Illuminate\Support\Facades\Route;

/* /admin: everything except login requires the `admin` guard. */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.store');

    Route::get('google', [GoogleLoginController::class, 'redirect'])->middleware('throttle:20,1')->name('google');
    Route::get('google/callback', [GoogleLoginController::class, 'callbackAction'])->middleware('throttle:20,1')->name('google.callback');

    Route::middleware(['auth:admin', \App\Http\Middleware\AdminIdleTimeout::class])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('enquiries/export', [EnquiryController::class, 'export'])->name('enquiries.export');
        Route::get('enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
        Route::get('enquiries/{enquiry}', [EnquiryController::class, 'show'])->name('enquiries.show');
        Route::put('enquiries/{enquiry}', [EnquiryController::class, 'update'])->name('enquiries.update');
        Route::post('enquiries/{enquiry}/ghl-retry', [EnquiryController::class, 'retryGhl'])->name('enquiries.ghl-retry');
        Route::delete('enquiries/{enquiry}', [EnquiryController::class, 'destroy'])->name('enquiries.destroy');

        Route::get('content', [ContentController::class, 'edit'])->name('content.edit');
        Route::post('content', [ContentController::class, 'update'])->name('content.update');
        Route::get('content/block-items', [ContentController::class, 'blockItems'])->name('content.block-items');
        Route::post('content/blocks', [ContentController::class, 'blocks'])->name('content.blocks');
        Route::post('content/upload', [ContentController::class, 'upload'])->name('content.upload');

        Route::get('packages', [PackageController::class, 'index'])->name('packages.index');
        Route::get('packages/create', [PackageController::class, 'create'])->name('packages.create');
        Route::post('packages', [PackageController::class, 'store'])->name('packages.store');
        Route::get('packages/{package}/edit', [PackageController::class, 'edit'])->name('packages.edit');
        Route::put('packages/{package}', [PackageController::class, 'update'])->name('packages.update');
        Route::delete('packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');
        Route::post('packages/{package}/toggle', [PackageController::class, 'toggle'])->name('packages.toggle');

        Route::get('pages', [PageController::class, 'index'])->name('pages.index');
        Route::get('pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
        Route::put('pages/{page}', [PageController::class, 'update'])->name('pages.update');
        Route::post('pages/{page}/toggle', [PageController::class, 'toggle'])->name('pages.toggle');

        Route::get('media', [MediaController::class, 'index'])->name('media.index');
        Route::post('media', [MediaController::class, 'store'])->name('media.store');
        Route::post('media/import', [MediaController::class, 'import'])->name('media.import');
        Route::put('media/{media}', [MediaController::class, 'update'])->name('media.update');
        Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

        Route::get('faqs', [FaqController::class, 'index'])->name('faqs.index');

        Route::get('testimonials', [TestimonialController::class, 'index'])->name('testimonials.index');
        Route::post('testimonials', [TestimonialController::class, 'store'])->name('testimonials.store');
        Route::put('testimonials', [TestimonialController::class, 'update'])->name('testimonials.update');
        Route::delete('testimonials/{testimonial}', [TestimonialController::class, 'destroy'])->name('testimonials.destroy');

        Route::get('quiz', [QuizController::class, 'index'])->name('quiz.index');
        Route::put('quiz', [QuizController::class, 'update'])->name('quiz.update');

        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('settings/caches', [SettingsController::class, 'caches'])->name('settings.caches');
        Route::get('settings/integrations', [SettingsController::class, 'integrations'])->name('settings.integrations');
        Route::put('settings/integrations', [SettingsController::class, 'updateIntegrations'])->name('settings.integrations.update');

        Route::get('settings/security', [LoginSecurityController::class, 'edit'])->name('settings.security');
        Route::put('settings/security', [LoginSecurityController::class, 'update'])->name('settings.security.update');
        Route::post('settings/security/unblock', [LoginSecurityController::class, 'unblock'])->name('settings.security.unblock');

        Route::get('history', [HistoryController::class, 'index'])->name('history.index');
        Route::get('history/{revision}', [HistoryController::class, 'show'])->name('history.show');
        Route::post('history/{revision}/restore', [HistoryController::class, 'restore'])->name('history.restore');
        Route::get('trash', [TrashController::class, 'index'])->name('trash.index');
        Route::post('trash/{type}/{id}/restore', [TrashController::class, 'restore'])->name('trash.restore');
        Route::delete('trash/{type}/{id}', [TrashController::class, 'destroy'])->middleware('throttle:10,1')->name('trash.destroy');

        Route::resource('users', AdminUserController::class)->except('show')->parameters(['users' => 'user']);
    });
});
