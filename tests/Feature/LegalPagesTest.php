<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Corrections to the privacy policy and terms (App\Support\LegalFixes). */
class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    private function text(string $path): string
    {
        $html = $this->page($path)->assertOk()->getContent();
        $html = preg_replace('~<(script|style|template)\b.*?</\1>~is', '', $html);

        return preg_replace('~\s+~', ' ', html_entity_decode(strip_tags($html)));
    }

    public function test_privacy_policy_contact_email_works(): void
    {
        $html = $this->page('/privacy-policy/')->getContent();
        $this->assertStringNotContainsString('privacy@https', $html);
        $this->assertStringNotContainsString('marketing@https', $html);
        $this->assertStringContainsString('href="mailto:marketing@gonewzealandtours.com"', $html);
    }

    public function test_rights_text_is_not_repeated_under_data_retention(): void
    {
        $t = $this->text('/privacy-policy/');
        $this->assertSame(1, substr_count($t, 'The right to access the personal information'));
        $this->assertStringContainsString('7. Data Retention We retain your personal information', $t);
    }

    public function test_privacy_policy_describes_cookies_banner_and_providers(): void
    {
        $t = $this->text('/privacy-policy/');
        $this->assertStringContainsString('Accept or Decline', $t);
        $this->assertStringContainsString('without using cookies', $t);
        $this->assertStringContainsString('Technology Providers', $t);
        $this->assertStringContainsString('GoHighLevel', $t);
        $this->assertStringContainsString('features of our website.', $t, 'the cookies section is complete');
        $this->assertStringContainsString('about this Privacy Policy', $t);
        $this->assertStringNotContainsString('September 15, 2025', $t);
    }

    public function test_terms_no_longer_contradict_the_privacy_policy(): void
    {
        $t = $this->text('/terms-and-conditions/');
        $this->assertStringNotContainsString('do not share personal data with third parties', $t);
        $this->assertStringContainsString('We do not sell personal data', $t);
        $this->assertStringContainsString('© Go New Zealand Tours '.date('Y'), $t);
    }

    public function test_empty_privacy_policies_page_is_not_linked_from_menus(): void
    {
        $this->assertStringNotContainsString('privacy-policies', $this->page('/')->getContent());
        $this->assertStringContainsString('/privacy-policy/', $this->page('/')->getContent());
    }
}
