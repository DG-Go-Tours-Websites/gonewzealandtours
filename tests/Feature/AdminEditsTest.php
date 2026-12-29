<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\SiteSetting;
use App\Support\ContentOverrides;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** What an admin changes shows on the saved pages (App\Support\ContentOverrides). */
class AdminEditsTest extends TestCase
{
    use RefreshDatabase;

    private function makePage(array $o = []): Page
    {
        $p = Page::create($o + ['path' => 'honeymoon', 'kind' => 'page', 'title' => 'Honeymoon', 'is_published' => true]);
        ContentOverrides::forget();

        return $p;
    }

    public function test_unpublishing_a_page_makes_it_404(): void
    {
        $this->page('/honeymoon/')->assertOk();
        $this->makePage(['is_published' => false]);
        $this->page('/honeymoon/')->assertNotFound();
    }

    public function test_seo_title_and_description_replace_the_saved_ones(): void
    {
        $this->makePage(['seo_title' => 'My Honeymoon Title', 'meta_description' => 'My honeymoon description.']);
        $html = $this->page('/honeymoon/')->getContent();
        $this->assertStringContainsString('<title>My Honeymoon Title</title>', $html);
        $this->assertStringContainsString('My honeymoon description.', $html);
    }

    public function test_page_noindex_switch_adds_a_robots_tag_on_the_live_host(): void
    {
        $this->makePage(['noindex' => true]);
        $this->assertStringContainsString('noindex', $this->page('/honeymoon/', 'gonewzealandtours.com')->getContent());
    }

    public function test_find_and_replace_list_changes_text_on_that_page_only(): void
    {
        $this->makePage(['replacements' => [['find' => 'Honeymoon', 'replace' => 'Wedding Trip']]]);
        $this->assertStringContainsString('Wedding Trip', $this->page('/honeymoon/')->getContent());
        $this->assertStringNotContainsString('Wedding Trip', $this->page('/luxury-tours/')->getContent());
    }

    public function test_footer_phone_and_email_come_from_site_settings(): void
    {
        SiteSetting::put('email', 'hello@example.com');
        ContentOverrides::forget();
        $this->assertStringContainsString('hello@example.com', $this->page('/about-us/')->getContent());
    }
}
