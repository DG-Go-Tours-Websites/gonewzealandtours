<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_carry_the_security_headers(): void
    {
        $r = $this->page('/', 'gonewzealandtours.com');
        $r->assertHeader('X-Content-Type-Options', 'nosniff');
        $r->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $r->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'self'", $r->headers->get('Content-Security-Policy'));
    }

    public function test_public_pages_set_no_cookies(): void
    {
        $this->assertEmpty($this->page('/honeymoon/')->headers->getCookies());
    }

    public function test_admin_pages_are_never_cached(): void
    {
        $r = $this->get('/admin/login');
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
    }
}
