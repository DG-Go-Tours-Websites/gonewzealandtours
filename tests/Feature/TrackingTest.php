<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The cookie-free visitor counter (POST /nz-t). */
class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36';

    private function beacon(array $data, array $headers = [])
    {
        return $this->withHeaders(array_merge(['User-Agent' => self::UA], $headers))->post('/nz-t', $data);
    }

    public function test_a_page_view_is_counted_without_cookies_or_ip(): void
    {
        $r = $this->beacon(['p' => '/honeymoon/?utm_source=x', 'r' => 'https://www.google.com/search?q=nz']);
        $r->assertNoContent();
        $this->assertEmpty($r->headers->getCookies(), 'no cookie is set');
        $row = DB::table('page_views')->first();
        $this->assertSame('/honeymoon/', $row->path);
        $this->assertSame('www.google.com', $row->referrer, 'only the host of the referrer is kept');
        $this->assertSame(16, strlen($row->visitor));
        $this->assertSame([], array_intersect(array_keys((array) $row), ['ip', 'ip_address', 'user_agent']), 'no IP or browser is stored');
    }

    public function test_same_visitor_gets_the_same_code_within_the_month(): void
    {
        $this->beacon(['p' => '/a/']);
        $this->beacon(['p' => '/b/']);
        $this->assertSame(1, DB::table('page_views')->distinct()->count('visitor'));
    }

    public function test_bots_do_not_track_and_admin_is_not_counted(): void
    {
        $this->beacon(['p' => '/x/'], ['User-Agent' => 'Googlebot/2.1']);
        $this->beacon(['p' => '/x/'], ['User-Agent' => 'HeadlessChrome Lighthouse']);
        $this->beacon(['p' => '/x/'], ['DNT' => '1']);
        $this->beacon(['p' => '/x/'], ['Sec-GPC' => '1']);
        $this->beacon(['p' => '/admin/packages']);
        $this->beacon(['p' => 'not-a-path']);
        $this->beacon([]);
        $this->assertSame(0, DB::table('page_views')->count());
    }

    public function test_own_site_is_not_a_referrer(): void
    {
        $this->beacon(['p' => '/x/', 'r' => 'https://gonewzealandtours.com/blog/']);
        $this->assertNull(DB::table('page_views')->value('referrer'));
    }

    public function test_pages_load_the_cookie_banner_and_counter_script(): void
    {
        $js = file_get_contents(public_path('nz-site/site.js'));
        $this->assertStringContainsString('nz_consent', $js);
        $this->assertStringContainsString('/nz-t', $js);
        $this->assertStringContainsString('sendBeacon', $js);
    }
}
