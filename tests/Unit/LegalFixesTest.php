<?php

namespace Tests\Unit;

use App\Support\LegalFixes;
use PHPUnit\Framework\TestCase;

class LegalFixesTest extends TestCase
{
    public function test_menu_entry_for_the_empty_page_is_removed_on_every_page(): void
    {
        $html = '<ul><li class="a"><a href="/mirror/privacy-policies/" class="elementor-item">Privacy Policies</a></li><li><a href="/privacy-policy/">Privacy Policy</a></li></ul>';
        $out = LegalFixes::apply($html, 'about-us');
        $this->assertStringNotContainsString('privacy-policies', $out);
        $this->assertStringContainsString('Privacy Policy</a>', $out);
    }

    public function test_other_pages_text_is_not_touched(): void
    {
        $html = '<p>Last Updated: September 15, 2025</p>';
        $this->assertSame($html, LegalFixes::apply($html, 'about-us'));
    }

    public function test_privacy_policy_text_corrections(): void
    {
        $html = '<p>please contact us at privacy@https://gonewzealandtours.com/.</p><p>questions about these Terms and Conditions, please contact us at</p><p>Last Updated: September 15, 2025</p>';
        $out = LegalFixes::apply($html, 'privacy-policy');
        $this->assertStringContainsString('mailto:marketing@gonewzealandtours.com', $out);
        $this->assertStringContainsString('Last Updated: '.LegalFixes::UPDATED, $out);
    }
}
