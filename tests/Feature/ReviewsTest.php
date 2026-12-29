<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Testimonial;
use App\Support\ContentOverrides;
use App\Support\Reviews;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** The reviews section: 3 or fewer = centred row (no slider), 4 or more = slider; built from Admin > Testimonials. */
class ReviewsTest extends TestCase
{
    use RefreshDatabase;

    private function reviewCards(string $path = '/testimonials/'): array
    {
        $html = $this->page($path)->assertOk()->getContent();

        return [$html, preg_match_all('~<div class="nz-review">~', $html)];
    }

    private function add(string $name, array $o = []): Testimonial
    {
        $t = Testimonial::create($o + ['name' => $name, 'quote' => "Great trip, $name!", 'when_text' => '1 day ago', 'original_name' => $name, 'original_when' => '1 day ago',
            'original_quote' => "Great trip, $name!", 'manual' => true, 'is_published' => true, 'pages' => null, 'source_label' => 'See it on Google', 'sort_order' => 100 + Testimonial::count()]);
        ContentOverrides::forget();

        return $t;
    }

    public function test_the_saved_reviews_are_loaded_from_the_saved_pages(): void
    {
        $this->assertSame(['Sophia', 'James & Mia', 'David'], Testimonial::whereJsonContains('pages', 'testimonials')->orderBy('sort_order')->pluck('name')->all());
        $this->assertFalse(Testimonial::where('name', 'More Info')->exists(), 'carousel slides that are not reviews are left out');
    }

    public function test_sync_can_run_again_without_duplicates(): void
    {
        $n = Testimonial::count();
        $r = Reviews::sync();
        $this->assertSame(0, $r['added']);
        $this->assertSame($n, Testimonial::count());
    }

