<?php

namespace Tests\Support;

use App\Models\Faq;
use App\Models\Post;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

/** Small fixture content for the test suite only (the real content comes from `php artisan source:import`). */
class TestContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['How does the quote process work?', 'Are flights included?', 'What is the difference between self drive, chauffeur driven and coach tours?'] as $i => $q) {
            Faq::create(['question' => $q, 'answer' => '<p>Test answer.</p>', 'sort' => $i]);
        }
        foreach (['Test Traveler One', 'Test Traveler Two', 'Test Traveler Three'] as $i => $name) {
            Testimonial::create(['name' => $name, 'quote' => 'A test review.', 'source' => 'Google review', 'is_placeholder' => false, 'is_active' => true, 'sort' => $i + 1]);
        }
        foreach ([['self-drive-test-post', 'Self Drive'], ['chauffeur-test-post', 'Chauffeur Driven'], ['coach-test-post', 'Coach Tours']] as $n => [$slug, $cat]) {
            Post::create(['slug' => $slug, 'title' => 'Test guide '.($n + 1), 'excerpt' => 'Test excerpt.', 'body' => '<p>Test body.</p>', 'category' => $cat,
                'is_published' => true, 'published_at' => now()->subDays($n + 1), 'seo_title' => 'Test guide', 'meta_description' => 'Test excerpt.']);
        }
    }
}
