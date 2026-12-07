<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TourTypeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
Route::get('/package/{package:slug}', [PackageController::class, 'show'])->name('packages.show');
Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');
Route::get('/location/{slug}', [DestinationController::class, 'show'])->name('destinations.show');
Route::get('/travel-styles', [\App\Http\Controllers\TravelStyleController::class, 'index'])->name('travel-styles.index');
Route::get('/travel-styles/{slug}', [\App\Http\Controllers\TravelStyleController::class, 'show'])->name('travel-styles.show');
Route::get('/{tour}', [TourTypeController::class, 'show'])->where('tour', 'self-drive|chauffeur-driven|coach-tours')->name('tours.show');

Route::get('/about-us', [PageController::class, 'about'])->name('about');
Route::get('/meet-our-team', [PageController::class, 'team'])->name('team');
Route::get('/testimonials', [PageController::class, 'testimonials'])->name('testimonials');
Route::get('/frequently-asked-questions', [PageController::class, 'faqs'])->name('faqs');
Route::get('/contact-us', [PageController::class, 'contact'])->name('contact');
Route::get('/terms-and-conditions', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/photo-credits', [PageController::class, 'credits'])->name('credits');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
// blog posts live at /{slug} on gonewzealandtours.com: registered last (name blog.show), see below

// Every enquiry form posts here.
Route::post('/enquiry', [EnquiryController::class, 'store'])->middleware('throttle:enquiries')->name('enquiry.store');
Route::get('/thank-you', [EnquiryController::class, 'thankYou'])->name('thank-you');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// Exact static copy of gonewzealandtours.com (scripts/source-import/mirror-live.mjs): pages in resources/mirror, assets in public/wp-content etc.
Route::get('/mirror/{path?}', function (?string $path = null) {
    $path = trim((string) $path, '/');
    $file = resource_path('mirror/'.($path === '' ? 'index' : $path).'/index.html');
    abort_unless(! str_contains($path, '..') && is_file($file), 404);

    return response(file_get_contents($file))->header('Content-Type', 'text/html; charset=UTF-8');
})->where('path', '.*');

require __DIR__.'/admin.php';

// Platform paths and older addresses -> the gonewzealandtours.com URLs (301), so old links and bookmarks keep working
foreach (['about' => 'about-us', 'contact' => 'contact-us', 'faqs' => 'frequently-asked-questions', 'faq' => 'frequently-asked-questions', 'testimonial' => 'testimonials',
    'guest-reviews-ratings' => 'testimonials', 'travel-agents' => 'meet-our-team', 'meet-the-team' => 'meet-our-team', 'guides' => 'blog', 'blogs' => 'blog',
    'privacy-policies' => 'privacy-policy', 'selfdrive' => 'self-drive'] as $from => $to) {
    Route::get("/$from", fn () => redirect("/$to", 301));
}
Route::get('/tours/{slug}', fn (string $slug) => redirect('/'.$slug, 301))->where('slug', 'self-drive|chauffeur-driven|coach-tours');
Route::get('/packages/{slug}', fn (string $slug) => redirect()->route('packages.show', $slug, 301))->where('slug', '[A-Za-z0-9-]+');
Route::get('/destinations/{slug}', fn (string $slug) => redirect()->route('destinations.show', $slug, 301))->where('slug', '[A-Za-z0-9-]+');
Route::get('/guides/{slug}', fn (string $slug) => redirect()->route('blog.show', $slug, 301))->where('slug', '[A-Za-z0-9-]+');
Route::get('/{y}/{m}/{d}/{slug}', fn ($y, $m, $d, string $slug) => redirect()->route('blog.show', $slug, 301))
    ->where(['y' => '\d{4}', 'm' => '\d{2}', 'd' => '\d{2}', 'slug' => '[A-Za-z0-9-]+']);
// Landing and content pages copied from gonewzealandtours.com: /{slug} (pages.slug; Admin > Pages). Keep last.
Route::get('/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9][a-z0-9-]*')->name('pages.show');
Route::get('/{post:slug}', [BlogController::class, 'show'])->name('blog.show');   // never reached for a page slug (pages.show falls through to the blog)

// Unknown URLs run through the web middleware (session, CSRF) so the custom 404 page can show the enquiry modal.
Route::fallback(fn () => abort(404));
