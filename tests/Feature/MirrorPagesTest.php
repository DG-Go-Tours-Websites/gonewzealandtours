<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The saved copy of the site is served, with the expected redirects and 404s. */
class MirrorPagesTest extends TestCase
{
    use RefreshDatabase;

    /** @dataProvider pages */
    #[\PHPUnit\Framework\Attributes\DataProvider('pages')]
    public function test_saved_pages_are_served(string $path): void
    {
        $r = $this->page($path);
        $r->assertOk();
        $this->assertStringContainsString('<title', $r->getContent());
        $this->assertStringContainsString('Go New Zealand Tours', $r->getContent());
    }

    public static function pages(): array
    {
        return array_map(fn ($p) => [$p], ['/', '/honeymoon/', '/self-drive/', '/chauffeur-driven/', '/coach-tours/', '/about-us/', '/contact-us/', '/faq/', '/blog/', '/privacy-policy/', '/terms-and-conditions/', '/luxury-tours/', '/location/aoraki/', '/package/7-day-north-island-classic-self-drive/']);
    }

    public function test_unknown_page_is_404(): void
    {
        $this->page('/this-page-does-not-exist/')->assertNotFound();
    }

    public function test_path_traversal_is_refused(): void
    {
        $this->page('/../.env')->assertStatus(404);
    }

    public function test_missing_trailing_slash_redirects_permanently(): void
    {
        $this->get('/blog')->assertStatus(301)->assertRedirect('/blog/');
    }

    public function test_index_copy_of_home_redirects_to_home(): void
    {
        $this->page('/index/')->assertStatus(301);
    }

    public function test_empty_second_privacy_page_redirects_to_the_policy(): void
    {
        $this->page('/privacy-policies/')->assertStatus(301)->assertRedirect('/privacy-policy/');
    }

    public function test_page_has_one_h1_and_the_site_scripts(): void
    {
        $html = $this->page('/honeymoon/')->getContent();
        $this->assertSame(1, preg_match_all('~<h1\b~i', $html));
        $this->assertStringContainsString('/nz-site/site.js', $html);
        $this->assertStringContainsString('/nz-site/site.css', $html);
    }
}
