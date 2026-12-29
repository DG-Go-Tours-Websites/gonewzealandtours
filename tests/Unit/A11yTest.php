<?php

namespace Tests\Unit;

use App\Support\A11y;
use PHPUnit\Framework\TestCase;

/** Landmarks and labels added when a page is served (App\Support\A11y). */
class A11yTest extends TestCase
{
    public function test_page_without_main_gets_one_and_the_skip_link_target(): void
    {
        $html = '<body><a class="skip-link" href="#content">Skip</a><header data-elementor-type="header"></header><div data-elementor-type="wp-post" class="x">c</div><footer></footer></body>';
        $out = A11y::apply($html);
        $this->assertStringContainsString('<div role="main" id="content" tabindex="-1" data-elementor-type="wp-post"', $out);
    }

    public function test_page_that_has_a_main_is_left_alone(): void
    {
        $html = '<body><main id="content"><div data-elementor-type="wp-page"></div></main></body>';
        $this->assertSame($html, A11y::apply($html));
    }

    public function test_main_is_chosen_after_the_header_not_inside_it(): void
    {
        $html = '<header><div data-elementor-type="wp-post" id="in-header"></div></header><div data-elementor-type="wp-page" id="body"></div>';
        $out = A11y::apply($html);
        $this->assertMatchesRegularExpression('~<div role="main"[^>]*data-elementor-type="wp-page" id="body"~', $out);
        $this->assertStringContainsString('<div data-elementor-type="wp-post" id="in-header">', $out);
    }

    public function test_carousels_and_repeated_menus_get_different_names(): void
    {
        $car = '<div class="e-n-carousel swiper" role="region" aria-roledescription="carousel" aria-label="Carousel" dir="ltr">';
        $out = A11y::apply('<main>'.$car.'a'.$car.'b</main><nav aria-label="Menu"></nav><nav aria-label="Menu"></nav><nav aria-label="Main Menu"></nav>');
        $this->assertStringContainsString('aria-label="Carousel 1"', $out);
        $this->assertStringContainsString('aria-label="Carousel 2"', $out);
        $this->assertStringContainsString('aria-label="Menu 1"', $out);
        $this->assertStringContainsString('aria-label="Menu 2"', $out);
        $this->assertStringContainsString('aria-label="Main Menu"', $out, 'a unique name is kept as it is');
    }

    public function test_forms_get_a_name_instead_of_a_title_shared_with_other_forms(): void
    {
        $out = A11y::apply('<main><div id="nf-form-3-cont" class="nf-form-cont" aria-live="polite" aria-labelledby="nf-form-title-3" role="form"></div></main>');
        $this->assertStringContainsString('aria-label="Enquiry form 3"', $out);
        $this->assertStringNotContainsString('aria-labelledby="nf-form-title-3"', $out);
    }

    public function test_gallery_photos_are_labelled_with_their_title(): void
    {
        $html = '<main><a href="x" data-elementor-lightbox-title="Milford Sound" data-e-action-hash="#h"><div class="e-gallery-image elementor-gallery-item__image" data-width="1" aria-label="" role="img" ></div></a></main>';
        $this->assertStringContainsString('aria-label="Milford Sound" role="img"', A11y::apply($html));
    }
}
