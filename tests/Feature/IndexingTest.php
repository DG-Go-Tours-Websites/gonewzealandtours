<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Only the real site may be indexed; staging, local and pre-launch addresses are noindex from the first request. */
class IndexingTest extends TestCase
{
    use RefreshDatabase;

    public function test_staging_address_is_noindex_everywhere(): void
    {
        $r = $this->page('/honeymoon/', 'private-darkorchid-hedgehog-35.hostingersite.com');
        $r->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $r->getContent());
        $this->assertSame(1, preg_match_all('~<meta name="robots"~i', $r->getContent()), 'one robots tag only');
    }

    public function test_staging_robots_txt_blocks_everything(): void
    {
        $this->page('/robots.txt', 'staging.example.com')->assertOk()->assertSee('Disallow: /', false)->assertDontSee('Sitemap:', false);
    }

    public function test_production_host_is_indexable(): void
    {
        foreach (['gonewzealandtours.com', 'www.gonewzealandtours.com'] as $host) {
            $r = $this->page('/honeymoon/', $host);
            $r->assertOk()->assertHeaderMissing('X-Robots-Tag');
            $this->assertStringNotContainsString('noindex', $r->getContent());
            $this->page('/robots.txt', $host)->assertSee('Sitemap: http://'.$host.'/sitemap.xml', false)->assertSee('Disallow: /admin', false);
        }
    }

    public function test_env_switch_forces_noindex_even_on_the_production_host(): void
    {
        config(['nz.noindex' => true]);
        $this->page('/honeymoon/', 'gonewzealandtours.com')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_env_switch_can_force_indexing_on_another_address(): void
    {
        config(['nz.noindex' => false]);
        $this->page('/honeymoon/', 'staging.example.com')->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_admin_is_never_indexed(): void
    {
        $this->page('/admin/login', 'gonewzealandtours.com')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_sitemap_leaves_out_pages_that_should_not_be_found(): void
    {
        $xml = $this->page('/sitemap.xml', 'gonewzealandtours.com')->assertOk()->getContent();
        $this->assertStringContainsString('/honeymoon/', $xml);
        foreach (['/thank-you/', '/explore-ireland/', '/privacy-policies/'] as $p) {
            $this->assertStringNotContainsString($p, $xml);
        }
    }
}
