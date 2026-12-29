<?php

namespace App\Support;

/**
 * Corrections to the legal pages, applied when a page is served (resources/mirror is never edited):
 *  - privacy policy: working contact email, no repeated "Your Rights" text under "Data Retention", a complete cookies section that describes
 *    the cookie banner and visitor counts, the technology providers we share data with, the right document name in "Contact Us", new date
 *  - terms: the privacy statement no longer says no data is shared with third parties (the privacy policy lists who it is shared with), year
 *  - the empty "Privacy Policies" page is dropped from the menus (it redirects to the privacy policy)
 */
class LegalFixes
{
    public const UPDATED = 'December 29, 2026';

    public static function apply(string $html, string $path): string
    {
        // the second privacy page is empty: leave it out of every menu
        $html = preg_replace('~<li\b[^>]*>\s*<a\b[^>]*href="[^"]*privacy-policies/?"[^>]*>[^<]*</a>\s*</li>~i', '', $html);

        $email = ContentFixes::MAIN_EMAIL;
        $mail = '<a href="mailto:'.$email.'">'.$email.'</a>';

        if ($path === 'privacy-policy') {
            $html = str_replace('Last Updated: September 15, 2025', 'Last Updated: '.self::UPDATED, $html);
            $html = str_replace('privacy@https://gonewzealandtours.com/', $mail, $html);
            $html = str_replace('about these Terms and Conditions, please contact us at', 'about this Privacy Policy, please contact us at', $html);

            // 3. Sharing: the technology providers the site uses
            $html = str_replace(
                '<li><p><strong>Legal Authorities:</strong>',
                '<li><p><strong>Technology Providers:</strong> Services that run our website and enquiries, such as GoHighLevel (enquiry forms, customer records, email and live chat), Google (reCAPTCHA spam protection and customer reviews) and our website hosting provider.</p></li><li><p><strong>Legal Authorities:</strong>',
                $html
            );

            // 5. Cookies: complete text that matches how the site works
            $cookies = '<p>Our website uses cookies and similar technologies to:</p><ul><li>Remember your preferences, including your cookie choice.</li><li>Run our enquiry forms, protect them from spam (Google reCAPTCHA) and provide the live chat.</li><li>Analyze website traffic and performance, and measure the results of our advertising (for example the Meta Pixel).</li></ul>'
                .'<p>When you first visit, a banner lets you <strong>Accept</strong> or <strong>Decline</strong>. Your choice is saved on your device so we do not ask again. If you decline, the live chat is not loaded.</p>'
                .'<p>We also count visits to our pages without using cookies: we record the page visited, the date, the type of device and the country, and a one-way code that changes every month and cannot be traced back to you. We do not store your IP address or any identifier that follows you from one month to the next.</p>'
                .'<p>You can control or delete cookies at any time through your browser settings, and you can change your choice by clearing this website\'s data in your browser. Please note that disabling cookies may affect certain features of our website.</p>';
            $html = preg_replace('~(elementor-element-f0f434b[^>]*>\s*)<p>Our website uses cookies.*?</p>\s*</div>~s', '${1}'.str_replace(['\\', '$'], ['\\\\', '\\$'], $cookies).'</div>', $html, 1, $n);

            // 7. Data Retention repeated the "Your Rights" text: drop the repeat, the retention text follows in the next block
            $html = preg_replace('~<div class="elementor-element elementor-element-589ba4d[^>]*>.*?</div>~s', '', $html, 1);
        }

        if ($path === 'terms-and-conditions') {
            $html = str_replace(
                'We do not share personal data with third parties.',
                'We do not sell personal data. We share it only with the service providers needed to deliver your booking and run this website, as described in our Privacy Policy.',
                $html
            );
            $html = str_replace('© Go New Zealand Tours 2025.', '© Go New Zealand Tours '.date('Y').'.', $html);
        }

        return $html;
    }
}