    public function test_three_reviews_show_as_a_centred_row_without_a_slider(): void
    {
        [$html, $n] = $this->reviewCards();
        $this->assertSame(3, $n);
        $this->assertStringContainsString('nz-reviews--row', $html);
        $this->assertStringNotContainsString('data-nz-slider', $html);
        $this->assertStringNotContainsString('elementor-widget-n-carousel', substr($html, strpos($html, 'nz-reviews--row'), 20000), 'the saved phone slider is gone');
        foreach (['Sophia', 'James &amp; Mia', 'David', 'See it on Google'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_one_or_two_reviews_are_also_a_row(): void
    {
        Testimonial::where('name', 'David')->update(['is_published' => false]);
        Testimonial::where('name', 'James & Mia')->update(['is_published' => false]);
        ContentOverrides::forget();
        [$html, $n] = $this->reviewCards();
        $this->assertSame(1, $n);
        $this->assertStringContainsString('nz-reviews--row', $html);
        $this->assertStringNotContainsString('data-nz-slider', $html);
    }

    public function test_a_fourth_review_turns_the_row_into_a_slider(): void
    {
        $this->add('Nina');
        [$html, $n] = $this->reviewCards();
        $this->assertSame(4, $n);
        $this->assertStringContainsString('data-nz-slider', $html);
        $this->assertStringContainsString('nz-reviews--slider', $html);
        $this->assertStringContainsString('aria-label="Previous reviews"', $html);
        $this->assertStringContainsString('aria-label="Next reviews"', $html);
        $this->assertStringNotContainsString('nz-reviews--row', $html);
        $this->assertStringContainsString('Great trip, Nina!', $html);
    }

    public function test_back_to_three_is_a_row_again(): void
    {
        $t = $this->add('Nina');
        $this->reviewCards();
        $t->delete();
        ContentOverrides::forget();
        [$html, $n] = $this->reviewCards();
        $this->assertSame(3, $n);
        $this->assertStringContainsString('nz-reviews--row', $html);
    }

    public function test_the_rule_applies_to_the_home_page_and_about_us_too(): void
    {
        foreach (['/', '/about-us/', '/why-us/'] as $p) {
            $this->assertStringContainsString('nz-reviews--row', $this->page($p)->getContent(), $p);
        }
        $this->add('Nina');
        foreach (['/', '/about-us/', '/why-us/'] as $p) {
            $this->assertStringContainsString('data-nz-slider', $this->page($p)->getContent(), $p);
        }
    }

    public function test_a_review_without_a_photo_shows_initials_and_without_a_label_shows_none(): void
    {
        $this->add('Nina Park', ['source_label' => '']);
        $html = $this->page('/testimonials/')->getContent();
        $this->assertStringContainsString('<span class="nz-avatar" aria-hidden="true">NP</span>', $html);
        $card = substr($html, strpos($html, 'Great trip, Nina Park!'));
        $card = substr($card, 0, strpos($card, '</div></div></div>') ?: 4000);
        $this->assertStringNotContainsString('See it on Google', $card);
        $this->assertSame(3, substr_count($html, 'See it on Google'), 'the three saved reviews keep their label');
    }

    public function test_review_text_is_escaped(): void
    {
        $this->add('X', ['quote' => '<script>alert(1)</script> & more', 'name' => '<b>Eve</b>']);
        $html = $this->page('/testimonials/')->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt; &amp; more', $html);
    }

    public function test_a_review_limited_to_its_pages_stays_off_other_pages(): void
    {
        $this->add('Nina', ['pages' => ['about-us']]);
        $this->assertStringContainsString('data-nz-slider', $this->page('/about-us/')->getContent());
        $this->assertStringContainsString('nz-reviews--row', $this->page('/testimonials/')->getContent());
    }

    public function test_switching_the_feature_off_shows_the_saved_page(): void
    {
        $html = $this->page('/testimonials/?nzoff=reviews')->getContent();
        $this->assertStringNotContainsString('nz-reviews', $html);
        $this->assertStringContainsString('elementor-widget-n-carousel', $html);
    }

    public function test_package_pages_keep_their_own_reviews(): void
    {
        $html = $this->page('/package/10-day-south-island-scenic-discovery/')->getContent();
        $this->assertStringNotContainsString('nz-reviews', $html);
        $this->assertStringContainsString('See it on Google', $html);
    }

    public function test_page_without_the_section_is_not_changed(): void
    {
        $this->assertStringNotContainsString('nz-reviews', $this->page('/honeymoon/')->getContent());
    }

    public function test_if_every_review_is_unpublished_the_saved_section_stays(): void
    {
        Testimonial::query()->update(['is_published' => false]);
        ContentOverrides::forget();
        $html = $this->page('/testimonials/')->getContent();
        $this->assertStringNotContainsString('nz-reviews', $html);
        $this->assertStringContainsString('Sophia', $html);
    }

    // --- admin ----------------------------------------------------------------------------------------------------------------

    private function admin(): void
    {
        $this->actingAs(AdminUser::create(['name' => 'T', 'email' => 'a@example.com', 'password' => 'x-password-1']), 'admin');
    }

    public function test_only_admins_can_change_reviews(): void
    {
        $this->post('/admin/testimonials', ['name' => 'x', 'quote' => 'y'])->assertRedirect('/admin/login');
        $this->delete('/admin/testimonials/1')->assertRedirect('/admin/login');
        $this->put('/admin/testimonials', [])->assertRedirect('/admin/login');
    }

    public function test_admin_adds_a_review_and_it_shows_with_the_slider(): void
    {
        $this->admin();
        $this->get('/admin/testimonials')->assertOk()->assertSee('Add a review');
        $this->post('/admin/testimonials', ['name' => 'Nina Park', 'when_text' => '2 days ago', 'quote' => 'Loved every day.', 'source_label' => '', 'is_published' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('testimonials', ['name' => 'Nina Park', 'manual' => true, 'source_label' => '']);
        $html = $this->page('/testimonials/')->getContent();
        $this->assertStringContainsString('Loved every day.', $html);
        $this->assertStringContainsString('data-nz-slider', $html);
    }

    public function test_adding_needs_a_name_and_a_review(): void
    {
        $this->admin();
        $this->post('/admin/testimonials', ['name' => '', 'quote' => ''])->assertSessionHasErrors(['name', 'quote']);
        $this->assertSame(12, Testimonial::count());
    }

    public function test_admin_adds_a_photo(): void
    {
        $this->admin();
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->post('/admin/testimonials', ['name' => 'Pic', 'quote' => 'Nice', 'photo' => UploadedFile::fake()->image('p.jpg', 200, 200)])->assertSessionHasNoErrors();
        $this->assertNotEmpty(Testimonial::where('name', 'Pic')->value('avatar'));
    }

    public function test_admin_unpublishes_edits_and_deletes(): void
    {
        $this->admin();
        $all = Testimonial::orderBy('sort_order')->get();
        $keep = $all->whereIn('name', ['Sophia', 'James & Mia', 'David']);
        $payload = ['name' => [], 'when' => [], 'quote' => [], 'label' => [], 'order' => [], 'published' => []];
        foreach ($keep as $t) {
            $payload['name'][$t->id] = $t->name === 'David' ? 'David R.' : $t->name;
            $payload['when'][$t->id] = $t->when_text;
            $payload['quote'][$t->id] = $t->quote;
            $payload['label'][$t->id] = $t->source_label;
            $payload['order'][$t->id] = $t->sort_order;
            if ($t->name !== 'James & Mia') {
                $payload['published'][$t->id] = '1';
            }
        }
        $this->put('/admin/testimonials', $payload)->assertSessionHasNoErrors();
        $html = $this->page('/testimonials/')->getContent();
        $this->assertStringContainsString('David R.', $html);
        $this->assertStringNotContainsString('James &amp; Mia', $html);
        $this->assertSame(2, preg_match_all('~<div class="nz-review">~', $html));

        $id = Testimonial::where('name', 'David R.')->value('id');
        $this->delete('/admin/testimonials/'.$id)->assertRedirect();
        $this->assertDatabaseMissing('testimonials', ['id' => $id]);
        $this->assertStringNotContainsString('David R.', $this->page('/testimonials/')->getContent());
    }

    public function test_show_on_every_page_clears_the_page_limit(): void
    {
        $this->admin();
        $t = Testimonial::where('name', 'Mike')->first();
        $this->assertNotNull($t->pages);
        $this->put('/admin/testimonials', ['name' => [$t->id => 'Mike'], 'when' => [$t->id => '4 days ago'], 'quote' => [$t->id => $t->quote], 'label' => [$t->id => 'See it on Google'],
            'order' => [$t->id => 5], 'published' => [$t->id => '1'], 'all_pages' => [$t->id => '1']])->assertSessionHasNoErrors();
        $this->assertNull($t->fresh()->pages);
        $this->assertStringContainsString('data-nz-slider', $this->page('/testimonials/')->getContent());
    }

    public function test_testimonials_admin_screen_explains_the_rule(): void
    {
        $this->admin();
        $this->get('/admin/testimonials')->assertOk()->assertSee('3 reviews or fewer')->assertSee('slider');
    }

    public function test_admin_list_is_paged(): void
    {
        $this->admin();
        $first = $this->get('/admin/testimonials')->assertOk();
        $this->assertSame(10, substr_count($first->getContent(), 'aria-label="Review by'));
        $first->assertSee('Showing 1–10 of 12', false)->assertSee('page=2', false);
        $second = $this->get('/admin/testimonials?page=2')->assertOk();
        $this->assertSame(2, substr_count($second->getContent(), 'aria-label="Review by'));
        $second->assertSee('All reviews (12)', false);
    }

    public function test_admin_list_search_filters_by_name_or_text(): void
    {
        $this->admin();
        $r = $this->get('/admin/testimonials?q=Sophia')->assertOk();
        $this->assertSame(1, substr_count($r->getContent(), 'aria-label="Review by'));
        $this->get('/admin/testimonials?q=zzzz-no-match')->assertOk()->assertSee('No reviews match that search.');
    }

    public function test_saving_one_page_only_changes_the_reviews_on_that_page(): void
    {
        $this->admin();
        $a = Testimonial::orderBy('sort_order')->first();
        $b = Testimonial::orderBy('sort_order')->get()->last();
        $this->put('/admin/testimonials?page=1', ['name' => [$a->id => 'Renamed'], 'when' => [$a->id => '1 day ago'], 'quote' => [$a->id => $a->quote], 'label' => [$a->id => 'See it on Google'],
            'order' => [$a->id => 0], 'published' => [$a->id => '1']])->assertSessionHasNoErrors();
        $this->assertSame('Renamed', $a->fresh()->name);
        $this->assertTrue($b->fresh()->is_published, 'a review on another page is left as it was');
        $this->assertSame($b->name, $b->fresh()->name);
    }
}
